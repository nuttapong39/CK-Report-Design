<?php
/**
 * Overview Dashboard queries — cross-feature aggregations
 * Reused across Alerts panel + Heatmap widget on the landing page.
 */

if (!function_exists('ck_overview_alerts')) {

    function ck_overview_alerts(PDO $pdo): array {
        return [
            'clinical' => ck_overview_alerts_clinical($pdo),
            'business' => ck_overview_alerts_business($pdo),
            'records'  => ck_overview_alerts_records($pdo),
        ];
    }

    function ck_overview_alerts_clinical(PDO $pdo): array {
        // Diagnosis groups to watch — ICD10 prefix, label, severity color
        $groups = [
            ['A41', 'Sepsis',  '#dc2626'],
            ['I21', 'MI',      '#ef4444'],
            ['I63', 'Stroke',  '#7c3aed'],
            ['I64', 'Stroke (unspecified)', '#7c3aed'],
        ];

        $sql = "SELECT dx.icd10, o.hn,
                       TRIM(COALESCE(p.pname,'') || COALESCE(p.fname,'') || ' ' || COALESCE(p.lname,'')) AS ptname,
                       TO_CHAR(o.vsttime, 'HH24:MI') AS vsttime,
                       COALESCE(c.name, o.main_dep) AS clinic
                FROM ovst o
                JOIN ovstdiag dx ON dx.vn = o.vn AND dx.diagtype = '1'
                LEFT JOIN patient p ON o.hn = p.hn
                LEFT JOIN clinic  c ON o.main_dep = c.clinic
                WHERE o.vstdate = CURRENT_DATE
                  AND (dx.icd10 LIKE 'A41%' OR dx.icd10 LIKE 'I21%'
                    OR dx.icd10 LIKE 'I63%' OR dx.icd10 LIKE 'I64%')
                ORDER BY o.vsttime DESC
                LIMIT 30";
        $rows = $pdo->query($sql)->fetchAll();

        $out = [];
        foreach ($groups as [$prefix, $label, $color]) {
            $matches = array_values(array_filter($rows, fn($r) => str_starts_with($r['icd10'], $prefix)));
            $out[] = [
                'label'   => $label,
                'icd_pfx' => $prefix,
                'color'   => $color,
                'count'   => count($matches),
                'cases'   => array_slice($matches, 0, 5),
            ];
        }
        return $out;
    }

    function ck_overview_alerts_business(PDO $pdo): array {
        // 1) LOS > 30 days (still admitted)
        $losSql = "SELECT i.hn,
                          TRIM(COALESCE(MAX(p.pname),'') || COALESCE(MAX(p.fname),'') || ' ' || COALESCE(MAX(p.lname),'')) AS ptname,
                          MAX(w.name) AS ward,
                          MIN(i.regdate) AS regdate,
                          (CURRENT_DATE - MIN(i.regdate)) AS los_days
                   FROM ipt i
                   LEFT JOIN patient p ON i.hn = p.hn
                   LEFT JOIN ward w ON i.ward = w.ward
                   WHERE i.dchdate IS NULL
                     AND i.regdate < CURRENT_DATE - INTERVAL '30 days'
                   GROUP BY i.hn
                   ORDER BY los_days DESC
                   LIMIT 10";
        $losCases = $pdo->query($losSql)->fetchAll();

        // 2) Currently admitted
        $curAdmits = (int)$pdo->query("SELECT COUNT(DISTINCT hn) AS n FROM ipt WHERE dchdate IS NULL")->fetch()['n'];

        // 3+4) OPD today headcount + unique patients — single query
        $opdRow   = $pdo->query("SELECT COUNT(*) AS n, COUNT(DISTINCT hn) AS u FROM ovst WHERE vstdate = CURRENT_DATE")->fetch();
        $opdToday  = (int)$opdRow['n'];
        $opdUnique = (int)$opdRow['u'];

        return [
            'los_over_30' => [
                'count' => count($losCases),
                'cases' => $losCases,
            ],
            'current_admits' => $curAdmits,
            'opd_today'      => $opdToday,
            'opd_unique_hn'  => $opdUnique,
        ];
    }

    function ck_overview_alerts_records(PDO $pdo): array {
        // Busiest hour today (peak workload)
        $peakSql = "SELECT EXTRACT(HOUR FROM vsttime) AS hr, COUNT(*) AS n
                    FROM ovst
                    WHERE vstdate = CURRENT_DATE AND vsttime IS NOT NULL
                    GROUP BY hr ORDER BY n DESC LIMIT 1";
        $peak = $pdo->query($peakSql)->fetch() ?: null;

        // Top clinic today
        $topClinicSql = "SELECT COALESCE(c.name, '(ไม่ระบุ)') AS clinic, COUNT(*) AS n
                         FROM ovst o
                         LEFT JOIN clinic c ON o.main_dep = c.clinic
                         WHERE o.vstdate = CURRENT_DATE
                         GROUP BY c.name ORDER BY n DESC LIMIT 1";
        $topClinic = $pdo->query($topClinicSql)->fetch() ?: null;

        // Max daily revenue this month
        $maxRevSql = "SELECT TO_CHAR(vstdate, 'DD/MM/YYYY') AS d, SUM(qty * unitprice) AS amt
                      FROM opitemrece
                      WHERE vstdate >= DATE_TRUNC('month', CURRENT_DATE)
                      GROUP BY vstdate ORDER BY amt DESC LIMIT 1";
        $maxRev = $pdo->query($maxRevSql)->fetch() ?: null;

        // Busiest OPD day this month
        $maxDaySql = "SELECT TO_CHAR(vstdate, 'DD/MM/YYYY') AS d, COUNT(*) AS n
                      FROM ovst
                      WHERE vstdate >= DATE_TRUNC('month', CURRENT_DATE)
                      GROUP BY vstdate ORDER BY n DESC LIMIT 1";
        $maxDay = $pdo->query($maxDaySql)->fetch() ?: null;

        return [
            'peak_hour_today' => $peak    ? ['hour' => (int)$peak['hr'], 'count' => (int)$peak['n']] : null,
            'top_clinic_today'=> $topClinic,
            'max_rev_month'   => $maxRev  ? ['date' => $maxRev['d'], 'amount' => (float)$maxRev['amt']] : null,
            'max_day_month'   => $maxDay  ? ['date' => $maxDay['d'], 'count'  => (int)$maxDay['n']]    : null,
        ];
    }

    /**
     * OPD visit calendar heatmap (GitHub-style).
     * Returns per-day counts covering [from, to], plus stats.
     * Frontend renders as weeks-as-columns × 7 day rows.
     */
    function ck_overview_heatmap(PDO $pdo, string $from, string $to): array {
        $sql = "SELECT TO_CHAR(vstdate, 'YYYY-MM-DD') AS d, COUNT(*) AS cnt
                FROM ovst
                WHERE vstdate BETWEEN :from AND :to
                GROUP BY vstdate
                ORDER BY vstdate";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':from' => $from, ':to' => $to]);
        $rows = $stmt->fetchAll();

        $days = [];
        $max = 0; $total = 0; $activeDays = 0;
        $peakDate = null;

        foreach ($rows as $r) {
            $cnt = (int)$r['cnt'];
            $days[$r['d']] = $cnt;
            $total += $cnt;
            if ($cnt > 0) $activeDays++;
            if ($cnt > $max) { $max = $cnt; $peakDate = $r['d']; }
        }

        $dateSpan = max(1, (strtotime($to) - strtotime($from)) / 86400 + 1);
        $avgPerDay = $activeDays > 0 ? round($total / $activeDays, 1) : 0;

        return [
            'days'         => (object)$days,   // stable object keyed by date
            'max'          => $max,
            'total'        => $total,
            'active_days'  => $activeDays,
            'span_days'    => (int)$dateSpan,
            'avg_per_day'  => $avgPerDay,
            'peak'         => $peakDate !== null ? ['date' => $peakDate, 'count' => $max] : null,
            'from'         => $from,
            'to'           => $to,
        ];
    }
}
