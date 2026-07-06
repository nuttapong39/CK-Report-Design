<?php
/**
 * Reports Store — SQLite database for prefab reports
 *
 * Location: data/reports.db (auto-created on first access)
 * Schema:  reports table with title, description, category, icon, sql, ...
 *
 * Usage:
 *   require_once __DIR__ . '/reports_db.php';
 *   $db = ck_reports_db();
 *   $rows = $db->query("SELECT * FROM reports")->fetchAll();
 */

if (!function_exists('ck_reports_db')) {

    function ck_reports_db_path(): string {
        return __DIR__ . '/../data/reports.db';
    }

    function ck_reports_db(): PDO {
        static $pdo = null;
        if ($pdo !== null) return $pdo;

        $path = ck_reports_db_path();
        $dir  = dirname($path);
        if (!is_dir($dir)) @mkdir($dir, 0755, true);

        $isNew = !file_exists($path);

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');

        ck_reports_migrate($pdo);

        if ($isNew) ck_reports_seed($pdo);

        return $pdo;
    }

    function ck_reports_migrate(PDO $db): void {
        $db->exec("
            CREATE TABLE IF NOT EXISTS reports (
                id                INTEGER PRIMARY KEY AUTOINCREMENT,
                title             TEXT NOT NULL,
                description       TEXT DEFAULT '',
                category          TEXT NOT NULL DEFAULT 'อื่นๆ',
                icon              TEXT NOT NULL DEFAULT 'description',
                sql               TEXT NOT NULL,
                needs_date_range  INTEGER NOT NULL DEFAULT 1,
                row_limit         INTEGER NOT NULL DEFAULT 10000,
                sort_order        INTEGER NOT NULL DEFAULT 0,
                is_active         INTEGER NOT NULL DEFAULT 1,
                created_at        TEXT NOT NULL DEFAULT (datetime('now','+7 hours')),
                updated_at        TEXT NOT NULL DEFAULT (datetime('now','+7 hours'))
            );
        ");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_reports_category ON reports(category)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_reports_sort     ON reports(sort_order, id)");
    }

    function ck_report_categories(): array {
        return [
            'OPD'           => ['icon' => 'stethoscope',      'color' => '#059669'],
            'IPD'           => ['icon' => 'bed',              'color' => '#7c3aed'],
            'ยา / เวชภัณฑ์' => ['icon' => 'medication',       'color' => '#ea580c'],
            'รายได้ / การเงิน' => ['icon' => 'payments',      'color' => '#0891b2'],
            'Lab / X-ray'   => ['icon' => 'biotech',          'color' => '#dc2626'],
            'อื่นๆ'          => ['icon' => 'folder',           'color' => '#64748b'],
        ];
    }

    function ck_reports_seed(PDO $db): void {
        $seed = ck_reports_seed_data();
        $stmt = $db->prepare("
            INSERT INTO reports (title, description, category, icon, sql, needs_date_range, sort_order)
            VALUES (:title, :description, :category, :icon, :sql, :needs, :sort)
        ");
        foreach ($seed as $i => $r) {
            $needs = (str_contains($r['sql'], '{FROM}') || str_contains($r['sql'], '{TO}')) ? 1 : 0;
            $stmt->execute([
                ':title'       => $r['title'],
                ':description' => $r['description'],
                ':category'    => $r['category'],
                ':icon'        => $r['icon'],
                ':sql'         => $r['sql'],
                ':needs'       => $needs,
                ':sort'        => ($i + 1) * 10,
            ]);
        }
    }

    function ck_reports_seed_data(): array {
        return [
            [
                'title' => 'คนไข้ Sepsis ที่ ER',
                'description' => 'ผู้ป่วยที่มา ER แล้ววินิจฉัย Sepsis (ICD10 A41.*)',
                'category' => 'OPD',
                'icon' => 'emergency',
                'sql' => "SELECT o.hn AS \"HN\",
       TRIM(COALESCE(p.pname,'')||COALESCE(p.fname,'')||' '||COALESCE(p.lname,'')) AS \"ชื่อ-สกุล\",
       TO_CHAR(o.vstdate,'DD/MM/YYYY') AS \"วันที่ตรวจ\",
       dx.icd10 AS \"ICD10\",
       c.name AS \"แผนก\",
       pt.name AS \"สิทธิ์\"
FROM ovst o
JOIN ovstdiag dx ON o.vn = dx.vn AND dx.diagtype = '1'
LEFT JOIN patient p ON o.hn = p.hn
LEFT JOIN clinic c ON o.main_dep = c.clinic
LEFT JOIN pttype pt ON o.pttype = pt.pttype
WHERE dx.icd10 LIKE 'A41%'
  AND o.vstdate BETWEEN '{FROM}' AND '{TO}'
ORDER BY o.vstdate DESC",
            ],
            [
                'title' => 'Top 20 การวินิจฉัย OPD',
                'description' => 'จัดอันดับ ICD10 ที่มา OPD บ่อยที่สุด',
                'category' => 'OPD',
                'icon' => 'leaderboard',
                'sql' => "SELECT dx.icd10 AS \"ICD10\",
       COUNT(DISTINCT o.vn) AS \"จำนวน visits\",
       COUNT(DISTINCT o.hn) AS \"จำนวนผู้ป่วย\"
FROM ovst o
JOIN ovstdiag dx ON o.vn = dx.vn AND dx.diagtype = '1'
WHERE o.vstdate BETWEEN '{FROM}' AND '{TO}'
GROUP BY dx.icd10
ORDER BY COUNT(*) DESC
LIMIT 20",
            ],
            [
                'title' => 'ผู้ป่วยเบาหวานที่มา OPD',
                'description' => 'DM Type 1/2 (E10-E14) ที่มา OPD ในช่วงที่เลือก',
                'category' => 'OPD',
                'icon' => 'water_drop',
                'sql' => "SELECT o.hn AS \"HN\",
       TRIM(COALESCE(p.pname,'')||COALESCE(p.fname,'')||' '||COALESCE(p.lname,'')) AS \"ชื่อ-สกุล\",
       COUNT(DISTINCT o.vn) AS \"จำนวน visits\",
       TO_CHAR(MAX(o.vstdate),'DD/MM/YYYY') AS \"ตรวจล่าสุด\",
       (array_agg(dx.icd10 ORDER BY o.vstdate DESC))[1] AS \"ICD10 ล่าสุด\"
FROM ovst o
JOIN ovstdiag dx ON o.vn = dx.vn AND dx.diagtype = '1'
LEFT JOIN patient p ON o.hn = p.hn
WHERE dx.icd10 LIKE 'E1_%'
  AND o.vstdate BETWEEN '{FROM}' AND '{TO}'
GROUP BY o.hn
ORDER BY COUNT(DISTINCT o.vn) DESC",
            ],
            [
                'title' => 'Admission LOS มากกว่า 7 วัน',
                'description' => 'ผู้ป่วย IPD ที่นอนโรงพยาบาลนานเกิน 7 วัน',
                'category' => 'IPD',
                'icon' => 'schedule',
                'sql' => "SELECT i.an AS \"AN\",
       i.hn AS \"HN\",
       TRIM(COALESCE(p.pname,'')||COALESCE(p.fname,'')||' '||COALESCE(p.lname,'')) AS \"ชื่อ-สกุล\",
       w.name AS \"Ward\",
       TO_CHAR(i.regdate,'DD/MM/YYYY') AS \"Admit\",
       CASE WHEN i.dchdate IS NULL THEN '(ยังไม่ discharge)' ELSE TO_CHAR(i.dchdate,'DD/MM/YYYY') END AS \"Discharge\",
       a.los AS \"LOS (วัน)\",
       pt.name AS \"สิทธิ์\"
FROM ipt i
LEFT JOIN patient p ON i.hn = p.hn
LEFT JOIN ward w ON i.ward = w.ward
LEFT JOIN an_stat a ON i.an = a.an
LEFT JOIN pttype pt ON i.pttype = pt.pttype
WHERE a.los > 7
  AND i.regdate BETWEEN '{FROM}' AND '{TO}'
ORDER BY a.los DESC",
            ],
            [
                'title' => 'Top 10 DRG (IPD)',
                'description' => 'จัดอันดับ DRG ที่พบบ่อยใน IPD พร้อม RW เฉลี่ย',
                'category' => 'IPD',
                'icon' => 'analytics',
                'sql' => "SELECT a.drg AS \"DRG\",
       COUNT(*) AS \"จำนวน\",
       ROUND(AVG(a.rw)::numeric, 3) AS \"RW เฉลี่ย\",
       ROUND(AVG(a.los)::numeric, 1) AS \"LOS เฉลี่ย (วัน)\",
       ROUND(SUM(a.income)::numeric, 2) AS \"รายรับรวม\"
FROM ipt i
JOIN an_stat a ON i.an = a.an
WHERE a.drg IS NOT NULL AND a.drg <> ''
  AND i.regdate BETWEEN '{FROM}' AND '{TO}'
GROUP BY a.drg
ORDER BY COUNT(*) DESC
LIMIT 10",
            ],
            [
                'title' => 'ยา High-Alert ที่ถูกสั่งจ่าย',
                'description' => 'ยาความเสี่ยงสูง (Warfarin, Insulin, Digoxin, Heparin ฯลฯ)',
                'category' => 'ยา / เวชภัณฑ์',
                'icon' => 'warning',
                'sql' => "SELECT o.hn AS \"HN\",
       TRIM(COALESCE(p.pname,'')||COALESCE(p.fname,'')||' '||COALESCE(p.lname,'')) AS \"ชื่อ-สกุล\",
       TO_CHAR(o.vstdate,'DD/MM/YYYY') AS \"วันที่\",
       d.name AS \"ชื่อยา\",
       o.qty AS \"จำนวน\",
       d.strength AS \"ความแรง\",
       pt.name AS \"สิทธิ์\"
FROM opitemrece o
JOIN drugitems d ON o.icode = d.icode
LEFT JOIN patient p ON o.hn = p.hn
LEFT JOIN pttype pt ON o.pttype = pt.pttype
WHERE (d.name ILIKE '%warfarin%'
    OR d.name ILIKE '%insulin%'
    OR d.name ILIKE '%digoxin%'
    OR d.name ILIKE '%heparin%'
    OR d.name ILIKE '%methotrexate%'
    OR d.high_cost = 'Y')
  AND o.vstdate BETWEEN '{FROM}' AND '{TO}'
ORDER BY o.vstdate DESC, o.hn",
            ],
            [
                'title' => 'Top 10 ยาปฏิชีวนะ',
                'description' => 'ยากลุ่ม Antibiotic ที่จ่ายบ่อยที่สุด',
                'category' => 'ยา / เวชภัณฑ์',
                'icon' => 'vaccines',
                'sql' => "SELECT d.name AS \"ชื่อยา\",
       COUNT(*) AS \"รายการสั่งจ่าย\",
       COUNT(DISTINCT o.hn) AS \"ผู้ป่วย\",
       SUM(o.qty) AS \"จำนวนรวม\",
       ROUND(SUM(o.qty * o.unitprice)::numeric, 2) AS \"มูลค่ารวม\"
FROM opitemrece o
JOIN drugitems d ON o.icode = d.icode
WHERE (d.therapeuticgroup ILIKE '%antib%'
    OR d.therapeutic ILIKE '%antib%'
    OR d.name ILIKE '%cillin%'
    OR d.name ILIKE '%cef%'
    OR d.name ILIKE '%azithromycin%')
  AND o.vstdate BETWEEN '{FROM}' AND '{TO}'
GROUP BY d.name
ORDER BY COUNT(*) DESC
LIMIT 10",
            ],
            [
                'title' => 'สิทธิ์ประกันสังคม (รายได้)',
                'description' => 'ผู้ป่วยสิทธิ์ ปกส. + ยอดค่ารักษา',
                'category' => 'รายได้ / การเงิน',
                'icon' => 'health_and_safety',
                'sql' => "SELECT o.hn AS \"HN\",
       TRIM(COALESCE(MAX(p.pname),'')||COALESCE(MAX(p.fname),'')||' '||COALESCE(MAX(p.lname),'')) AS \"ชื่อ-สกุล\",
       COUNT(*) AS \"รายการ\",
       TO_CHAR(MAX(o.vstdate),'DD/MM/YYYY') AS \"ครั้งล่าสุด\",
       ROUND(SUM(o.qty * o.unitprice)::numeric, 2) AS \"ยอดรวม (บาท)\",
       MAX(pt.name) AS \"สิทธิ์\"
FROM opitemrece o
LEFT JOIN patient p ON o.hn = p.hn
LEFT JOIN pttype pt ON o.pttype = pt.pttype
WHERE pt.name ILIKE '%ประกันสังคม%'
  AND o.vstdate BETWEEN '{FROM}' AND '{TO}'
GROUP BY o.hn
ORDER BY SUM(o.qty * o.unitprice) DESC",
            ],
            [
                'title' => 'Top 20 หมวดรายรับ',
                'description' => 'จัดอันดับหมวดค่าใช้จ่ายที่มียอดรวมสูงสุด',
                'category' => 'รายได้ / การเงิน',
                'icon' => 'stacked_bar_chart',
                'sql' => "SELECT COALESCE(inc.name, o.income) AS \"หมวดรายรับ\",
       COUNT(*) AS \"รายการ\",
       COUNT(DISTINCT o.hn) AS \"ผู้ป่วย\",
       ROUND(SUM(o.qty * o.unitprice)::numeric, 2) AS \"ยอดรวม (บาท)\"
FROM opitemrece o
LEFT JOIN income inc ON o.income = inc.income
WHERE o.vstdate BETWEEN '{FROM}' AND '{TO}'
GROUP BY 1
ORDER BY SUM(o.qty * o.unitprice) DESC
LIMIT 20",
            ],
            [
                'title' => 'สรุปการมา OPD รายวัน',
                'description' => 'จำนวนผู้ป่วย OPD รายวัน + สิทธิ์ที่มาบ่อยสุด',
                'category' => 'อื่นๆ',
                'icon' => 'today',
                'sql' => "SELECT TO_CHAR(o.vstdate,'DD/MM/YYYY') AS \"วันที่\",
       COUNT(DISTINCT o.vn) AS \"จำนวน visits\",
       COUNT(DISTINCT o.hn) AS \"จำนวนผู้ป่วย\",
       (array_agg(pt.name ORDER BY (SELECT COUNT(*) FROM ovst o2 WHERE o2.vstdate = o.vstdate AND o2.pttype = pt.pttype) DESC))[1] AS \"สิทธิ์มากสุด\"
FROM ovst o
LEFT JOIN pttype pt ON o.pttype = pt.pttype
WHERE o.vstdate BETWEEN '{FROM}' AND '{TO}'
GROUP BY o.vstdate
ORDER BY o.vstdate DESC",
            ],
        ];
    }

    function ck_reports_reset(PDO $db): void {
        $db->exec("DELETE FROM reports");
        $db->exec("DELETE FROM sqlite_sequence WHERE name = 'reports'");
        ck_reports_seed($db);
    }
}
