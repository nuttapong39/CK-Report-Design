<?php
define('CK_ROOT_PREFIX', '../../');
$PAGE_TITLE = 'OPD Dashboard';
$PAGE_KEY   = 'opd';

require_once __DIR__ . '/../../includes/functions.php';
$APP = ck_app_config();

$defFrom = date('Y-m-d', strtotime('-29 days'));
$defTo   = date('Y-m-d');
$refresh = $APP['auto_refresh'] ?? ['enabled' => false, 'interval' => 300];

ob_start(); require __DIR__ . '/../../partials/topcards_css.php';
$EXTRA_HEAD = ob_get_clean() . <<<HTML
<style>
  .kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
  @media (max-width: 991.98px) { .kpi-row { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 575.98px) { .kpi-row { grid-template-columns: 1fr; } }

  .kpi-card { transition: transform .25s cubic-bezier(.4,0,.2,1), box-shadow .25s; }
  .kpi-card:hover { transform: translateY(-2px); }
  .kpi-value { font-variant-numeric: tabular-nums; }

  .filter-bar { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 20px; }
  .filter-bar .filter-item { flex: 1 1 160px; min-width: 140px; }
  .filter-bar label { font-size: .78rem; color: var(--muted); display: block; margin-bottom: 3px; }

  .chart-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; margin-bottom: 20px; }
  .chart-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
  @media (max-width: 991.98px) {
    .chart-grid, .chart-grid-2 { grid-template-columns: 1fr; }
  }
  .chart-body { position: relative; height: 320px; padding: 8px 4px; transition: opacity .25s; }
  .chart-body.small { height: 280px; }
  .chart-body.loading { opacity: .35; }

  /* Doughnut center overlay */
  .doughnut-wrap { position: relative; }
  .doughnut-center {
    position: absolute; inset: 0;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    pointer-events: none;
    /* Doughnut labels sit at bottom, so we offset up to align with donut ring center */
    transform: translateY(-22px);
  }
  .doughnut-center .dc-label {
    font-size: .72rem; color: var(--muted); letter-spacing: .04em; text-transform: uppercase;
  }
  .doughnut-center .dc-value {
    font-size: 1.6rem; font-weight: 700; color: var(--text);
    font-variant-numeric: tabular-nums; line-height: 1.1;
  }
  .doughnut-center .dc-sub {
    font-size: .72rem; color: var(--muted); margin-top: 2px;
  }

  .table-wrap { overflow-x: auto; }
  .opd-table { width: 100%; }
  .opd-table th { cursor: pointer; user-select: none; }
  .opd-table th .msi { font-size: .9em; opacity: .5; transition: opacity .15s; }
  .opd-table th.sorted .msi { opacity: 1; color: var(--blue); }
  .opd-table tbody tr { transition: background .15s ease; }
  .opd-table tbody td { transition: background .15s ease; }
  .empty-row { text-align: center; color: var(--muted); padding: 32px !important; }

  /* Fade-in for table rows on reload */
  .opd-table tbody tr.rowin { animation: rowin .35s ease-out both; }
  @keyframes rowin { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: none; } }

  /* Cleaner badge in table */
  .opd-table .badge {
    font-weight: 600; letter-spacing: .02em;
    background: linear-gradient(135deg, #059669, #047857) !important;
  }

  .auto-refresh-badge {
    display: inline-flex; align-items: center; gap: 4px;
    font-size: .72rem; color: var(--muted);
  }
  .auto-refresh-badge .dot {
    width: 8px; height: 8px; border-radius: 50%;
    background: #94a3b8;
  }
  .auto-refresh-badge.on .dot {
    background: #22c55e;
    animation: pulse 2s ease-in-out infinite;
  }
  @keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: .3; } }

  /* Filter reset button — subtle */
  .filter-bar .btn { transition: all .15s cubic-bezier(.4,0,.2,1); }
  .filter-bar .btn:hover { transform: translateY(-1px); }

  /* ===== Hero Card (OPD) ===== */
  .opd-hero {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 16px;
    box-shadow: var(--card-shadow);
    padding: 20px 24px 0;
    margin-bottom: 20px;
    position: relative;
    overflow: hidden;
  }
  .opd-hero::before {
    content: '';
    position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, #047857, #059669, #10b981, #34d399);
  }
  .opd-hero-inner {
    display: flex; align-items: center; gap: 24px; flex-wrap: wrap;
  }
  .opd-hero-icon {
    width: 68px; height: 68px; border-radius: 18px; flex-shrink: 0;
    background: linear-gradient(135deg, #059669, #10b981);
    display: grid; place-items: center; color: #fff;
    box-shadow: 0 8px 20px -4px rgba(5,150,105,.45);
  }
  .opd-hero-icon .msi { font-size: 2.1rem; }
  .opd-hero-main { flex: 0 0 auto; }
  .opd-hero-label {
    font-size: .75rem; font-weight: 600; color: var(--muted);
    text-transform: uppercase; letter-spacing: .07em; margin-bottom: 4px;
  }
  .opd-hero-number {
    font-size: 3.4rem; font-weight: 800; line-height: 1;
    color: #059669;
    font-variant-numeric: tabular-nums;
  }
  .opd-hero-unit {
    font-size: .88rem; font-weight: 500; color: var(--muted); margin-left: 6px;
  }
  .opd-hero-sub { font-size: .78rem; color: var(--muted); margin-top: 4px; }

  @keyframes opd-flash-up {
    0%   { color: #059669; transform: scale(1); }
    25%  { color: #0891b2; transform: scale(1.06); }
    100% { color: #059669; transform: scale(1); }
  }
  @keyframes opd-flash-down {
    0%   { color: #059669; transform: scale(1); }
    25%  { color: #dc2626; transform: scale(.95); }
    100% { color: #059669; transform: scale(1); }
  }
  .opd-hero-number.anim-up   { animation: opd-flash-up   .9s ease-out; }
  .opd-hero-number.anim-down { animation: opd-flash-down  .9s ease-out; }

  .opd-hero-vline {
    width: 1px; height: 72px;
    background: var(--card-border);
    flex-shrink: 0; align-self: center;
  }
  .opd-hero-stats { display: flex; gap: 32px; flex-wrap: wrap; }
  .opd-hero-stat-value {
    font-size: 2rem; font-weight: 700;
    font-variant-numeric: tabular-nums; color: var(--text);
  }
  .opd-hero-stat-value.this-hr { color: #059669; }
  .opd-hero-stat-value.yest    { color: var(--muted); }
  .opd-hero-stat-value.avg     { color: #10b981; }
  .opd-hero-stat-label {
    font-size: .72rem; color: var(--muted); margin-top: 3px;
  }
  .opd-hero-live {
    margin-left: auto; text-align: right; flex-shrink: 0;
    display: flex; flex-direction: column; align-items: flex-end; gap: 6px;
    align-self: center;
  }
  .opd-live-badge {
    display: inline-flex; align-items: center; gap: 5px;
    background: rgba(5,150,105,.1); border: 1px solid rgba(5,150,105,.28);
    color: #059669; border-radius: 99px;
    padding: 4px 12px; font-size: .73rem; font-weight: 700; letter-spacing: .04em;
  }
  .opd-live-dot {
    width: 7px; height: 7px; border-radius: 50%; background: #059669;
    animation: pulse-dot-opd 2s ease-in-out infinite;
  }
  @keyframes pulse-dot-opd {
    0%,100% { opacity: 1; transform: scale(1); }
    50%      { opacity: .35; transform: scale(.65); }
  }
  .opd-hero-time { font-size: .72rem; color: var(--muted); }
  .opd-hero-bar {
    height: 5px; margin: 18px -24px 0;
    background: rgba(5,150,105,.1); overflow: hidden;
  }
  .opd-hero-bar .bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #059669, #34d399);
    border-radius: 0 3px 3px 0;
    transition: width .65s cubic-bezier(.4,0,.2,1);
    min-width: 0;
  }
  @media (max-width: 767px) {
    .opd-hero-inner { gap: 16px; }
    .opd-hero-number { font-size: 2.6rem; }
    .opd-hero-vline { display: none; }
    .opd-hero-live { margin-left: 0; align-items: flex-start; }
  }

  /* ===== Pttype card — clickable / selected state ===== */
  .dep-card[data-code] { cursor: pointer; }
  .dep-card.selected {
    box-shadow: 0 0 0 2.5px var(--dep-c, #059669), 0 8px 25px -5px rgba(0,0,0,.18);
    transform: translateY(-4px);
  }
  .dep-card.selected::before { height: 4px; }
  .dep-card.selected .dep-rank {
    background: var(--dep-c, #059669);
    color: #fff;
    border-radius: 4px;
    padding: 0 5px;
    line-height: 1.6;
    opacity: 1;
  }

  /* ===== Admit warning badge (blinking) ===== */
  .badge-admit {
    display: inline-flex; align-items: center; gap: 3px;
    background: linear-gradient(135deg, #dc2626, #b91c1c);
    color: #fff;
    padding: 2px 8px 2px 6px;
    border-radius: 10px;
    font-weight: 700; font-size: .68rem;
    letter-spacing: .04em; text-transform: uppercase;
    margin-left: 6px; vertical-align: middle;
    animation: blink-admit 1.4s ease-in-out infinite;
    box-shadow: 0 0 0 0 rgba(220,38,38,.6);
  }
  .badge-admit .msi { font-size: .8rem; }
  @keyframes blink-admit {
    0%, 100% {
      transform: scale(1);
      box-shadow: 0 0 0 0 rgba(220,38,38,.55);
      filter: brightness(1);
    }
    50% {
      transform: scale(1.06);
      box-shadow: 0 0 0 6px rgba(220,38,38,0);
      filter: brightness(1.15);
    }
  }
  /* Highlight the row when latest = admit */
  .opd-table tr.row-admit td { background: rgba(220,38,38,.05) !important; }
  .opd-table tr.row-admit td:first-child {
    box-shadow: inset 3px 0 0 #dc2626;
  }
</style>
<script src="../../assets/js/dashboard_topcards.js?v=<?= filemtime(__DIR__.'/../../assets/js/dashboard_topcards.js') ?>"></script>
HTML;

require_once __DIR__ . '/../../partials/header.php';
?>

<!-- ===== Hero Card: OPD Today ===== -->
<div class="opd-hero" id="heroCard">
  <div class="opd-hero-inner">

    <div class="opd-hero-icon"><span class="msi">stethoscope</span></div>

    <div class="opd-hero-main">
      <div class="opd-hero-label">ผู้ป่วย OPD วันนี้</div>
      <div>
        <span class="opd-hero-number" id="heroToday">—</span>
        <span class="opd-hero-unit">ราย</span>
      </div>
      <div class="opd-hero-sub">ปรับอัตโนมัติทุก 60 วินาที</div>
    </div>

    <div class="opd-hero-vline"></div>

    <div class="opd-hero-stats">
      <div>
        <div class="opd-hero-stat-value this-hr" id="heroThisHour">—</div>
        <div class="opd-hero-stat-label">
          <span class="msi" style="font-size:.9em;color:#059669;vertical-align:middle">schedule</span>
          ชั่วโมงนี้
        </div>
      </div>
      <div>
        <div class="opd-hero-stat-value yest" id="heroYest">—</div>
        <div class="opd-hero-stat-label">
          <span class="msi" style="font-size:.9em;color:var(--muted);vertical-align:middle">history</span>
          เมื่อวาน (เวลาเดียวกัน)
        </div>
      </div>
      <div>
        <div class="opd-hero-stat-value avg" id="heroAvg">—</div>
        <div class="opd-hero-stat-label">
          <span class="msi" style="font-size:.9em;color:#10b981;vertical-align:middle">trending_up</span>
          เฉลี่ย 30 วัน/วัน
        </div>
      </div>
    </div>

    <div class="opd-hero-live">
      <div class="opd-live-badge"><span class="opd-live-dot"></span>LIVE</div>
      <div class="opd-hero-time" id="heroTime">กำลังโหลด...</div>
    </div>

  </div>
  <!-- Progress bar: today vs 30d avg -->
  <div class="opd-hero-bar"><div class="bar-fill" id="heroBar" style="width:0%"></div></div>
</div>

<div class="page-header">
  <h1><span class="msi me-2" style="color:#059669">stethoscope</span>OPD Dashboard</h1>
  <div class="d-flex gap-2 align-items-center">
    <span class="auto-refresh-badge <?= !empty($refresh['enabled']) ? 'on' : '' ?>" id="arBadge">
      <span class="dot"></span>
      <span id="arText"><?= !empty($refresh['enabled'])
        ? 'Auto-Refresh ทุก ' . round(($refresh['interval'] ?? 300) / 60) . ' นาที'
        : 'Manual Refresh' ?></span>
    </span>
    <div class="dropdown">
      <button class="btn btn-outline-success btn-sm dropdown-toggle" data-bs-toggle="dropdown">
        <span class="msi">download</span> Export
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="#" onclick="ckOpdExport('xlsx'); return false;">
          <span class="msi me-2" style="color:#059669">table_view</span>Excel (.xlsx)</a></li>
        <li><a class="dropdown-item" href="#" onclick="ckOpdExport('pdf'); return false;">
          <span class="msi me-2" style="color:#dc2626">picture_as_pdf</span>PDF</a></li>
      </ul>
    </div>
    <button class="btn btn-outline-secondary btn-sm" onclick="ckOpdReloadAll()">
      <span class="msi">refresh</span> Refresh
    </button>
  </div>
</div>

<!-- ===== Filters ===== -->
<div class="card mb-4">
  <div class="card-body">
    <form id="opdFilter" class="filter-bar" onsubmit="ckOpdApply(); return false;">
      <div class="filter-item">
        <label>ตั้งแต่วันที่</label>
        <input type="date" class="form-control form-control-sm" name="from" value="<?= $defFrom ?>">
      </div>
      <div class="filter-item">
        <label>ถึงวันที่</label>
        <input type="date" class="form-control form-control-sm" name="to" value="<?= $defTo ?>">
      </div>
      <div class="filter-item">
        <label>แผนก</label>
        <select class="form-select form-select-sm" name="clinic" id="fClinic">
          <option value="">— ทุกแผนก —</option>
        </select>
      </div>
      <div class="filter-item">
        <label>สิทธิ์</label>
        <select class="form-select form-select-sm" name="pttype" id="fPttype">
          <option value="">— ทุกสิทธิ์ —</option>
        </select>
      </div>
      <div class="filter-item">
        <label>PDX (ICD10)</label>
        <input type="text" class="form-control form-control-sm" name="pdx" placeholder="เช่น J06">
      </div>
      <div class="filter-item">
        <label>HN</label>
        <input type="text" class="form-control form-control-sm" name="hn" placeholder="เช่น 00012345">
      </div>
      <div class="filter-item" style="flex: 0 0 auto;">
        <label>&nbsp;</label>
        <div class="d-flex gap-1">
          <button class="btn btn-primary btn-sm" type="submit">
            <span class="msi">filter_alt</span> ใช้ตัวกรอง
          </button>
          <button class="btn btn-outline-secondary btn-sm" type="button" onclick="ckOpdReset()">
            <span class="msi">clear</span>
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- ===== KPI Cards ===== -->
<div class="kpi-row" id="kpiRow">
  <div class="kpi-card">
    <div class="kpi-icon" style="background:linear-gradient(135deg,#059669,#047857);box-shadow:0 4px 12px -2px rgba(5,150,105,.35)"><span class="msi">today</span></div>
    <div class="flex-fill">
      <div class="kpi-label">ผู้ป่วยวันนี้</div>
      <div class="kpi-value" id="kpiToday">—</div>
    </div>
  </div>
  <div class="kpi-card">
    <div class="kpi-icon" style="background:linear-gradient(135deg,#10b981,#059669);box-shadow:0 4px 12px -2px rgba(16,185,129,.35)"><span class="msi">calendar_month</span></div>
    <div class="flex-fill">
      <div class="kpi-label">ผู้ป่วยเดือนนี้</div>
      <div class="kpi-value" id="kpiMonth">—</div>
    </div>
  </div>
  <div class="kpi-card">
    <div class="kpi-icon" style="background:linear-gradient(135deg,#34d399,#10b981);box-shadow:0 4px 12px -2px rgba(52,211,153,.35)"><span class="msi">trending_up</span></div>
    <div class="flex-fill">
      <div class="kpi-label">เฉลี่ย / วัน <small class="text-muted" id="kpiAvgSub"></small></div>
      <div class="kpi-value" id="kpiAvg">—</div>
    </div>
  </div>
  <div class="kpi-card">
    <div class="kpi-icon" style="background:linear-gradient(135deg,#065f46,#047857);box-shadow:0 4px 12px -2px rgba(6,95,70,.35)"><span class="msi">verified_user</span></div>
    <div class="flex-fill">
      <div class="kpi-label">สิทธิ์มากสุด</div>
      <div class="kpi-value" id="kpiTop" style="font-size:1.05rem">—</div>
    </div>
  </div>
</div>

<!-- ===== Charts Row 1 ===== -->
<div class="chart-grid">
  <div class="card">
    <div class="card-header d-flex align-items-center">
      <span class="msi me-2" style="color:#059669">show_chart</span>
      <span>แนวโน้มผู้ป่วย OPD</span>
      <div class="ms-auto btn-group btn-group-sm" role="group">
        <input type="radio" class="btn-check" name="trendGran" id="tgDay" value="day" checked>
        <label class="btn btn-outline-secondary" for="tgDay">รายวัน</label>
        <input type="radio" class="btn-check" name="trendGran" id="tgMonth" value="month">
        <label class="btn btn-outline-secondary" for="tgMonth">รายเดือน</label>
      </div>
    </div>
    <div class="chart-body"><canvas id="chartTrend"></canvas></div>
  </div>

  <div class="card">
    <div class="card-header">
      <span class="msi me-2" style="color:#059669">pie_chart</span>สัดส่วนตามสิทธิ์
    </div>
    <div class="chart-body doughnut-wrap">
      <canvas id="chartPttype"></canvas>
      <div class="doughnut-center" id="ptCenter" style="display:none">
        <div class="dc-label">รวมทั้งหมด</div>
        <div class="dc-value" id="ptCenterVal">—</div>
        <div class="dc-sub" id="ptCenterSub">visits</div>
      </div>
    </div>
  </div>
</div>

<!-- ===== Chart Row 2 ===== -->
<div class="card mb-4">
  <div class="card-header">
    <span class="msi me-2" style="color:#059669">bar_chart</span>Top 15 แผนก
  </div>
  <div class="chart-body small"><canvas id="chartClinic"></canvas></div>
</div>

<!-- ===== Top 4 สิทธิ์ที่รับบริการมากสุด ===== -->
<div class="d-flex align-items-center gap-2 mb-2" style="padding:0 2px">
  <span class="msi" style="color:#059669;font-size:1.1rem">verified_user</span>
  <span class="fw-semibold" style="font-size:.9rem">Top 4 สิทธิ์ที่รับบริการมากสุด</span>
  <span class="text-muted small ms-1">(ช่วงกรอง · คลิก card เพื่อกรองตาราง)</span>
  <button class="btn btn-sm ms-auto" id="clearPttypeFilter"
    style="display:none;background:rgba(5,150,105,.1);color:#047857;border:1px solid rgba(5,150,105,.3);padding:2px 10px;font-size:.75rem"
    onclick="ckClearPttypeFilter()">
    <span class="msi" style="font-size:.85rem;vertical-align:middle">filter_alt_off</span> ล้างสิทธิ์
  </button>
</div>
<div class="dep-status-row" id="topPttypeRow">
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
</div>

<!-- ===== Data Table ===== -->
<div class="card mb-4">
  <div class="card-header d-flex align-items-center">
    <span class="msi me-2" style="color:#059669">table_rows</span>
    <span>ข้อมูลการเข้ารับบริการ</span>
    <span class="ms-auto small text-muted" id="tblSummary"></span>
  </div>
  <div class="card-body p-0">
    <div class="table-wrap">
      <table class="table opd-table mb-0">
        <thead>
          <tr>
            <th onclick="ckOpdSort('hn')"          data-col="hn">HN <span class="msi">sort</span></th>
            <th onclick="ckOpdSort('ptname')"      data-col="ptname">ชื่อ-สกุล <span class="msi">sort</span></th>
            <th onclick="ckOpdSort('first_visit')" data-col="first_visit">ครั้งแรก <span class="msi">sort</span></th>
            <th onclick="ckOpdSort('last_visit')"  data-col="last_visit">ครั้งล่าสุด <span class="msi">sort</span></th>
            <th onclick="ckOpdSort('visits')" class="text-end" data-col="visits">จำนวน <span class="msi">sort</span></th>
            <th onclick="ckOpdSort('clinics')" class="text-end" data-col="clinics">แผนก <span class="msi">sort</span></th>
            <th>แผนกล่าสุด</th>
            <th>สิทธิ์ล่าสุด</th>
          </tr>
        </thead>
        <tbody id="tblBody">
          <tr><td colspan="8" class="empty-row"><span class="msi msi-spin">progress_activity</span> กำลังโหลด...</td></tr>
        </tbody>
      </table>
    </div>
    <div class="d-flex align-items-center gap-2 p-3" style="border-top:1px solid var(--card-border)">
      <button class="btn btn-sm btn-outline-secondary" id="pgPrev" onclick="ckOpdPage(-1)">← Prev</button>
      <span id="pgLabel" class="small">Page 1</span>
      <button class="btn btn-sm btn-outline-secondary" id="pgNext" onclick="ckOpdPage(1)">Next →</button>
      <select class="form-select form-select-sm ms-auto" style="width:auto" id="pgSize" onchange="ckOpdChangeSize()">
        <option value="10">10 / หน้า</option>
        <option value="25" selected>25 / หน้า</option>
        <option value="50">50 / หน้า</option>
        <option value="100">100 / หน้า</option>
      </select>
    </div>
  </div>
</div>

<script>
const OPD_API = '../../api/';
const AR_ENABLED = <?= !empty($refresh['enabled']) ? 'true' : 'false' ?>;
const AR_INTERVAL = <?= (int)($refresh['interval'] ?? 300) * 1000 ?>;

let CURRENT_PAGE = 1;
let CURRENT_SORT = 'last_visit';
let CURRENT_DIR  = 'desc';
let CURRENT_GRAN = 'day';
let CHART_TREND, CHART_CLINIC, CHART_PTTYPE;
let AR_TIMER = null;
let HERO_PREV = null;

/* ---- Filter values ---- */
function ckFilterQuery(extra = {}) {
  const fd = new FormData(document.getElementById('opdFilter'));
  const q = new URLSearchParams();
  for (const [k, v] of fd.entries()) if (v) q.append(k, v);
  for (const [k, v] of Object.entries(extra)) q.append(k, v);
  return q.toString();
}

/* ---- Load filter dropdowns ---- */
async function ckLoadFilterOptions() {
  const r = await fetch(OPD_API + 'dashboard_opd_filters.php');
  const j = await r.json();
  if (!j.ok) return;

  const c = document.getElementById('fClinic');
  j.clinics.forEach(x => {
    const o = document.createElement('option');
    o.value = x.code; o.textContent = x.name;
    c.appendChild(o);
  });
  const p = document.getElementById('fPttype');
  j.pttypes.forEach(x => {
    const o = document.createElement('option');
    o.value = x.code; o.textContent = x.name;
    p.appendChild(o);
  });
}

/* ---- KPI ---- */
async function ckLoadKpi() {
  try {
    const r = await fetch(OPD_API + 'dashboard_opd_kpi.php?' + ckFilterQuery());
    const j = await r.json();
    if (!j.ok) throw new Error(j.message || 'KPI load failed');
    document.getElementById('kpiToday').textContent = j.data.today.toLocaleString();
    document.getElementById('kpiMonth').textContent = j.data.month.toLocaleString();
    document.getElementById('kpiAvg').textContent   = j.data.avg_per_day.toLocaleString();
    document.getElementById('kpiAvgSub').textContent = '(' + j.data.range_days + ' วัน)';
    const top = j.data.top_pttype || '-';
    document.getElementById('kpiTop').textContent = top.length > 24 ? top.substring(0,22) + '…' : top;
    document.getElementById('kpiTop').title = top + ' (' + j.data.top_pttype_n + ')';
  } catch (e) {
    console.error(e);
  }
}

/* ==== Chart theme setup (once) ==== */
(function ckChartSetupOnce() {
  if (window.__ckChartInit) return;
  window.__ckChartInit = true;
  Chart.defaults.font.family = "'Kanit','Inter',sans-serif";
  Chart.defaults.font.size   = 12;
  Chart.defaults.color       = getComputedStyle(document.documentElement).getPropertyValue('--muted').trim() || '#64748b';
  Chart.defaults.animation.duration = 750;
  Chart.defaults.animation.easing   = 'easeOutQuart';
  Chart.defaults.plugins.tooltip = {
    ...Chart.defaults.plugins.tooltip,
    backgroundColor: 'rgba(15,23,42,.95)',
    padding: 12, cornerRadius: 10,
    titleFont: { size: 13, weight: '600', family: "'Kanit',sans-serif" },
    bodyFont:  { size: 12, family: "'Kanit',sans-serif" },
    titleMarginBottom: 6,
    boxPadding: 6,
    usePointStyle: true,
    displayColors: true,
    borderColor: 'rgba(255,255,255,.08)',
    borderWidth: 1,
  };
})();

function ckGradient(ctx, hex) {
  const g = ctx.createLinearGradient(0, 0, 0, ctx.canvas.height || 320);
  g.addColorStop(0, hex + '55');
  g.addColorStop(1, hex + '00');
  return g;
}

/* Softer, desaturated palette (modern flat-ish tones) */
const PT_PALETTE = [
  '#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
  '#06b6d4', '#ec4899', '#f97316', '#6366f1', '#84cc16',
  '#14b8a6', '#a855f7', '#eab308', '#0ea5e9', '#f43f5e',
];

/* ---- Charts ---- */
async function ckLoadTrend() {
  const r = await fetch(OPD_API + 'dashboard_opd_chart_trend.php?g=' + CURRENT_GRAN + '&' + ckFilterQuery());
  const j = await r.json();
  if (!j.ok) return;
  const canvas = document.getElementById('chartTrend');
  const ctx    = canvas.getContext('2d');
  if (CHART_TREND) CHART_TREND.destroy();
  CHART_TREND = new Chart(canvas, {
    type: 'line',
    data: {
      labels: j.chart.labels,
      datasets: [{
        label: 'จำนวน visit',
        data:  j.chart.data,
        borderColor: '#059669',
        backgroundColor: ckGradient(ctx, '#059669'),
        borderWidth: 2.5,
        fill: true, tension: .4,
        pointRadius: 0, pointHoverRadius: 6,
        pointBackgroundColor: '#059669',
        pointBorderColor: '#fff', pointBorderWidth: 2,
        pointHoverBorderWidth: 3,
      }]
    },
    options: chartLineOpts()
  });
}

async function ckLoadClinic() {
  const r = await fetch(OPD_API + 'dashboard_opd_chart_clinic.php?' + ckFilterQuery());
  const j = await r.json();
  if (!j.ok) return;
  const canvas = document.getElementById('chartClinic');
  const ctx    = canvas.getContext('2d');
  if (CHART_CLINIC) CHART_CLINIC.destroy();

  // Horizontal gradient: darker at start, faded at end
  const w = canvas.width || 800;
  const grad = ctx.createLinearGradient(0, 0, w, 0);
  grad.addColorStop(0, '#059669');
  grad.addColorStop(1, '#34d399');

  CHART_CLINIC = new Chart(canvas, {
    type: 'bar',
    data: {
      labels: j.chart.labels,
      datasets: [{
        label: 'จำนวน visit',
        data: j.chart.data,
        backgroundColor: grad,
        hoverBackgroundColor: '#047857',
        borderRadius: { topLeft: 0, bottomLeft: 0, topRight: 8, bottomRight: 8 },
        borderSkipped: false,
        barPercentage: .78,
        categoryPercentage: .82,
      }]
    },
    options: chartBarHorizOpts()
  });
}

async function ckLoadPttype() {
  const r = await fetch(OPD_API + 'dashboard_opd_chart_pttype.php?' + ckFilterQuery());
  const j = await r.json();
  if (!j.ok) return;
  const canvas = document.getElementById('chartPttype');
  if (CHART_PTTYPE) CHART_PTTYPE.destroy();

  const total = (j.chart.data || []).reduce((s, v) => s + Number(v || 0), 0);
  document.getElementById('ptCenterVal').textContent = total.toLocaleString('th-TH');
  document.getElementById('ptCenter').style.display = total > 0 ? 'flex' : 'none';

  CHART_PTTYPE = new Chart(canvas, {
    type: 'doughnut',
    data: {
      labels: j.chart.labels,
      datasets: [{
        data: j.chart.data,
        backgroundColor: PT_PALETTE,
        borderColor: getComputedStyle(document.body).getPropertyValue('--card-bg').trim() || '#fff',
        borderWidth: 3,
        borderRadius: 6,
        spacing: 3,
        hoverOffset: 14,
        hoverBorderWidth: 3,
      }]
    },
    options: chartDoughnutOpts(total)
  });
}

/* ==== Chart options ==== */
function chartLineOpts() {
  return {
    responsive: true, maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
      legend: { display: false },
      tooltip: {
        callbacks: {
          label: (c) => ' ' + c.dataset.label + ': ' + c.parsed.y.toLocaleString('th-TH')
        }
      }
    },
    scales: {
      x: {
        grid: { display: false, drawBorder: false },
        ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10 }
      },
      y: {
        beginAtZero: true,
        grid: { color: 'rgba(148,163,184,.15)', drawBorder: false },
        ticks: { precision: 0, callback: v => v.toLocaleString('th-TH') }
      }
    }
  };
}

function chartBarHorizOpts() {
  return {
    responsive: true, maintainAspectRatio: false,
    indexAxis: 'y',
    plugins: {
      legend: { display: false },
      tooltip: {
        callbacks: {
          label: (c) => ' ' + c.parsed.x.toLocaleString('th-TH') + ' visits'
        }
      }
    },
    scales: {
      x: {
        beginAtZero: true,
        grid: { color: 'rgba(148,163,184,.12)', drawBorder: false },
        ticks: { callback: v => v.toLocaleString('th-TH') }
      },
      y: {
        grid: { display: false, drawBorder: false },
        ticks: { font: { size: 11 } }
      }
    }
  };
}

function chartDoughnutOpts(total) {
  return {
    responsive: true, maintainAspectRatio: false,
    cutout: '68%',
    animation: { duration: 900, easing: 'easeOutQuart', animateRotate: true, animateScale: true },
    plugins: {
      legend: {
        position: 'bottom',
        labels: {
          boxWidth: 10, boxHeight: 10, padding: 12,
          usePointStyle: true, pointStyle: 'circle',
          font: { size: 11 }
        }
      },
      tooltip: {
        callbacks: {
          label: (c) => {
            const v = c.parsed;
            const pct = total > 0 ? (v / total * 100).toFixed(1) : 0;
            return ' ' + c.label + ': ' + v.toLocaleString('th-TH') + ' (' + pct + '%)';
          }
        }
      }
    }
  };
}

/* ==== Department icon/color mapper ==== */
const DEPT_ICON_MAP = [
  { re: /ตึกผู้ป่วยใน|IPD|admit|หอผู้ป่วย|ward/i, ic: 'bed',              c: '#7c3aed', c2: '#5b21b6', admit: true },
  { re: /อุบัติเหตุ|ฉุกเฉิน|\bER\b|Emergency/i,     ic: 'emergency',        c: '#dc2626', c2: '#991b1b' },
  { re: /ผ่าตัด|\bOR\b|surgery|Operat/i,          ic: 'medical_services', c: '#4f46e5', c2: '#3730a3' },
  { re: /ห้องคลอด|สูติ|LR/i,                       ic: 'pregnant_woman',   c: '#ec4899', c2: '#be185d' },
  { re: /เด็ก|กุมาร|Child|Ped/i,                   ic: 'child_care',       c: '#f59e0b', c2: '#b45309' },
  { re: /ทันตกรรม|dental|ฟัน/i,                   ic: 'dentistry',        c: '#06b6d4', c2: '#0e7490' },
  { re: /จิตเวช|Psych/i,                          ic: 'psychology',       c: '#8b5cf6', c2: '#6d28d9' },
  { re: /กายภาพ|Physical|PT/i,                    ic: 'accessibility_new',c: '#0891b2', c2: '#155e75' },
  { re: /Lab|LAB|ปฏิบัติการ|เจาะเลือด/i,          ic: 'biotech',          c: '#0d9488', c2: '#115e59' },
  { re: /รังสี|เอกซเรย์|เอ็กซ์เรย์|X-?ray/i,       ic: 'radiology',        c: '#ea580c', c2: '#9a3412' },
  { re: /เภสัช|Pharmacy|ห้องยา/i,                  ic: 'medication',       c: '#f97316', c2: '#c2410c' },
  { re: /การเงิน|เก็บเงิน|cashier|เงิน/i,          ic: 'payments',         c: '#059669', c2: '#047857' },
  { re: /เวชกรรม|อายุรกรรม|Med/i,                 ic: 'monitor_heart',    c: '#e11d48', c2: '#9f1239' },
  { re: /คัดกรอง|screen|ตรวจสุขภาพ|ประเมิน/i,     ic: 'health_and_safety',c: '#10b981', c2: '#047857' },
  { re: /ไต|ฟอกไต|Dialy/i,                        ic: 'water_drop',       c: '#0ea5e9', c2: '#075985' },
  { re: /OPD|ผู้ป่วยนอก/i,                        ic: 'stethoscope',      c: '#22c55e', c2: '#15803d' },
];
function ckDeptStyle(name) {
  const n = String(name || '');
  for (const m of DEPT_ICON_MAP) if (m.re.test(n)) return m;
  return { ic: 'domain', c: '#64748b', c2: '#334155' };
}
function ckIsAdmit(name) {
  const n = String(name || '');
  return /^\s*012\s*ตึกผู้ป่วยใน/.test(n) || /ตึกผู้ป่วยใน|IPD|หอผู้ป่วย/i.test(n);
}

/* ==== Hero Card ==== */
async function loadHero() {
  try {
    const r = await (await fetch(OPD_API + 'dashboard_opd_hero.php')).json();
    if (!r.ok) return;
    const d = r.data;
    const numEl = document.getElementById('heroToday');

    if (HERO_PREV !== null && d.today !== HERO_PREV) {
      const cls = d.today > HERO_PREV ? 'anim-up' : 'anim-down';
      numEl.classList.remove('anim-up', 'anim-down');
      void numEl.offsetWidth;
      numEl.classList.add(cls);
      numEl.addEventListener('animationend', () => numEl.classList.remove(cls), { once: true });
    }
    HERO_PREV = d.today;

    numEl.textContent = d.today.toLocaleString('th-TH');
    document.getElementById('heroThisHour').textContent = d.this_hour.toLocaleString('th-TH');
    document.getElementById('heroYest').textContent     = d.yesterday_same.toLocaleString('th-TH');
    document.getElementById('heroAvg').textContent      = d.avg_30d.toLocaleString('th-TH');

    const pct = d.avg_30d > 0 ? Math.min(100, d.today / d.avg_30d * 100).toFixed(1) : 0;
    document.getElementById('heroBar').style.width = pct + '%';

    const now = new Date();
    document.getElementById('heroTime').textContent =
      'อัพเดต ' + now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' น.';
  } catch (_) { /* retry on next tick */ }
}

/* ==== Top 4 สิทธิ์ ==== */
async function ckLoadTopPttype() {
  const box = document.getElementById('topPttypeRow');
  try {
    // Always exclude pttype from this query — cards must show all 4 options regardless of active filter
    const fd = new FormData(document.getElementById('opdFilter'));
    const q = new URLSearchParams();
    for (const [k, v] of fd.entries()) if (v && k !== 'pttype') q.append(k, v);

    const r = await fetch(OPD_API + 'dashboard_opd_top_pttype.php?' + q.toString());
    const j = await r.json();
    if (!j.ok) throw new Error(j.message || 'load fail');
    ckTopCards.render(box, j.data.rows, {
      kind: 'pttype',
      metric: 'visits',
      metricLabel: 'visits',
      subFn: (x) => `${ckTopCards.fmtNumber(x.patients)} คน · <span class="dep-pct">${x.pct}%</span>`,
    });

    // Bind click handlers by index — robust against browser-cached topcards.js
    const cards = box.querySelectorAll('.dep-card');
    const curCode = document.getElementById('fPttype')?.value || '';
    const clearBtn = document.getElementById('clearPttypeFilter');
    cards.forEach((card, i) => {
      const row = j.data.rows[i];
      if (!row?.code) return;                 // skip empty placeholder cards
      card.dataset.code = String(row.code);   // ensure data-code is always set
      card.style.cursor = 'pointer';
      if (curCode && String(row.code) === curCode) card.classList.add('selected');
      card.addEventListener('click', () => {
        const wasSelected = card.classList.contains('selected');
        box.querySelectorAll('.dep-card').forEach(c => c.classList.remove('selected'));
        if (!wasSelected) {
          card.classList.add('selected');
          document.getElementById('fPttype').value = String(row.code);
          if (clearBtn) clearBtn.style.display = '';
        } else {
          document.getElementById('fPttype').value = '';
          if (clearBtn) clearBtn.style.display = 'none';
        }
        CURRENT_PAGE = 1;
        ckLoadTable();
      });
    });
  } catch (err) {
    box.innerHTML = '<div class="text-danger small text-center py-3" style="grid-column:1/-1">⚠ ' + e(err.message) + '</div>';
  }
}

function ckClearPttypeFilter() {
  document.getElementById('fPttype').value = '';
  document.querySelectorAll('#topPttypeRow .dep-card').forEach(c => c.classList.remove('selected'));
  document.getElementById('clearPttypeFilter').style.display = 'none';
  CURRENT_PAGE = 1;
  ckLoadTable();
}

/* ---- Data table ---- */
async function ckLoadTable() {
  const perPage = document.getElementById('pgSize').value;
  const q = ckFilterQuery({ page: CURRENT_PAGE, per_page: perPage, sort: CURRENT_SORT, dir: CURRENT_DIR });
  const r = await fetch(OPD_API + 'dashboard_opd_table.php?' + q);
  const j = await r.json();
  if (!j.ok) {
    document.getElementById('tblBody').innerHTML =
      '<tr><td colspan="8" class="empty-row text-danger">' + (j.message || 'โหลดล้มเหลว') + '</td></tr>';
    return;
  }

  const body = document.getElementById('tblBody');
  if (!j.rows.length) {
    body.innerHTML = '<tr><td colspan="8" class="empty-row">ไม่มีข้อมูล</td></tr>';
  } else {
    body.innerHTML = j.rows.map((r, i) => {
      const dept   = r.latest_clinic || '-';
      const admit  = ckIsAdmit(dept);
      const rowCls = 'rowin' + (admit ? ' row-admit' : '');
      const admitBadge = admit
        ? '<span class="badge-admit" title="ผู้ป่วยถูก admit"><span class="msi">warning</span>ADMIT</span>'
        : '';
      return `<tr class="${rowCls}" style="animation-delay:${Math.min(i * 20, 400)}ms">
        <td>${e(r.hn)}</td>
        <td>${e(r.ptname)}</td>
        <td>${e(r.first_visit)}</td>
        <td>${e(r.last_visit)}</td>
        <td class="text-end"><span class="badge bg-primary">${Number(r.visits).toLocaleString()}</span></td>
        <td class="text-end">${e(String(r.clinics))}</td>
        <td>${e(dept)}${admitBadge}</td>
        <td>${e(r.latest_pttype || '-')}</td>
      </tr>`;
    }).join('');
  }

  const start = (j.page - 1) * j.per_page + 1;
  const end   = Math.min(j.page * j.per_page, j.total);
  document.getElementById('tblSummary').textContent =
    j.total ? `แสดง ${start}-${end} จาก ${j.total.toLocaleString()} rows` : '0 rows';
  document.getElementById('pgLabel').textContent = `Page ${j.page} / ${j.pages || 1}`;
  document.getElementById('pgPrev').disabled = j.page <= 1;
  document.getElementById('pgNext').disabled = j.page >= j.pages;

  document.querySelectorAll('.opd-table th[data-col]').forEach(th => {
    th.classList.toggle('sorted', th.dataset.col === CURRENT_SORT);
    const icon = th.querySelector('.msi');
    if (icon) icon.textContent = th.dataset.col === CURRENT_SORT
      ? (CURRENT_DIR === 'asc' ? 'arrow_upward' : 'arrow_downward') : 'sort';
  });
}

function ckOpdSort(col) {
  if (CURRENT_SORT === col) CURRENT_DIR = CURRENT_DIR === 'asc' ? 'desc' : 'asc';
  else { CURRENT_SORT = col; CURRENT_DIR = 'asc'; }
  CURRENT_PAGE = 1;
  ckLoadTable();
}
function ckOpdPage(delta) {
  CURRENT_PAGE = Math.max(1, CURRENT_PAGE + delta);
  ckLoadTable();
}
function ckOpdChangeSize() { CURRENT_PAGE = 1; ckLoadTable(); }

/* ---- Reload all ---- */
function ckOpdReloadAll() {
  document.querySelectorAll('.chart-body').forEach(el => el.classList.add('loading'));
  Promise.all([
    ckLoadKpi(),
    ckLoadTrend(),
    ckLoadClinic(),
    ckLoadPttype(),
    ckLoadTopPttype(),
    ckLoadTable(),
  ]).finally(() => {
    document.querySelectorAll('.chart-body').forEach(el => el.classList.remove('loading'));
  });
}

function ckOpdApply() {
  CURRENT_PAGE = 1;
  ckOpdReloadAll();
}
function ckOpdReset() {
  document.getElementById('opdFilter').reset();
  document.getElementById('opdFilter').querySelector('[name=from]').value = '<?= $defFrom ?>';
  document.getElementById('opdFilter').querySelector('[name=to]').value   = '<?= $defTo ?>';
  document.querySelectorAll('#topPttypeRow .dep-card').forEach(c => c.classList.remove('selected'));
  const clearBtn = document.getElementById('clearPttypeFilter');
  if (clearBtn) clearBtn.style.display = 'none';
  ckOpdApply();
}

/* ---- Chart granularity toggle ---- */
document.querySelectorAll('input[name=trendGran]').forEach(el => {
  el.addEventListener('change', () => {
    CURRENT_GRAN = el.value;
    ckLoadTrend();
  });
});

/* ---- Auto-refresh ---- */
function ckSetupAutoRefresh() {
  if (AR_TIMER) { clearInterval(AR_TIMER); AR_TIMER = null; }
  if (AR_ENABLED && AR_INTERVAL >= 60000) {
    AR_TIMER = setInterval(ckOpdReloadAll, AR_INTERVAL);
  }
}

/* ---- Helpers ---- */
function e(s) { return String(s ?? '').replace(/[&<>"']/g,
  c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c])); }

/* ---- Export ---- */
function ckOpdExport(format) {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = OPD_API + 'dashboard_opd_export.php';
  form.target = '_blank';
  const fd = new FormData(document.getElementById('opdFilter'));
  for (const [k, v] of fd.entries()) if (v) {
    const inp = document.createElement('input');
    inp.type = 'hidden'; inp.name = k; inp.value = v;
    form.appendChild(inp);
  }
  const fmt = document.createElement('input');
  fmt.type = 'hidden'; fmt.name = 'format'; fmt.value = format;
  form.appendChild(fmt);
  document.body.appendChild(form);
  form.submit();
  form.remove();
}

/* ---- Init ---- */
(async () => {
  ckLoadFilterOptions();
  loadHero();
  ckOpdReloadAll();
  ckSetupAutoRefresh();
  setInterval(loadHero, 60000);
})();
</script>

<?php require_once __DIR__ . '/../../partials/footer.php'; ?>
