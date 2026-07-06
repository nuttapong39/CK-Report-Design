<?php
/**
 * รายได้ / การเงิน Dashboard queries
 * Source: opitemrece (OPD charges) — sum of qty * unitprice grouped by income category
 */

if (!function_exists('ck_income_filters')) {

    function ck_income_filters(array $raw): array {
        $today = date('Y-m-d');
        return [
            'from'    => preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw['from']    ?? '') ? $raw['from']    : date('Y-m-d', strtotime('-29 days')),
            'to'      => preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw['to']      ?? '') ? $raw['to']      : $today,
            'pttype'  => !empty($raw['pttype'])  ? trim($raw['pttype'])  : null,
            'incomeg' => !empty($raw['incomeg']) ? trim($raw['incomeg']) : null,
        ];
    }

    function ck_income_where(array $f): array {
        $where  = ["o.vstdate BETWEEN :from AND :to"];
        $params = [':from' => $f['from'], ':to' => $f['to']];
        if ($f['pttype']  !== null) { $where[] = "o.pttype = :pttype";  $params[':pttype']  = $f['pttype']; }
        if ($f['incomeg'] !== null) { $where[] = "o.income = :incomeg"; $params[':incomeg'] = $f['incomeg']; }
        return ['where' => implode(' AND ', $where), 'params' => $params];
    }

    function ck_income_kpi(PDO $pdo, array $f): array {
        $today = $pdo->query("SELECT COALESCE(SUM(qty*unitprice),0) AS n FROM opitemrece WHERE vstdate = CURRENT_DATE")->fetch()['n'];
        $month = $pdo->query("SELECT COALESCE(SUM(qty*unitprice),0) AS n FROM opitemrece WHERE vstdate >= DATE_TRUNC('month', CURRENT_DATE)")->fetch()['n'];

        $w = ck_income_where($f);
        $rangeQ = "SELECT COALESCE(SUM(o.qty * o.unitprice), 0) AS amt
                   FROM opitemrece o WHERE {$w['where']}";
        $stmt = $pdo->prepare($rangeQ); $stmt->execute($w['params']);
        $amt = (float)$stmt->fetch()['amt'];

        $days = max(1, (strtotime($f['to']) - strtotime($f['from'])) / 86400 + 1);

        $topQ = "SELECT COALESCE(inc.name, o.income) AS top_name, SUM(o.qty * o.unitprice) AS s
                 FROM opitemrece o
                 LEFT JOIN income inc ON o.income = inc.income
                 WHERE {$w['where']}
                 GROUP BY 1 ORDER BY s DESC LIMIT 1";
        $stmt = $pdo->prepare($topQ); $stmt->execute($w['params']);
        $top = $stmt->fetch() ?: ['top_name' => '-', 's' => 0];

        return [
            'today'      => (float)$today,
            'month'      => (float)$month,
            'range_amt'  => $amt,
            'avg_per_day'=> round($amt / $days, 2),
            'range_days' => (int)$days,
            'top_cat'    => $top['top_name'] ?? '-',
            'top_amt'    => (float)($top['s'] ?? 0),
        ];
    }

    function ck_income_chart_trend(PDO $pdo, array $f): array {
        $w = ck_income_where($f);
        $sql = "SELECT TO_CHAR(o.vstdate,'YYYY-MM-DD') AS label, SUM(o.qty * o.unitprice) AS amt
                FROM opitemrece o WHERE {$w['where']}
                GROUP BY 1 ORDER BY 1";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        $rows = $stmt->fetchAll();
        return ['labels' => array_column($rows,'label'), 'data' => array_map('floatval', array_column($rows,'amt'))];
    }

    function ck_income_chart_category(PDO $pdo, array $f, int $limit = 15): array {
        $w = ck_income_where($f);
        $sql = "SELECT COALESCE(inc.name, o.income, '(ไม่ระบุ)') AS label,
                       SUM(o.qty * o.unitprice) AS amt
                FROM opitemrece o
                LEFT JOIN income inc ON o.income = inc.income
                WHERE {$w['where']}
                GROUP BY label ORDER BY amt DESC LIMIT $limit";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        $rows = $stmt->fetchAll();
        return ['labels' => array_column($rows,'label'), 'data' => array_map('floatval', array_column($rows,'amt'))];
    }

    function ck_income_export_rows(PDO $pdo, array $f): array {
        $w = ck_income_where($f);
        $sql = "SELECT o.hn,
                       TRIM(COALESCE(MAX(p.pname),'')||COALESCE(MAX(p.fname),'')||' '||COALESCE(MAX(p.lname),'')) AS ptname,
                       TO_CHAR(MAX(o.vstdate),'YYYY-MM-DD') AS last_visit,
                       COUNT(*) AS lines,
                       COUNT(DISTINCT o.income) AS categories,
                       SUM(o.qty * o.unitprice) AS amount,
                       (array_agg(inc.name ORDER BY (o.qty * o.unitprice) DESC))[1] AS top_income,
                       (array_agg(pt.name  ORDER BY o.vstdate DESC))[1] AS latest_pttype
                FROM opitemrece o
                LEFT JOIN patient p    ON o.hn = p.hn
                LEFT JOIN income inc   ON o.income = inc.income
                LEFT JOIN pttype pt    ON o.pttype = pt.pttype
                WHERE {$w['where']}
                GROUP BY o.hn
                ORDER BY SUM(o.qty * o.unitprice) DESC";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        return $stmt->fetchAll();
    }

    /**
     * Top-N income categories by amount — powers summary cards.
     */
    function ck_income_top_categories(PDO $pdo, array $f, int $limit = 4): array {
        $w = ck_income_where($f);
        $sql = "SELECT COALESCE(inc.name, o.income, '(ไม่ระบุ)') AS name,
                       o.income AS code,
                       SUM(o.qty * o.unitprice) AS amount,
                       COUNT(*) AS lines,
                       COUNT(DISTINCT o.hn) AS patients
                FROM opitemrece o
                LEFT JOIN income inc ON o.income = inc.income
                WHERE {$w['where']}
                  AND o.income IS NOT NULL AND o.income <> ''
                GROUP BY o.income, inc.name
                ORDER BY amount DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        $rows = $stmt->fetchAll();

        $totalQ = "SELECT COALESCE(SUM(o.qty * o.unitprice), 0) AS amt
                   FROM opitemrece o WHERE {$w['where']}";
        $stmt2 = $pdo->prepare($totalQ); $stmt2->execute($w['params']);
        $totalAmt = (float)($stmt2->fetch()['amt'] ?? 0);

        return [
            'rows' => array_map(fn($r) => [
                'name'     => $r['name'],
                'code'     => $r['code'],
                'amount'   => (float)$r['amount'],
                'lines'    => (int)$r['lines'],
                'patients' => (int)$r['patients'],
                'pct'      => $totalAmt > 0 ? round($r['amount'] / $totalAmt * 100, 1) : 0,
            ], $rows),
            'total' => $totalAmt,
        ];
    }

    function ck_income_table(PDO $pdo, array $f, int $page = 1, int $perPage = 25): array {
        $w = ck_income_where($f);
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
                       COUNT(DISTINCT o.income) AS categories,
                       SUM(o.qty * o.unitprice) AS amount,
                       (array_agg(inc.name ORDER BY (o.qty * o.unitprice) DESC))[1] AS top_income,
                       (array_agg(pt.name  ORDER BY o.vstdate DESC))[1] AS latest_pttype
                FROM opitemrece o
                LEFT JOIN patient p    ON o.hn = p.hn
                LEFT JOIN income inc   ON o.income = inc.income
                LEFT JOIN pttype pt    ON o.pttype = pt.pttype
                WHERE {$w['where']}
                GROUP BY o.hn
                ORDER BY SUM(o.qty * o.unitprice) DESC
                LIMIT $perPage OFFSET $offset";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total, 'page' => $page, 'per_page' => $perPage,
            'pages' => (int)ceil($total / $perPage),
        ];
    }
}
