/* ============================================================
   OPD Dashboard - SQL Queries (Notepad)
   File: pages/dashboard/opd.php
   DB:   HOSxP XE (PostgreSQL)  - chk_hosxe @ 192.168.1.119
   Note: main_dep (NOT cur_dep) - 97% ของ cur_dep join clinic ไม่ติด
         diagtype = '1' = PDX (principal diagnosis)
   ============================================================ */

-- ตัวอย่างค่า filter ที่ใช้แทน :from / :to
--   :from = '2026-06-06'
--   :to   = '2026-07-05'


/* ========== KPI 1: ผู้ป่วยวันนี้ ========== */
SELECT COUNT(*) AS n FROM ovst WHERE vstdate = CURRENT_DATE;


/* ========== KPI 2: ผู้ป่วยเดือนนี้ ========== */
SELECT COUNT(*) AS n FROM ovst WHERE vstdate >= DATE_TRUNC('month', CURRENT_DATE);


/* ========== KPI 3: จำนวน visit ในช่วง (+ เฉลี่ย/วัน) ==========
   เอาผลลัพธ์ / จำนวนวันในช่วง = avg per day
================================================================ */
SELECT COUNT(*) AS n
FROM ovst o
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05'
  -- AND o.main_dep = 'CLINIC_CODE'
  -- AND o.pttype   = 'PTTYPE_CODE'
  -- AND o.hn       = '00012345'
;


/* ========== KPI 4: สิทธิ์มากสุด (Top pttype) ========== */
SELECT pt.name AS name, COUNT(*) AS cnt
FROM ovst o
LEFT JOIN pttype pt ON o.pttype = pt.pttype
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05'
GROUP BY pt.name
ORDER BY cnt DESC
LIMIT 1;


/* ========== CHART 1: แนวโน้มผู้ป่วย (Line, รายวัน) ========== */
SELECT TO_CHAR(o.vstdate, 'YYYY-MM-DD') AS label,
       COUNT(*) AS cnt
FROM ovst o
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05'
GROUP BY label
ORDER BY label;


/* ---------- (variant) รายเดือน ---------- */
SELECT TO_CHAR(o.vstdate, 'YYYY-MM') AS label,
       COUNT(*) AS cnt
FROM ovst o
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05'
GROUP BY label
ORDER BY label;


/* ---------- (variant) filter PDX = 'J06%' ---------- */
SELECT TO_CHAR(o.vstdate, 'YYYY-MM-DD') AS label,
       COUNT(*) AS cnt
FROM ovst o
JOIN ovstdiag dx ON dx.vn = o.vn AND dx.diagtype = '1'
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05'
  AND dx.icd10 LIKE 'J06%'
GROUP BY label
ORDER BY label;


/* ========== CHART 2: Top 15 แผนก (Horizontal Bar) ========== */
SELECT COALESCE(c.name, '(ไม่ระบุ)') AS label,
       COUNT(*) AS cnt
FROM ovst o
LEFT JOIN clinic c ON o.main_dep = c.clinic
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05'
GROUP BY c.name
ORDER BY cnt DESC
LIMIT 15;


/* ========== CHART 3: สัดส่วนตามสิทธิ์ (Doughnut) ========== */
SELECT COALESCE(pt.name, '(ไม่ระบุ)') AS label,
       COUNT(*) AS cnt
FROM ovst o
LEFT JOIN pttype pt ON o.pttype = pt.pttype
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05'
GROUP BY pt.name
ORDER BY cnt DESC
LIMIT 10;


/* ========== TABLE: Count (สำหรับ pagination) ========== */
SELECT COUNT(DISTINCT o.hn) AS n
FROM ovst o
LEFT JOIN ovstdiag dx ON dx.vn = o.vn AND dx.diagtype = '1'
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05';


/* ========== TABLE: Main Data (GROUP BY HN, 25 rows/page) ==========
   Sort mapping:
     hn          -> o.hn
     ptname      -> MAX(p.fname)
     first_visit -> MIN(o.vstdate)
     last_visit  -> MAX(o.vstdate)   (default)
     visits      -> COUNT(DISTINCT o.vn)
     clinics     -> COUNT(DISTINCT o.main_dep)
==================================================================== */
SELECT o.hn,
       TRIM(COALESCE(MAX(p.pname),'') ||
            COALESCE(MAX(p.fname),'') || ' ' ||
            COALESCE(MAX(p.lname),'')) AS ptname,
       TO_CHAR(MIN(o.vstdate), 'YYYY-MM-DD') AS first_visit,
       TO_CHAR(MAX(o.vstdate), 'YYYY-MM-DD') AS last_visit,
       COUNT(DISTINCT o.vn)        AS visits,
       COUNT(DISTINCT o.main_dep)  AS clinics,
       (array_agg(pt.name ORDER BY o.vstdate DESC, o.vsttime DESC))[1] AS latest_pttype,
       (array_agg(c.name  ORDER BY o.vstdate DESC, o.vsttime DESC))[1] AS latest_clinic
FROM ovst o
LEFT JOIN ovstdiag dx ON dx.vn = o.vn AND dx.diagtype = '1'
LEFT JOIN patient  p  ON o.hn       = p.hn
LEFT JOIN clinic   c  ON o.main_dep = c.clinic
LEFT JOIN pttype   pt ON o.pttype   = pt.pttype
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05'
  -- AND o.main_dep = 'CLINIC_CODE'
  -- AND o.pttype   = 'PTTYPE_CODE'
  -- AND o.hn       = '00012345'
GROUP BY o.hn
ORDER BY MAX(o.vstdate) DESC
LIMIT 25 OFFSET 0;


/* ---------- (variant) มี PDX filter = J06 ---------- */
SELECT o.hn,
       TRIM(COALESCE(MAX(p.pname),'') ||
            COALESCE(MAX(p.fname),'') || ' ' ||
            COALESCE(MAX(p.lname),'')) AS ptname,
       TO_CHAR(MIN(o.vstdate), 'YYYY-MM-DD') AS first_visit,
       TO_CHAR(MAX(o.vstdate), 'YYYY-MM-DD') AS last_visit,
       COUNT(DISTINCT o.vn)        AS visits,
       COUNT(DISTINCT o.main_dep)  AS clinics,
       (array_agg(pt.name ORDER BY o.vstdate DESC, o.vsttime DESC))[1] AS latest_pttype,
       (array_agg(c.name  ORDER BY o.vstdate DESC, o.vsttime DESC))[1] AS latest_clinic
FROM ovst o
JOIN ovstdiag dx ON dx.vn = o.vn AND dx.diagtype = '1'
LEFT JOIN patient  p  ON o.hn       = p.hn
LEFT JOIN clinic   c  ON o.main_dep = c.clinic
LEFT JOIN pttype   pt ON o.pttype   = pt.pttype
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05'
  AND dx.icd10 LIKE 'J06%'
GROUP BY o.hn
ORDER BY MAX(o.vstdate) DESC
LIMIT 25 OFFSET 0;


/* ========== EXPORT: ทั้งหมด (ไม่มี LIMIT) ========== */
SELECT o.hn,
       TRIM(COALESCE(MAX(p.pname),'') ||
            COALESCE(MAX(p.fname),'') || ' ' ||
            COALESCE(MAX(p.lname),'')) AS ptname,
       TO_CHAR(MIN(o.vstdate), 'YYYY-MM-DD') AS first_visit,
       TO_CHAR(MAX(o.vstdate), 'YYYY-MM-DD') AS last_visit,
       COUNT(DISTINCT o.vn)        AS visits,
       COUNT(DISTINCT o.main_dep)  AS clinics,
       (array_agg(c.name  ORDER BY o.vstdate DESC))[1] AS latest_clinic,
       (array_agg(pt.name ORDER BY o.vstdate DESC))[1] AS latest_pttype
FROM ovst o
LEFT JOIN ovstdiag dx ON dx.vn = o.vn AND dx.diagtype = '1'
LEFT JOIN patient  p  ON o.hn       = p.hn
LEFT JOIN clinic   c  ON o.main_dep = c.clinic
LEFT JOIN pttype   pt ON o.pttype   = pt.pttype
WHERE o.vstdate BETWEEN '2026-06-06' AND '2026-07-05'
GROUP BY o.hn
ORDER BY MAX(o.vstdate) DESC;


/* ========== FILTER DROPDOWNS (โหลดครั้งเดียวตอนเปิดหน้า) ========== */

-- แผนก (Clinics)
SELECT clinic AS code, name
FROM clinic
WHERE name IS NOT NULL AND TRIM(name) <> ''
ORDER BY name;

-- สิทธิ์ (Pttype)
SELECT pttype AS code, name
FROM pttype
WHERE (isuse IS NULL OR isuse = 'Y')
  AND name IS NOT NULL
ORDER BY name;


/* ============================================================
   END - OPD Dashboard Queries
   ============================================================ */
