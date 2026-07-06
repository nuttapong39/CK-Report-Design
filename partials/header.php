<?php
/**
 * HR-CENTER 4.0 Layout — CK Report Design
 *
 * Variables:
 *   $PAGE_TITLE — page title (topbar breadcrumb + <title>)
 *   $PAGE_KEY   — active nav key: home, opd, drug, income, ipd, terminal, settings
 *   $EXTRA_HEAD — extra HTML injected into <head>
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';

$APP        = ck_app_config();
$PAGE_TITLE = $PAGE_TITLE ?? $APP['app_name'];
$PAGE_KEY   = $PAGE_KEY   ?? '';
$EXTRA_HEAD = $EXTRA_HEAD ?? '';

/* ---- DB connection status (used by topbar indicator) ---- */
$dbStatus = ['ok' => false, 'message' => 'ยังไม่ได้เชื่อมต่อ'];
try {
    ck_pdo()->query('SELECT 1');
    $dbStatus = ['ok' => true, 'message' => 'เชื่อมต่อฐานข้อมูลแล้ว'];
} catch (Throwable $e) {
    $dbStatus = ['ok' => false, 'message' => 'ต่อฐานข้อมูลไม่ได้: ' . $e->getMessage()];
}

/* Root prefix — pages under /pages/* need "../../" to reach project root */
$ROOT = defined('CK_ROOT_PREFIX') ? CK_ROOT_PREFIX : '';

function ck_active(string $key, string $cur): string { return $key === $cur ? ' active' : ''; }
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= ck_e($PAGE_TITLE) ?> | <?= ck_e($APP['app_name']) ?> · <?= ck_e($APP['hospital_name_th']) ?></title>

<!-- Bootstrap: local copy (no CDN dependency) -->
<link href="<?= $ROOT ?>assets/lib/bootstrap.min.css" rel="stylesheet">
<!-- SweetAlert2: local copy -->
<link href="<?= $ROOT ?>assets/lib/sweetalert2.min.css" rel="stylesheet">

<!-- Google Fonts: preconnect + non-render-blocking load -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" as="style"
      href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap"
      onload="this.onload=null;this.rel='stylesheet'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet"></noscript>
<link rel="preload" as="style"
      href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
      onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"></noscript>

<!-- Chart.js: local copy — loads instantly from local server -->
<script src="<?= $ROOT ?>assets/lib/chart.umd.min.js"></script>
<!-- SweetAlert2: local, deferred — only needed on user interaction -->
<script src="<?= $ROOT ?>assets/lib/sweetalert2.min.js" defer></script>

<!-- Apply theme + sidebar state before render to prevent flash -->
<script>
(function(){
  var t = localStorage.getItem('ckh-theme') || 'light';
  var f = localStorage.getItem('ckh-fontsize') || 'normal';
  var s = localStorage.getItem('ckh-sidebar-hidden') === '1';
  var h = document.documentElement;
  if (t !== 'light') h.setAttribute('data-theme', t);
  if (f !== 'normal') h.setAttribute('data-fontsize', f);
  if (s) h.classList.add('ckh-sidebar-hidden');
})();
</script>

<style>
/* ===========================
   DESIGN SYSTEM — HR-CENTER 4.0
   =========================== */
:root {
  --sw: 260px;
  --th: 64px;
  --blue: #1d4ed8;
  --blue-50: #eff6ff;
  --blue-100: #dbeafe;
  --blue-600: #2563eb;
  --green: #059669;
  --red: #dc2626;
  --amber: #d97706;
  --indigo: #4f46e5;
  --teal: #0891b2;
  --purple: #7c3aed;
  --page-bg: #f8fafc;
  --sidebar-bg: #ffffff;
  --topbar-bg: #ffffff;
  --border: #e2e8f0;
  --text: #0f172a;
  --muted: #64748b;
  --section-lbl: #94a3b8;
  --card-bg: #ffffff;
  --card-border: #e2e8f0;
  --nav-ic-bg: #f1f5f9;
  --th-head-bg: #f8fafc;
  --input-bg: #ffffff;
  --card-shadow: 0 1px 3px rgba(0,0,0,.07), 0 1px 2px rgba(0,0,0,.05);
  --card-shadow-hover: 0 4px 16px rgba(0,0,0,.10);
  --fs: 16px;
}
html[data-theme="dark"] {
  --blue: #60a5fa;
  --blue-50: rgba(96,165,250,.13);
  --blue-100: rgba(96,165,250,.22);
  --page-bg: #0f172a;
  --sidebar-bg: #1e293b;
  --topbar-bg: #1e293b;
  --border: #334155;
  --text: #f1f5f9;
  --muted: #94a3b8;
  --section-lbl: #475569;
  --card-bg: #1e293b;
  --card-border: #334155;
  --nav-ic-bg: rgba(255,255,255,.08);
  --th-head-bg: #0f172a;
  --input-bg: #0f172a;
  --card-shadow: 0 1px 3px rgba(0,0,0,.3), 0 1px 2px rgba(0,0,0,.2);
  --card-shadow-hover: 0 4px 16px rgba(0,0,0,.4);
}
html[data-fontsize="small"]  { font-size: 14px; --fs: 14px; }
html[data-fontsize="normal"] { font-size: 16px; --fs: 16px; }
html[data-fontsize="large"]  { font-size: 18px; --fs: 18px; }
html[data-fontsize="xlarge"] { font-size: 20px; --fs: 20px; }

.msi {
  font-family: 'Material Symbols Outlined';
  font-weight: normal; font-style: normal;
  font-size: 1.15em; line-height: 1;
  letter-spacing: normal; text-transform: none;
  display: inline-block; white-space: nowrap; direction: ltr;
  -webkit-font-smoothing: antialiased;
  vertical-align: -0.2em;
  font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24;
  user-select: none; pointer-events: none;
}
.msi-o { font-variation-settings: 'FILL' 0, 'wght' 300, 'GRAD' 0, 'opsz' 20; }
.msi-2x { font-size: 2em; }
@keyframes msi-spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
.msi-spin { animation: msi-spin .8s linear infinite; display: inline-block; }

*, *::before, *::after { box-sizing: border-box; }
html, body { height: 100%; margin: 0; padding: 0; }
body {
  font-family: "Kanit", system-ui, -apple-system, 'Segoe UI', sans-serif;
  font-size: var(--fs, 16px);
  font-weight: 300;
  color: var(--text);
  background: var(--page-bg);
  -webkit-font-smoothing: antialiased;
  transition: background .25s, color .25s;
}
h1, h2, h3, h4, h5, h6 { font-weight: 700; }

::-webkit-scrollbar { width: 5px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 99px; }
::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

/* ===========================
   SIDEBAR
   =========================== */
#ckh-sidebar {
  position: fixed;
  top: 0; left: 0; bottom: 0;
  width: var(--sw);
  background: var(--sidebar-bg);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  z-index: 1040;
  overflow-y: auto;
  overflow-x: hidden;
  transition: transform .3s cubic-bezier(.4,0,.2,1);
}
.sidebar-brand {
  padding: 14px 16px 12px;
  border-bottom: 1px solid var(--border);
  flex-shrink: 0;
}
.brand-link {
  display: flex; align-items: center; gap: 10px;
  text-decoration: none; color: inherit;
}
.brand-logo {
  width: 40px; height: 40px;
  border-radius: 10px;
  object-fit: cover;
  flex-shrink: 0;
}
.brand-logo-ic {
  width: 40px; height: 40px;
  border-radius: 10px;
  background: linear-gradient(135deg, #1d4ed8 0%, #10b981 100%);
  display: grid; place-items: center;
  color: #fff; font-size: 1.1rem;
  flex-shrink: 0;
}
.brand-title { font-weight: 700; font-size: .93rem; color: var(--text); line-height: 1.2; }
.brand-sub   { font-size: .72rem; color: var(--muted); }

.sidebar-nav { flex: 1; padding: 10px 8px 8px; overflow-y: auto; }
.nav-section-label {
  padding: 14px 8px 4px;
  font-size: .68rem;
  font-weight: 600;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: var(--section-lbl);
  user-select: none;
}
.nav-section-label:first-child { padding-top: 4px; }
a.nav-item {
  display: flex; align-items: center; gap: 10px;
  padding: 8px 10px;
  border-radius: 8px;
  color: var(--text);
  text-decoration: none;
  font-size: .92rem;
  font-weight: 500;
  transition: background .15s, color .15s;
  margin-bottom: 2px;
  border-left: 3px solid transparent;
}
a.nav-item:hover { background: var(--blue-50); color: var(--blue); }
a.nav-item.active {
  background: var(--blue-50); color: var(--blue);
  border-left-color: var(--blue); font-weight: 600;
}
a.nav-item.active .nav-ic,
a.nav-item:hover .nav-ic { background: var(--blue-100); }
.nav-ic {
  width: 28px; height: 28px;
  border-radius: 7px;
  display: grid; place-items: center;
  font-size: .82rem;
  flex-shrink: 0;
  color: var(--text);
  background: var(--nav-ic-bg);
  transition: background .15s, color .15s;
}
.nav-ic .msi { opacity: .82; }
a.nav-item:hover .nav-ic,
a.nav-item.active .nav-ic { color: var(--blue); }
a.nav-item:hover .nav-ic .msi,
a.nav-item.active .nav-ic .msi { opacity: 1; }

/* Alerts nav items */
a.nav-item.nav-alert.active,
a.nav-item.nav-alert:hover { background: rgba(225,29,72,.08); color: #e11d48; }
a.nav-item.nav-alert.active { border-left-color: #e11d48; }
a.nav-item.nav-alert.active .nav-ic,
a.nav-item.nav-alert:hover .nav-ic { background: rgba(225,29,72,.12); color: #e11d48; }
a.nav-item.nav-alert.active .nav-ic .msi,
a.nav-item.nav-alert:hover .nav-ic .msi { opacity: 1; }

/* Sidebar footer — DB status card */
.sidebar-footer {
  padding: 10px 12px;
  border-top: 1px solid var(--border);
  flex-shrink: 0;
  display: flex; align-items: center; gap: 8px;
  font-size: .78rem;
}
.db-dot {
  width: 10px; height: 10px; border-radius: 50%;
  flex-shrink: 0;
  box-shadow: 0 0 0 3px rgba(0,0,0,.05);
}
.db-dot.ok   { background: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,.20); }
.db-dot.fail { background: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,.20); }
.db-label { color: var(--muted); line-height: 1.2; }
.db-name  { color: var(--text); font-weight: 600; font-size: .82rem; }

/* Overlay (mobile) */
#sidebarOverlay {
  display: none;
  position: fixed; inset: 0;
  background: rgba(0,0,0,.45);
  z-index: 1035;
  cursor: pointer;
}

/* ===========================
   TOPBAR
   =========================== */
#ckh-topbar {
  position: fixed;
  top: 0; left: var(--sw); right: 0;
  height: var(--th);
  background: var(--topbar-bg);
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center;
  padding: 0 20px; gap: 10px;
  z-index: 1030;
  transition: left .3s cubic-bezier(.4,0,.2,1);
}
.topbar-toggle {
  width: 36px; height: 36px;
  border-radius: 8px; border: none;
  background: transparent; color: var(--muted);
  display: grid; place-items: center;
  cursor: pointer; font-size: 1rem;
  transition: background .15s, color .15s;
  flex-shrink: 0;
}
.topbar-toggle:hover { background: var(--blue-50); color: var(--blue); }
.topbar-breadcrumb {
  display: flex; align-items: center; gap: 6px;
  font-size: .82rem; color: var(--muted);
}
.topbar-breadcrumb a { color: var(--muted); text-decoration: none; }
.topbar-breadcrumb a:hover { color: var(--blue); }
.topbar-breadcrumb .sep { color: #cbd5e1; }
.topbar-breadcrumb .current { color: var(--text); font-weight: 600; }
.topbar-right {
  margin-left: auto;
  display: flex; align-items: center; gap: 6px;
}
.topbar-datetime { text-align: right; padding-right: 4px; line-height: 1.3; }
.topbar-date { font-size: .8rem; font-weight: 600; color: var(--blue); }
.topbar-time { font-size: .73rem; color: var(--muted); }
.topbar-btn {
  width: 36px; height: 36px;
  border-radius: 8px; border: none; background: transparent;
  color: var(--muted);
  display: grid; place-items: center;
  cursor: pointer; font-size: 1rem;
  transition: background .15s, color .15s;
  position: relative;
}
.topbar-btn:hover { background: var(--blue-50); color: var(--blue); }

/* DB status pill in topbar */
.db-pill {
  display: flex; align-items: center; gap: 8px;
  padding: 6px 12px;
  border-radius: 999px;
  font-size: .78rem;
  border: 1px solid var(--border);
  background: var(--card-bg);
}
.db-pill.ok   { color: #166534; background: #dcfce7; border-color: #86efac; }
.db-pill.fail { color: #991b1b; background: #fee2e2; border-color: #fca5a5; }
html[data-theme="dark"] .db-pill.ok   { background: rgba(34,197,94,.15); color: #86efac; border-color: rgba(34,197,94,.35); }
html[data-theme="dark"] .db-pill.fail { background: rgba(239,68,68,.15); color: #fca5a5; border-color: rgba(239,68,68,.35); }

/* ===========================
   MAIN WRAPPER
   =========================== */
#ckh-main {
  margin-left: var(--sw);
  transition: margin-left .3s cubic-bezier(.4,0,.2,1);
}
#ckh-content {
  padding-top: var(--th);
  min-height: 100vh;
}
.content-inner { padding: 24px 24px 40px; }

/* ===========================
   SIDEBAR HIDDEN STATE (desktop)
   =========================== */
@media (min-width: 992px) {
  html.ckh-sidebar-hidden #ckh-sidebar {
    transform: translateX(calc(-1 * var(--sw)));
    box-shadow: none;
  }
  html.ckh-sidebar-hidden #ckh-main {
    margin-left: 0;
  }
  html.ckh-sidebar-hidden #ckh-topbar {
    left: 0;
  }
}

/* KPI cards */
.kpi-card {
  background: var(--card-bg);
  border: 1px solid var(--card-border);
  border-radius: 12px;
  padding: 16px 18px;
  display: flex; gap: 14px; align-items: center;
  box-shadow: var(--card-shadow);
  transition: box-shadow .2s, background .25s;
}
.kpi-card:hover { box-shadow: var(--card-shadow-hover); }
.kpi-icon {
  width: 48px; height: 48px; border-radius: 12px;
  display: grid; place-items: center;
  font-size: 1.2rem; color: #fff; flex-shrink: 0;
}
.kpi-icon.bg-slate  { background: linear-gradient(135deg,#64748b,#334155); }
.kpi-icon.bg-amber  { background: linear-gradient(135deg,#f59e0b,#d97706); }
.kpi-icon.bg-green  { background: linear-gradient(135deg,#10b981,#059669); }
.kpi-icon.bg-red    { background: linear-gradient(135deg,#ef4444,#dc2626); }
.kpi-icon.bg-blue   { background: linear-gradient(135deg,#3b82f6,#1d4ed8); }
.kpi-icon.bg-indigo { background: linear-gradient(135deg,#818cf8,#4f46e5); }
.kpi-icon.bg-teal   { background: linear-gradient(135deg,#22d3ee,#0891b2); }
.kpi-icon.bg-purple { background: linear-gradient(135deg,#a78bfa,#7c3aed); }
.kpi-label { color: #6c757d; font-size: .78rem; margin: 0; }
.kpi-value { font-size: 1.45rem; font-weight: 700; line-height: 1.1; margin: 0; }

/* Page header */
.page-header, .page-header-row {
  display: flex; align-items: center; justify-content: space-between;
  gap: .75rem; margin-bottom: 1.25rem; flex-wrap: wrap;
}
.page-header h1, .page-header-row h1 {
  font-size: 1.3rem; font-weight: 700; margin: 0; color: var(--text);
}

/* Cards */
.card {
  border: 1px solid var(--card-border);
  border-radius: 12px;
  background: var(--card-bg);
  box-shadow: var(--card-shadow);
  transition: background .25s, border-color .25s;
}
.card-header {
  background: transparent;
  border-bottom: 1px solid var(--card-border);
  padding: 14px 18px;
  font-weight: 600;
  color: var(--text);
  border-radius: 12px 12px 0 0 !important;
}

/* Tables */
.table thead th {
  white-space: nowrap;
  font-size: .8rem; color: var(--muted);
  background: var(--th-head-bg);
  border-bottom: 1px solid var(--border);
  font-weight: 600;
}
.table td { font-size: .86rem; vertical-align: middle; color: var(--text); }
.table { --bs-table-bg: transparent; color: var(--text); }

/* Form control theming */
.form-control, .form-select {
  background: var(--input-bg);
  border-color: var(--border);
  color: var(--text);
}
.form-control:focus, .form-select:focus {
  background: var(--input-bg);
  color: var(--text);
  border-color: var(--blue);
  box-shadow: 0 0 0 .2rem rgba(29,78,216,.15);
}

/* ===========================
   RESPONSIVE
   =========================== */
@media (max-width: 991.98px) {
  #ckh-sidebar { transform: translateX(calc(-1 * var(--sw))); }
  #ckh-sidebar.open {
    transform: translateX(0);
    box-shadow: 8px 0 30px rgba(0,0,0,.12);
  }
  #sidebarOverlay.show { display: block; }
  #ckh-main { margin-left: 0; }
  #ckh-topbar { left: 0; }
  .content-inner { padding: 16px 16px 32px; }
  .topbar-datetime { display: none; }
  .db-pill { padding: 5px 8px; font-size: .72rem; }
  .db-pill .db-pill-text { display: none; }
}
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { transition: none !important; animation: none !important; }
}
</style>
<?= $EXTRA_HEAD ?>
</head>
<body>

<div id="sidebarOverlay" onclick="ckhCloseSidebar()" aria-hidden="true"></div>

<!-- ===== SIDEBAR ===== -->
<aside id="ckh-sidebar" aria-label="เมนูหลัก">

  <div class="sidebar-brand">
    <a href="<?= $ROOT ?>index.php" class="brand-link">
      <img src="<?= $ROOT . ck_e($APP['logo_path']) ?>" alt="Logo" class="brand-logo"
           onerror="this.style.display='none'; this.nextElementSibling.style.display='grid'">
      <div class="brand-logo-ic" style="display:none"><span class="msi">insights</span></div>
      <div>
        <div class="brand-title"><?= ck_e($APP['app_name']) ?></div>
        <div class="brand-sub"><?= ck_e($APP['hospital_name_th']) ?></div>
      </div>
    </a>
  </div>

  <nav class="sidebar-nav">

    <div class="nav-section-label">Dashboard</div>

    <a href="<?= $ROOT ?>pages/dashboard/overview.php" class="nav-item<?= ck_active('home', $PAGE_KEY) ?>">
      <span class="nav-ic"><span class="msi">dashboard</span></span>
      <span>ภาพรวม</span>
    </a>
    <a href="<?= $ROOT ?>pages/dashboard/opd.php" class="nav-item<?= ck_active('opd', $PAGE_KEY) ?>">
      <span class="nav-ic"><span class="msi">stethoscope</span></span>
      <span>OPD</span>
    </a>
    <a href="<?= $ROOT ?>pages/dashboard/drug.php" class="nav-item<?= ck_active('drug', $PAGE_KEY) ?>">
      <span class="nav-ic"><span class="msi">medication</span></span>
      <span>ยา / เวชภัณฑ์</span>
    </a>
    <a href="<?= $ROOT ?>pages/dashboard/income.php" class="nav-item<?= ck_active('income', $PAGE_KEY) ?>">
      <span class="nav-ic"><span class="msi">payments</span></span>
      <span>รายได้ / การเงิน</span>
    </a>
    <a href="<?= $ROOT ?>pages/dashboard/ipd.php" class="nav-item<?= ck_active('ipd', $PAGE_KEY) ?>">
      <span class="nav-ic"><span class="msi">bed</span></span>
      <span>IPD</span>
    </a>

    <div class="nav-section-label">Alerts</div>

    <a href="<?= $ROOT ?>pages/alerts/authencode.php" class="nav-item nav-alert<?= ck_active('authencode', $PAGE_KEY) ?>">
      <span class="nav-ic"><span class="msi">emergency</span></span>
      <span>เช็ค AuthenCode</span>
    </a>

    <div class="nav-section-label">Reports</div>

    <a href="<?= $ROOT ?>pages/reports.php" class="nav-item<?= ck_active('reports', $PAGE_KEY) ?>">
      <span class="nav-ic"><span class="msi">library_books</span></span>
      <span>Report สำเร็จรูป</span>
    </a>

    <div class="nav-section-label">Developer Tools</div>

    <a href="<?= $ROOT ?>pages/terminal.php" class="nav-item<?= ck_active('terminal', $PAGE_KEY) ?>">
      <span class="nav-ic"><span class="msi">terminal</span></span>
      <span>SQL Terminal</span>
    </a>
    <a href="<?= $ROOT ?>pages/report_admin.php" class="nav-item<?= ck_active('report_admin', $PAGE_KEY) ?>">
      <span class="nav-ic"><span class="msi">edit_note</span></span>
      <span>จัดการ Report</span>
    </a>

    <div class="nav-section-label">ตั้งค่าระบบ</div>

    <a href="<?= $ROOT ?>pages/settings.php" class="nav-item<?= ck_active('settings', $PAGE_KEY) ?>">
      <span class="nav-ic"><span class="msi">tune</span></span>
      <span>Settings</span>
    </a>

  </nav>

  <!-- Sidebar footer: DB status -->
  <div class="sidebar-footer" title="<?= ck_e($dbStatus['message']) ?>">
    <span class="db-dot <?= $dbStatus['ok'] ? 'ok' : 'fail' ?>"></span>
    <div>
      <div class="db-label"><?= $dbStatus['ok'] ? 'ONLINE' : 'OFFLINE' ?></div>
      <div class="db-name"><?= ck_e(ck_db_config()['dbname']) ?>@<?= ck_e(ck_db_config()['host']) ?></div>
    </div>
  </div>

</aside>

<!-- ===== MAIN WRAPPER ===== -->
<div id="ckh-main">

  <!-- ===== TOPBAR ===== -->
  <header id="ckh-topbar" role="banner">

    <button class="topbar-toggle" onclick="ckhToggleSidebar()" aria-label="เปิด/ปิดเมนู">
      <span class="msi">menu</span>
    </button>

    <nav class="topbar-breadcrumb d-none d-md-flex" aria-label="breadcrumb">
      <a href="<?= $ROOT ?>index.php"><span class="msi me-1">home</span>หน้าหลัก</a>
      <?php if ($PAGE_KEY !== 'home' && $PAGE_TITLE): ?>
        <span class="sep"><span class="msi">chevron_right</span></span>
        <span class="current"><?= ck_e($PAGE_TITLE) ?></span>
      <?php endif; ?>
    </nav>

    <div class="topbar-right">

      <div class="topbar-datetime d-none d-sm-block">
        <div class="topbar-date" id="tbDate">—</div>
        <div class="topbar-time" id="tbTime">—</div>
      </div>

      <!-- Theme toggle -->
      <button class="topbar-btn" id="themeToggleBtn" aria-label="สลับธีม" title="สลับธีม สว่าง/มืด">
        <span class="msi" id="themeToggleIcon">dark_mode</span>
      </button>

      <!-- DB status pill -->
      <div class="db-pill <?= $dbStatus['ok'] ? 'ok' : 'fail' ?>"
           title="<?= ck_e($dbStatus['message']) ?>">
        <span class="msi"><?= $dbStatus['ok'] ? 'cloud_done' : 'cloud_off' ?></span>
        <span class="db-pill-text">
          <?= $dbStatus['ok'] ? 'DB Online' : 'DB Offline' ?>
        </span>
      </div>

    </div>
  </header>

  <!-- ===== PAGE CONTENT ===== -->
  <main id="ckh-content">
    <div class="content-inner">
