<?php
/**
 * Reusable OPD dashboard queries + filter binding
 *
 * All functions expect $filters array:
 *   [
 *     'from'    => 'YYYY-MM-DD',
 *     'to'      => 'YYYY-MM-DD',
 *     'clinic'  => null | string  (clinic code)
 *     'pttype'  => null | string  (pttype code)
 *     'pdx'     => null | string  (icd10 prefix, e.g. 'J06')
 *     'hn'     => null | string   (exact hn)
 *   ]
 */

if (!function_exists('ck_opd_filters')) {

    function ck_opd_filters(array $raw): array {
        $today = date('Y-m-d');
        $from  = $raw['from'] ?? date('Y-m-d', strtotime('-29 days'));
        $to    = $raw['to']   ?? $today;

        return [
            'from'    => preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : date('Y-m-d', strtotime('-29 days')),
            'to'      => preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)   ? $to   : $today,
            'clinic'  => isset($raw['clinic']) && $raw['clinic'] !== '' ? trim($raw['clinic']) : null,
            'pttype'  => isset($raw['pttype']) && $raw['pttype'] !== '' ? trim($raw['pttype']) : null,
            'pdx'     => isset($raw['pdx'])    && $raw['pdx']    !== '' ? trim($raw['pdx'])    : null,
            'hn'      => isset($raw['hn'])     && $raw['hn']     !== '' ? trim($raw['hn'])     : null,
        ];
    }

    /**
     * Build WHERE clause + params for the ovst table.
     * The o alias is required. Adds JOIN to ovstdiag if PDX filter is used.
     * Returns [where, joins, params].
     */
    function ck_opd_where(array $f, bool $forTable = false): array {
        $where  = ["o.vstdate BETWEEN :from AND :to"];
        $joins  = [];
        $params = [':from' => $f['from'], ':to' => $f['to']];

        if ($f['clinic'] !== null) { $where[] = "o.main_dep = :clinic"; $params[':clinic'] = $f['clinic']; }
        if ($f['pttype'] !== null) { $where[] = "o.pttype  = :pttype"; $params[':pttype'] = $f['pttype']; }
        if ($f['hn']     !== null) { $where[] = "o.hn      = :hn";     $params[':hn']     = $f['hn'];     }

        if ($f['pdx'] !== null) {
            $joins[] = "JOIN ovstdiag dx ON dx.vn = o.vn AND dx.diagtype = '1'";
            $where[] = "dx.icd10 LIKE :pdx";
            $params[':pdx'] = $f['pdx'] . '%';
        } elseif ($forTable) {
            $joins[] = "LEFT JOIN ovstdiag dx ON dx.vn = o.vn AND dx.diagtype = '1'";
        }

        return [
            'where'  => implode(' AND ', $where),
            'joins'  => implode(' ', $joins),
            'params' => $params,
        ];
    }

    function ck_opd_kpi(PDO $pdo, array $f): array {
        [$w, , $p] = array_values(ck_opd_where($f));

        $today = $pdo->query("SELECT COUNT(*) AS n FROM ovst WHERE vstdate = CURRENT_DATE")->fetch()['n'];
        $month = $pdo->query("SELECT COUNT(*) AS n FROM ovst WHERE vstdate >= DATE_TRUNC('month', CURRENT_DATE)")->fetch()['n'];

        $days = max(1, (strtotime($f['to']) - strtotime($f['from'])) / 86400 + 1);
        $inRangeQ = "SELECT COUNT(*) AS n FROM ovst o WHERE $w";
        $stmt = $pdo->prepare($inRangeQ); $stmt->execute($p);
        $inRange = (int)$stmt->fetch()['n'];
        $avgPerDay = $inRange / $days;

        $topQ = "SELECT pt.name AS name, COUNT(*) AS cnt
                 FROM ovst o
                 LEFT JOIN pttype pt ON o.pttype = pt.pttype
                 WHERE $w
                 GROUP BY pt.name
                 ORDER BY cnt DESC
                 LIMIT 1";
        $stmt = $pdo->prepare($topQ); $stmt->execute($p);
        $top = $stmt->fetch() ?: ['name' => '-', 'cnt' => 0];

        return [
            'today'         => (int)$today,
            'month'         => (int)$month,
            'range_total'   => $inRange,
            'range_days'    => (int)$days,
            'avg_per_day'   => round($avgPerDay, 1),
            'top_pttype'    => $top['name'] ?? '-',
            'top_pttype_n'  => (int)($top['cnt'] ?? 0),
        ];
    }

    function ck_opd_chart_trend(PDO $pdo, array $f, string $granularity = 'day'): array {
        [$w, $j, $p] = array_values(ck_opd_where($f));

        if ($granularity === 'month') {
            $bucket = "TO_CHAR(o.vstdate, 'YYYY-MM')";
        } else {
            $bucket = "TO_CHAR(o.vstdate, 'YYYY-MM-DD')";
        }

        $sql = "SELECT $bucket AS label, COUNT(*) AS cnt
                FROM ovst o $j
                WHERE $w
                GROUP BY label
                ORDER BY label";
        $stmt = $pdo->prepare($sql); $stmt->execute($p);
        $rows = $stmt->fetchAll();

        return [
            'labels' => array_column($rows, 'label'),
            'data'   => array_map('intval', array_column($rows, 'cnt')),
        ];
    }

    function ck_opd_chart_clinic(PDO $pdo, array $f, int $limit = 15): array {
        [$w, $j, $p] = array_values(ck_opd_where($f));
        $sql = "SELECT COALESCE(kios.department, '(ไม่ระบุ)') AS label, COUNT(*) AS cnt
                FROM ovst o $j
                LEFT JOIN kskdepartment kios ON o.cur_dep = kios.depcode
                WHERE $w AND o.cur_dep IS NOT NULL AND o.cur_dep <> ''
                GROUP BY kios.department
                ORDER BY cnt DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql); $stmt->execute($p);
        $rows = $stmt->fetchAll();
        return [
            'labels' => array_column($rows, 'label'),
            'data'   => array_map('intval', array_column($rows, 'cnt')),
        ];
    }

    /**
     * Top N patient rights (pttype) by visit count — powers summary cards.
     */
    function ck_opd_top_pttype(PDO $pdo, array $f, int $limit = 4): array {
        [$w, $j, $p] = array_values(ck_opd_where($f));
        $sql = "WITH pt_counts AS (
                    SELECT o.pttype,
                           COALESCE(pt.name, '(ไม่ระบุ)') AS name,
                           COUNT(DISTINCT o.vn) AS visits,
                           COUNT(DISTINCT o.hn) AS patients
                    FROM ovst o $j
                    LEFT JOIN pttype pt ON o.pttype = pt.pttype
                    WHERE $w
                    GROUP BY o.pttype, pt.name
                )
                SELECT pttype AS code, name, visits, patients,
                       SUM(visits) OVER () AS grand_total
                FROM pt_counts
                ORDER BY visits DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql); $stmt->execute($p);
        $rows  = $stmt->fetchAll();
        $total = (int)($rows[0]['grand_total'] ?? 0);

        return [
            'rows'  => array_map(fn($r) => [
                'name'     => $r['name'],
                'code'     => $r['code'],
                'visits'   => (int)$r['visits'],
                'patients' => (int)$r['patients'],
                'pct'      => $total > 0 ? round($r['visits'] / $total * 100, 1) : 0,
            ], $rows),
            'total' => $total,
        ];
    }

    /**
     * Live Hero Card — OPD today's flow + contextual comparisons.
     */
    function ck_opd_hero_today(PDO $pdo): array {
        $row = $pdo->query("
            SELECT
                COUNT(*)                                                                              AS today_total,
                COUNT(*) FILTER (WHERE EXTRACT(HOUR FROM vsttime) = EXTRACT(HOUR FROM CURRENT_TIME)) AS this_hour,
                (SELECT COUNT(*) FROM ovst
                 WHERE vstdate = CURRENT_DATE - 1
                   AND EXTRACT(HOUR FROM vsttime) <= EXTRACT(HOUR FROM CURRENT_TIME))                AS yesterday_same,
                (SELECT ROUND(AVG(cnt))
                 FROM (SELECT COUNT(*) AS cnt FROM ovst
                       WHERE vstdate BETWEEN CURRENT_DATE - 30 AND CURRENT_DATE - 1
                       GROUP BY vstdate) s)                                                          AS avg_30d
            FROM ovst
            WHERE vstdate = CURRENT_DATE
        ")->fetch();

        return [
            'today'          => (int)($row['today_total']    ?? 0),
            'this_hour'      => (int)($row['this_hour']      ?? 0),
            'yesterday_same' => (int)($row['yesterday_same'] ?? 0),
            'avg_30d'        => (int)($row['avg_30d']        ?? 0),
        ];
    }

    function ck_opd_chart_pttype(PDO $pdo, array $f, int $limit = 10): array {
        [$w, $j, $p] = array_values(ck_opd_where($f));
        $sql = "SELECT COALESCE(pt.name, '(ไม่ระบุ)') AS label, COUNT(*) AS cnt
                FROM ovst o $j
                LEFT JOIN pttype pt ON o.pttype = pt.pttype
                WHERE $w
                GROUP BY pt.name
                ORDER BY cnt DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql); $stmt->execute($p);
        $rows = $stmt->fetchAll();
        return [
            'labels' => array_column($rows, 'label'),
            'data'   => array_map('intval', array_column($rows, 'cnt')),
        ];
    }

    /**
     * Top N department (kskdepartment via cur_dep) by visit count in date range.
     * Powers the "สถานะแผนก" summary cards above the data table.
     */
    function ck_opd_top_departments(PDO $pdo, array $f, int $limit = 4): array {
        [$w, $j, $p] = array_values(ck_opd_where($f));
        // Use window function to get grand total in the same pass — avoids a second COUNT query
        $sql = "WITH dep_counts AS (
                    SELECT o.cur_dep,
                           COALESCE(kios.department, '(ไม่ระบุ)') AS name,
                           COUNT(DISTINCT o.vn) AS visits,
                           COUNT(DISTINCT o.hn) AS patients
                    FROM ovst o
                    $j
                    LEFT JOIN kskdepartment kios ON o.cur_dep = kios.depcode
                    WHERE $w
                      AND o.cur_dep IS NOT NULL
                      AND o.cur_dep <> ''
                    GROUP BY o.cur_dep, kios.department
                )
                SELECT cur_dep AS code, name, visits, patients,
                       SUM(visits) OVER () AS grand_total
                FROM dep_counts
                ORDER BY visits DESC
                LIMIT $limit";
        $stmt = $pdo->prepare($sql); $stmt->execute($p);
        $rows  = $stmt->fetchAll();
        $total = (int)($rows[0]['grand_total'] ?? 0);

        return [
            'rows'  => array_map(fn($r) => [
                'name'     => $r['name'],
                'code'     => $r['code'],
                'visits'   => (int)$r['visits'],
                'patients' => (int)$r['patients'],
                'pct'      => $total > 0 ? round($r['visits'] / $total * 100, 1) : 0,
            ], $rows),
            'total' => $total,
        ];
    }

    function ck_opd_table(PDO $pdo, array $f, int $page = 1, int $perPage = 25, string $sort = 'last_visit', string $dir = 'desc'): array {
        [$w, $j, $p] = array_values(ck_opd_where($f, true));

        $sortCol = match ($sort) {
            'hn'          => 'o.hn',
            'ptname'      => 'MAX(p.fname)',
            'first_visit' => 'MIN(o.vstdate)',
            'last_visit', 'vstdate' => 'MAX(o.vstdate)',
            'visits'      => 'COUNT(DISTINCT o.vn)',
            'clinics'     => 'COUNT(DISTINCT o.main_dep)',
            default       => 'MAX(o.vstdate)',
        };
        $sortDir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';

        $countSql = "SELECT COUNT(DISTINCT o.hn) AS n FROM ovst o $j WHERE $w";
        $stmt = $pdo->prepare($countSql); $stmt->execute($p);
        $total = (int)$stmt->fetch()['n'];

        $page    = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $offset  = ($page - 1) * $perPage;

        $sql = "SELECT o.hn,
                       TRIM(COALESCE(MAX(p.pname),'') || COALESCE(MAX(p.fname),'') || ' ' || COALESCE(MAX(p.lname),'')) AS ptname,
                       TO_CHAR(MIN(o.vstdate), 'YYYY-MM-DD') AS first_visit,
                       TO_CHAR(MAX(o.vstdate), 'YYYY-MM-DD') AS last_visit,
                       COUNT(DISTINCT o.vn) AS visits,
                       COUNT(DISTINCT o.main_dep) AS clinics,
                       (array_agg(pt.name           ORDER BY o.vstdate DESC, o.vsttime DESC))[1] AS latest_pttype,
                       (array_agg(kios.department   ORDER BY o.vstdate DESC, o.vsttime DESC))[1] AS latest_clinic
                FROM ovst o
                $j
                LEFT JOIN patient        p    ON o.hn       = p.hn
                LEFT JOIN clinic         c    ON o.main_dep = c.clinic
                LEFT JOIN pttype         pt   ON o.pttype   = pt.pttype
                LEFT JOIN kskdepartment  kios ON o.cur_dep  = kios.depcode
                WHERE $w
                GROUP BY o.hn
                ORDER BY $sortCol $sortDir
                LIMIT $perPage OFFSET $offset";

        $stmt = $pdo->prepare($sql); $stmt->execute($p);
        $rows = $stmt->fetchAll();

        return [
            'rows'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'pages'     => (int)ceil($total / $perPage),
            'sort'      => $sort,
            'dir'       => strtolower($dir) === 'asc' ? 'asc' : 'desc',
        ];
    }

    function ck_opd_export_rows(PDO $pdo, array $f): array {
        [$w, $j, $p] = array_values(ck_opd_where($f, true));
        $sql = "SELECT o.hn,
                       TRIM(COALESCE(MAX(p.pname),'') || COALESCE(MAX(p.fname),'') || ' ' || COALESCE(MAX(p.lname),'')) AS ptname,
                       TO_CHAR(MIN(o.vstdate), 'YYYY-MM-DD') AS first_visit,
                       TO_CHAR(MAX(o.vstdate), 'YYYY-MM-DD') AS last_visit,
                       COUNT(DISTINCT o.vn) AS visits,
                       COUNT(DISTINCT o.main_dep) AS clinics,
                       (array_agg(kios.department ORDER BY o.vstdate DESC))[1] AS latest_clinic,
                       (array_agg(pt.name         ORDER BY o.vstdate DESC))[1] AS latest_pttype
                FROM ovst o
                $j
                LEFT JOIN patient        p    ON o.hn       = p.hn
                LEFT JOIN clinic         c    ON o.main_dep = c.clinic
                LEFT JOIN pttype         pt   ON o.pttype   = pt.pttype
                LEFT JOIN kskdepartment  kios ON o.cur_dep  = kios.depcode
                WHERE $w
                GROUP BY o.hn
                ORDER BY MAX(o.vstdate) DESC";
        $stmt = $pdo->prepare($sql); $stmt->execute($p);
        return $stmt->fetchAll();
    }

    function ck_opd_filter_options(PDO $pdo): array {
        return ck_cache('opd_filter_options', 1800, function () use ($pdo) {
            $clinics = $pdo->query("SELECT clinic AS code, name FROM clinic
                                    WHERE name IS NOT NULL AND TRIM(name) <> ''
                                    ORDER BY name")->fetchAll();
            $pttypes = $pdo->query("SELECT pttype AS code, name FROM pttype
                                    WHERE (isuse IS NULL OR isuse = 'Y')
                                      AND name IS NOT NULL
                                    ORDER BY name")->fetchAll();
            return ['clinics' => $clinics, 'pttypes' => $pttypes];
        });
    }
}
