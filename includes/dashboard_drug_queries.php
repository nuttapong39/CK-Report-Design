<?php
/**
 * ยา / เวชภัณฑ์ Dashboard queries
 * Source: opitemrece (OPD drug prescriptions) + drugitems (drug master)
 */

if (!function_exists('ck_drug_filters')) {

    function ck_drug_filters(array $raw): array {
        $today = date('Y-m-d');
        return [
            'from'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw['from'] ?? '') ? $raw['from'] : date('Y-m-d', strtotime('-29 days')),
            'to'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw['to']   ?? '') ? $raw['to']   : $today,
            'pttype' => !empty($raw['pttype']) ? trim($raw['pttype']) : null,
        ];
    }

    function ck_drug_where(array $f): array {
        $where  = ["o.vstdate BETWEEN :from AND :to"];
        $params = [':from' => $f['from'], ':to' => $f['to']];
        if ($f['pttype'] !== null) { $where[] = "o.pttype = :pttype"; $params[':pttype'] = $f['pttype']; }
        return ['where' => implode(' AND ', $where), 'params' => $params];
    }

    function ck_drug_kpi(PDO $pdo, array $f): array {
        $w = ck_drug_where($f);
        $today = $pdo->query("SELECT COUNT(*) AS n FROM opitemrece WHERE vstdate = CURRENT_DATE")->fetch()['n'];
        $month = $pdo->query("SELECT COUNT(*) AS n FROM opitemrece WHERE vstdate >= DATE_TRUNC('month', CURRENT_DATE)")->fetch()['n'];

        $sumQ = "SELECT COALESCE(SUM(o.qty * o.unitprice), 0) AS amt, COUNT(*) AS n
                 FROM opitemrece o WHERE {$w['where']}";
        $stmt = $pdo->prepare($sumQ); $stmt->execute($w['params']);
        $sum = $stmt->fetch();

        $topQ = "SELECT COALESCE(d.name, o.icode) AS top_name, SUM(o.qty) AS q
                 FROM opitemrece o
                 LEFT JOIN drugitems d ON o.icode = d.icode
                 WHERE {$w['where']}
                 GROUP BY 1
                 ORDER BY q DESC LIMIT 1";
        $stmt = $pdo->prepare($topQ); $stmt->execute($w['params']);
        $top = $stmt->fetch() ?: ['top_name' => '-', 'q' => 0];

        $days = max(1, (strtotime($f['to']) - strtotime($f['from'])) / 86400 + 1);

        return [
            'today'      => (int)$today,
            'month'      => (int)$month,
            'range_amt'  => (float)$sum['amt'],
            'range_lines'=> (int)$sum['n'],
            'range_days' => (int)$days,
            'top_drug'   => $top['top_name'] ?? '-',
            'top_qty'    => (float)($top['q'] ?? 0),
        ];
    }

    function ck_drug_chart_trend(PDO $pdo, array $f): array {
        $w = ck_drug_where($f);
        $sql = "SELECT TO_CHAR(o.vstdate,'YYYY-MM-DD') AS label, COUNT(*) AS cnt
                FROM opitemrece o WHERE {$w['where']}
                GROUP BY 1 ORDER BY 1";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        $rows = $stmt->fetchAll();
        return ['labels' => array_column($rows,'label'), 'data' => array_map('intval', array_column($rows,'cnt'))];
    }

    function ck_drug_chart_top(PDO $pdo, array $f, int $limit = 15): array {
        $w = ck_drug_where($f);
        $sql = "SELECT COALESCE(d.name, o.icode) AS label, SUM(o.qty) AS q
                FROM opitemrece o
                LEFT JOIN drugitems d ON o.icode = d.icode
                WHERE {$w['where']}
                GROUP BY label
                ORDER BY q DESC LIMIT $limit";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        $rows = $stmt->fetchAll();
        return ['labels' => array_column($rows,'label'), 'data' => array_map('floatval', array_column($rows,'q'))];
    }

    function ck_drug_export_rows(PDO $pdo, array $f): array {
        $w = ck_drug_where($f);
        $sql = "SELECT o.hn,
                       TRIM(COALESCE(MAX(p.pname),'')||COALESCE(MAX(p.fname),'')||' '||COALESCE(MAX(p.lname),'')) AS ptname,
                       TO_CHAR(MAX(o.vstdate),'YYYY-MM-DD') AS last_visit,
                       COUNT(*) AS lines,
                       COUNT(DISTINCT o.icode) AS drug_kinds,
                       SUM(o.qty) AS total_qty,
                       SUM(o.qty * o.unitprice) AS amount,
                       (array_agg(pt.name ORDER BY o.vstdate DESC))[1] AS latest_pttype
                FROM opitemrece o
                LEFT JOIN patient p    ON o.hn = p.hn
                LEFT JOIN pttype pt    ON o.pttype = pt.pttype
                WHERE {$w['where']}
                GROUP BY o.hn
                ORDER BY MAX(o.vstdate) DESC";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        return $stmt->fetchAll();
    }

    /**
     * Top-N drugs (by qty) — powers summary cards above the data table.
     */
    function ck_drug_top_drugs(PDO $pdo, array $f, int $limit = 4): array {
        $w = ck_drug_where($f);
        $sql = "SELECT COALESCE(d.name, o.icode) AS name,
                       o.icode AS code,
                       SUM(o.qty) AS qty,
                       SUM(o.qty * o.unitprice) AS amount,
                       COUNT(DISTINCT o.hn) AS patients,
                       COUNT(*) AS lines
                FROM opitemrece o
                LEFT JOIN drugitems d ON o.icode = d.icode
                WHERE {$w['where']}
                GROUP BY o.icode, d.name
                ORDER BY qty DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        $rows = $stmt->fetchAll();

        $totalQ = "SELECT SUM(o.qty) AS q FROM opitemrece o WHERE {$w['where']}";
        $stmt2 = $pdo->prepare($totalQ); $stmt2->execute($w['params']);
        $totalQty = (float)($stmt2->fetch()['q'] ?? 0);

        return [
            'rows' => array_map(fn($r) => [
                'name'     => $r['name'],
                'code'     => $r['code'],
                'qty'      => (float)$r['qty'],
                'amount'   => (float)$r['amount'],
                'patients' => (int)$r['patients'],
                'lines'    => (int)$r['lines'],
                'pct'      => $totalQty > 0 ? round($r['qty'] / $totalQty * 100, 1) : 0,
            ], $rows),
            'total_qty' => $totalQty,
        ];
    }

    function ck_drug_table(PDO $pdo, array $f, int $page = 1, int $perPage = 25): array {
        $w = ck_drug_where($f);
        $countSql = "SELECT COUNT(DISTINCT o.hn) AS n FROM opitemrece o WHERE {$w['where']}";
        $stmt = $pdo->prepare($countSql); $stmt->execute($w['params']);
        $total = (int)$stmt->fetch()['n'];

        $page    = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $offset  = ($page - 1) * $perPage;

        $sql = "SELECT o.hn,
                       TRIM(COALESCE(MAX(p.pname),'')||COALESCE(MAX(p.fname),'')||' '||COALESCE(MAX(p.lname),'')) AS ptname,
                       TO_CHAR(MAX(o.vstdate),'YYYY-MM-DD') AS last_visit,
                       COUNT(*) AS lines,
                       COUNT(DISTINCT o.icode) AS drug_kinds,
                       SUM(o.qty) AS total_qty,
                       SUM(o.qty * o.unitprice) AS amount,
                       (array_agg(pt.name ORDER BY o.vstdate DESC))[1] AS latest_pttype
                FROM opitemrece o
                LEFT JOIN patient p    ON o.hn = p.hn
                LEFT JOIN pttype pt    ON o.pttype = pt.pttype
                WHERE {$w['where']}
                GROUP BY o.hn
                ORDER BY MAX(o.vstdate) DESC
                LIMIT $perPage OFFSET $offset";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total, 'page' => $page, 'per_page' => $perPage,
            'pages' => (int)ceil($total / $perPage),
        ];
    }
}
