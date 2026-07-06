<?php
if (!function_exists('ck_authencode_filters')) {

    function ck_authencode_filters(array $raw): array {
        $today = date('Y-m-d');
        $from  = $raw['from'] ?? date('Y-m-d', strtotime('-29 days'));
        $to    = $raw['to']   ?? $today;
        return [
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : date('Y-m-d', strtotime('-29 days')),
            'to'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)   ? $to   : $today,
        ];
    }

    function ck_authencode_kpi(PDO $pdo, array $f): array {
        $params = [':from' => $f['from'], ':to' => $f['to']];

        $stmt = $pdo->prepare("
            SELECT COUNT(*)             AS total_visits,
                   COUNT(DISTINCT v.hn) AS total_hn
            FROM visit_pttype vp
            JOIN ovst v ON v.vn = vp.vn
            WHERE vp.auth_code IS NULL
              AND v.vstdate BETWEEN :from AND :to
        ");
        $stmt->execute($params);
        $kpi = $stmt->fetch();

        $todayRow = $pdo->query("
            SELECT COUNT(*) AS n
            FROM visit_pttype vp
            JOIN ovst v ON v.vn = vp.vn
            WHERE vp.auth_code IS NULL AND v.vstdate = CURRENT_DATE
        ")->fetch();

        $totalStmt = $pdo->prepare("SELECT COUNT(*) AS n FROM ovst WHERE vstdate BETWEEN :from AND :to");
        $totalStmt->execute($params);
        $totalVisits = (int)$totalStmt->fetch()['n'];

        $topPt = $pdo->prepare("
            SELECT COALESCE(pt.name, '(ไม่ระบุ)') AS name, COUNT(*) AS cnt
            FROM visit_pttype vp
            JOIN ovst v ON v.vn = vp.vn
            LEFT JOIN pttype pt ON vp.pttype = pt.pttype
            WHERE vp.auth_code IS NULL AND v.vstdate BETWEEN :from AND :to
            GROUP BY pt.name
            ORDER BY cnt DESC
            LIMIT 1
        ");
        $topPt->execute($params);
        $top = $topPt->fetch() ?: ['name' => '-', 'cnt' => 0];

        $total = (int)($kpi['total_visits'] ?? 0);

        return [
            'total_visits' => $total,
            'total_hn'     => (int)($kpi['total_hn']  ?? 0),
            'today'        => (int)($todayRow['n']     ?? 0),
            'pct_missing'  => $totalVisits > 0 ? round($total / $totalVisits * 100, 1) : 0,
            'top_pttype'   => $top['name'],
            'top_pttype_n' => (int)$top['cnt'],
        ];
    }

    function ck_authencode_table(PDO $pdo, array $f, int $page = 1, int $perPage = 25): array {
        $params = [':from' => $f['from'], ':to' => $f['to']];

        $countStmt = $pdo->prepare("
            SELECT COUNT(*) AS n
            FROM visit_pttype vp
            JOIN ovst v ON v.vn = vp.vn
            WHERE vp.auth_code IS NULL AND v.vstdate BETWEEN :from AND :to
        ");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetch()['n'];

        $page    = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $offset  = ($page - 1) * $perPage;

        $stmt = $pdo->prepare("
            SELECT v.vn,
                   v.hn,
                   TRIM(COALESCE(p.pname,'') || COALESCE(p.fname,'') || ' ' || COALESCE(p.lname,'')) AS ptname,
                   TO_CHAR(v.vstdate, 'YYYY-MM-DD') AS vstdate,
                   vp.pttype,
                   COALESCE(pt.name, vp.pttype, '(ไม่ระบุ)') AS pttype_name,
                   vp.staff,
                   vp.pttypeno
            FROM visit_pttype vp
            JOIN ovst v    ON v.vn  = vp.vn
            JOIN patient p ON p.hn  = v.hn
            LEFT JOIN pttype pt ON vp.pttype = pt.pttype
            WHERE vp.auth_code IS NULL
              AND v.vstdate BETWEEN :from AND :to
            ORDER BY v.vstdate DESC, v.vn DESC
            LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute($params);

        return [
            'rows'     => $stmt->fetchAll(),
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => (int)ceil($total / $perPage),
        ];
    }

    function ck_authencode_patients_for_notify(PDO $pdo, array $f, int $limit = 120): array {
        $stmt = $pdo->prepare("
            SELECT v.hn,
                   TRIM(COALESCE(p.pname,'') || COALESCE(p.fname,'') || ' ' || COALESCE(p.lname,'')) AS ptname,
                   TO_CHAR(v.vstdate, 'YYYY-MM-DD') AS vstdate,
                   COALESCE(pt.name, vp.pttype, '(ไม่ระบุ)') AS pttype_name
            FROM visit_pttype vp
            JOIN ovst v    ON v.vn  = vp.vn
            JOIN patient p ON p.hn  = v.hn
            LEFT JOIN pttype pt ON vp.pttype = pt.pttype
            WHERE vp.auth_code IS NULL
              AND v.vstdate BETWEEN :from AND :to
            ORDER BY v.vstdate DESC, v.vn DESC
            LIMIT $limit
        ");
        $stmt->execute([':from' => $f['from'], ':to' => $f['to']]);
        return $stmt->fetchAll();
    }

    function ck_authencode_top3_pttype(PDO $pdo, array $f): array {
        $stmt = $pdo->prepare("
            SELECT COALESCE(pt.name, '(ไม่ระบุ)') AS name, COUNT(*) AS cnt
            FROM visit_pttype vp
            JOIN ovst v ON v.vn = vp.vn
            LEFT JOIN pttype pt ON vp.pttype = pt.pttype
            WHERE vp.auth_code IS NULL AND v.vstdate BETWEEN :from AND :to
            GROUP BY pt.name
            ORDER BY cnt DESC
            LIMIT 3
        ");
        $stmt->execute([':from' => $f['from'], ':to' => $f['to']]);
        return $stmt->fetchAll();
    }
}
