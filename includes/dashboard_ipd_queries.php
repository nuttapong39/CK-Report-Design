<?php
/**
 * IPD Dashboard queries · uses ipt + an_stat + ward
 */

if (!function_exists('ck_ipd_filters')) {

    function ck_ipd_filters(array $raw): array {
        $today = date('Y-m-d');
        return [
            'from'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw['from'] ?? '') ? $raw['from'] : date('Y-m-d', strtotime('-29 days')),
            'to'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw['to']   ?? '') ? $raw['to']   : $today,
            'ward'   => !empty($raw['ward'])   ? trim($raw['ward'])   : null,
            'pttype' => !empty($raw['pttype']) ? trim($raw['pttype']) : null,
        ];
    }

    function ck_ipd_where(array $f): array {
        $where  = ["i.regdate BETWEEN :from AND :to"];
        $params = [':from' => $f['from'], ':to' => $f['to']];
        if ($f['ward']   !== null) { $where[] = "i.ward   = :ward";   $params[':ward']   = $f['ward']; }
        if ($f['pttype'] !== null) { $where[] = "i.pttype = :pttype"; $params[':pttype'] = $f['pttype']; }
        return ['where' => implode(' AND ', $where), 'params' => $params];
    }

    function ck_ipd_kpi(PDO $pdo, array $f): array {
        $today = $pdo->query("SELECT COUNT(*) AS n FROM ipt WHERE regdate = CURRENT_DATE")->fetch()['n'];
        $month = $pdo->query("SELECT COUNT(*) AS n FROM ipt WHERE regdate >= DATE_TRUNC('month', CURRENT_DATE)")->fetch()['n'];
        $disMon = $pdo->query("SELECT COUNT(*) AS n FROM ipt WHERE dchdate >= DATE_TRUNC('month', CURRENT_DATE)")->fetch()['n'];

        $w = ck_ipd_where($f);
        $losQ = "SELECT AVG(NULLIF(a.los, 0)) AS los
                 FROM ipt i LEFT JOIN an_stat a ON i.an = a.an
                 WHERE {$w['where']} AND i.dchdate IS NOT NULL";
        $stmt = $pdo->prepare($losQ); $stmt->execute($w['params']);
        $los = (float)($stmt->fetch()['los'] ?? 0);

        return [
            'today'   => (int)$today,
            'month'   => (int)$month,
            'dis_mo'  => (int)$disMon,
            'avg_los' => round($los, 1),
        ];
    }

    function ck_ipd_chart_trend(PDO $pdo, array $f): array {
        $w = ck_ipd_where($f);
        $sql = "SELECT TO_CHAR(i.regdate,'YYYY-MM-DD') AS label, COUNT(*) AS cnt
                FROM ipt i WHERE {$w['where']}
                GROUP BY 1 ORDER BY 1";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        $rows = $stmt->fetchAll();
        return ['labels' => array_column($rows,'label'), 'data' => array_map('intval', array_column($rows,'cnt'))];
    }

    function ck_ipd_chart_ward(PDO $pdo, array $f, int $limit = 15): array {
        $w = ck_ipd_where($f);
        $sql = "SELECT COALESCE(w.name, '(ไม่ระบุ)') AS label, COUNT(*) AS cnt
                FROM ipt i LEFT JOIN ward w ON i.ward = w.ward
                WHERE {$w['where']}
                GROUP BY w.name ORDER BY cnt DESC LIMIT $limit";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        $rows = $stmt->fetchAll();
        return ['labels' => array_column($rows,'label'), 'data' => array_map('intval', array_column($rows,'cnt'))];
    }

    function ck_ipd_export_rows(PDO $pdo, array $f): array {
        $w = ck_ipd_where($f);
        $sql = "SELECT i.hn,
                       TRIM(COALESCE(MAX(p.pname),'')||COALESCE(MAX(p.fname),'')||' '||COALESCE(MAX(p.lname),'')) AS ptname,
                       COUNT(DISTINCT i.an) AS admissions,
                       TO_CHAR(MIN(i.regdate),'YYYY-MM-DD') AS first_admit,
                       TO_CHAR(MAX(i.regdate),'YYYY-MM-DD') AS last_admit,
                       SUM(a.los) AS total_los,
                       (array_agg(w.name  ORDER BY i.regdate DESC))[1] AS latest_ward,
                       (array_agg(pt.name ORDER BY i.regdate DESC))[1] AS latest_pttype,
                       COUNT(*) FILTER (WHERE i.dchdate IS NULL) AS active_admits
                FROM ipt i
                LEFT JOIN patient p  ON i.hn = p.hn
                LEFT JOIN ward w     ON i.ward = w.ward
                LEFT JOIN an_stat a  ON i.an = a.an
                LEFT JOIN pttype pt  ON i.pttype = pt.pttype
                WHERE {$w['where']}
                GROUP BY i.hn
                ORDER BY MAX(i.regdate) DESC";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        return $stmt->fetchAll();
    }

    /**
     * Top-N wards by admissions — powers summary cards.
     */
    function ck_ipd_top_wards(PDO $pdo, array $f, int $limit = 4): array {
        $w = ck_ipd_where($f);
        $sql = "SELECT COALESCE(w.name, i.ward) AS name,
                       i.ward AS code,
                       COUNT(DISTINCT i.an) AS admissions,
                       COUNT(DISTINCT i.hn) AS patients,
                       COUNT(*) FILTER (WHERE i.dchdate IS NULL) AS active
                FROM ipt i
                LEFT JOIN ward w ON i.ward = w.ward
                WHERE {$w['where']}
                  AND i.ward IS NOT NULL AND i.ward <> ''
                GROUP BY i.ward, w.name
                ORDER BY admissions DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        $rows = $stmt->fetchAll();

        $totalQ = "SELECT COUNT(DISTINCT an) AS n FROM ipt i WHERE {$w['where']}";
        $stmt2 = $pdo->prepare($totalQ); $stmt2->execute($w['params']);
        $total = (int)$stmt2->fetch()['n'];

        return [
            'rows' => array_map(fn($r) => [
                'name'        => $r['name'],
                'code'        => $r['code'],
                'admissions'  => (int)$r['admissions'],
                'patients'    => (int)$r['patients'],
                'active'      => (int)$r['active'],
                'pct'         => $total > 0 ? round($r['admissions'] / $total * 100, 1) : 0,
            ], $rows),
            'total' => $total,
        ];
    }

    /**
     * Live Hero Card — current IPD census + today's flow summary.
     * current_census = all patients still admitted (dchdate IS NULL), any date
     * admit_today    = admitted today (regdate = CURRENT_DATE)
     * dis_today      = discharged today (dchdate = CURRENT_DATE)
     * Single-pass scan so only one query is needed.
     */
    function ck_ipd_hero_today(PDO $pdo): array {
        $row = $pdo->query("
            SELECT
                COUNT(*) FILTER (WHERE dchdate IS NULL)          AS current_census,
                COUNT(*) FILTER (WHERE regdate = CURRENT_DATE)   AS admit_today,
                COUNT(*) FILTER (WHERE dchdate = CURRENT_DATE)   AS dis_today
            FROM ipt
        ")->fetch();
        return [
            'current_census' => (int)($row['current_census'] ?? 0),
            'admit_today'    => (int)($row['admit_today']    ?? 0),
            'dis_today'      => (int)($row['dis_today']      ?? 0),
        ];
    }

    function ck_ipd_table(PDO $pdo, array $f, int $page = 1, int $perPage = 25): array {
        $w = ck_ipd_where($f);
        $countSql = "SELECT COUNT(DISTINCT i.hn) AS n FROM ipt i WHERE {$w['where']}";
        $stmt = $pdo->prepare($countSql); $stmt->execute($w['params']);
        $total = (int)$stmt->fetch()['n'];

        $page    = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $offset  = ($page - 1) * $perPage;

        $sql = "SELECT i.hn,
                       TRIM(COALESCE(MAX(p.pname),'')||COALESCE(MAX(p.fname),'')||' '||COALESCE(MAX(p.lname),'')) AS ptname,
                       COUNT(DISTINCT i.an) AS admissions,
                       TO_CHAR(MIN(i.regdate),'YYYY-MM-DD') AS first_admit,
                       TO_CHAR(MAX(i.regdate),'YYYY-MM-DD') AS last_admit,
                       SUM(a.los) AS total_los,
                       (array_agg(w.name  ORDER BY i.regdate DESC, i.regtime DESC))[1] AS latest_ward,
                       (array_agg(pt.name ORDER BY i.regdate DESC, i.regtime DESC))[1] AS latest_pttype,
                       COUNT(*) FILTER (WHERE i.dchdate IS NULL) AS active_admits
                FROM ipt i
                LEFT JOIN patient p  ON i.hn = p.hn
                LEFT JOIN ward w     ON i.ward = w.ward
                LEFT JOIN an_stat a  ON i.an = a.an
                LEFT JOIN pttype pt  ON i.pttype = pt.pttype
                WHERE {$w['where']}
                GROUP BY i.hn
                ORDER BY MAX(i.regdate) DESC
                LIMIT $perPage OFFSET $offset";
        $stmt = $pdo->prepare($sql); $stmt->execute($w['params']);
        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total, 'page' => $page, 'per_page' => $perPage,
            'pages' => (int)ceil($total / $perPage),
        ];
    }
}
