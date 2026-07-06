<?php
define('CK_ROOT_PREFIX', '../../');
$PAGE_TITLE = 'ภาพรวม';
$PAGE_KEY   = 'home';

require_once __DIR__ . '/../../includes/functions.php';
$APP = ck_app_config();

$defFrom = date('Y-m-d', strtotime('-29 days'));
$defTo   = date('Y-m-d');
$refresh = $APP['auto_refresh'] ?? ['enabled' => false, 'interval' => 300];

$EXTRA_HEAD = <<<HTML
<style>
  .ov-filter-bar { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; }
  .ov-filter-bar label { font-size: .78rem; color: var(--muted); display: block; margin-bottom: 3px; }
  .ov-filter-bar .filter-item { flex: 1 1 160px; min-width: 140px; }
  .ov-filter-bar .filter-item.narrow { flex: 0 0 auto; }

  .ov-feature-grid {
    display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px;
  }
  @media (max-width: 1199.98px) { .ov-feature-grid { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 575.98px)  { .ov-feature-grid { grid-template-columns: 1fr; } }

  .ov-feat-card {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 14px;
    padding: 18px;
    box-shadow: var(--card-shadow);
    text-decoration: none;
    color: var(--text);
    transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    position: relative; overflow: hidden;
    display: flex; flex-direction: column; gap: 12px;
  }
  .ov-feat-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--card-shadow-hover);
    border-color: var(--feat-accent);
    color: var(--text);
  }
  .ov-feat-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--feat-accent), var(--feat-accent-2));
  }
  .ov-feat-head { display: flex; align-items: center; gap: 12px; }
  .ov-feat-icon {
    width: 44px; height: 44px; border-radius: 12px;
    display: grid; place-items: center; color: #fff;
    background: linear-gradient(135deg, var(--feat-accent), var(--feat-accent-2));
  }
  .ov-feat-icon .msi { font-size: 1.4rem; }
  .ov-feat-title  { font-weight: 700; font-size: 1rem; margin: 0; }
  .ov-feat-sub    { font-size: .75rem; color: var(--muted); }
  .ov-feat-body   { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 12px; }
  .ov-feat-metric-label { font-size: .72rem; color: var(--muted); text-transform: uppercase; letter-spacing: .3px; }
  .ov-feat-metric-value { font-size: 1.15rem; font-weight: 700; line-height: 1.1; }
  .ov-feat-metric-value.small { font-size: .95rem; }
  .ov-feat-foot {
    display: flex; align-items: center; justify-content: space-between;
    padding-top: 10px; border-top: 1px dashed var(--card-border);
    font-size: .78rem; color: var(--feat-accent); font-weight: 600;
  }

  /* ===== Alert + Heatmap side-by-side ===== */
  .ov-widget-row { display: grid; grid-template-columns: 1fr 1.2fr; gap: 16px; margin-bottom: 20px; }
  @media (max-width: 991.98px) { .ov-widget-row { grid-template-columns: 1fr; } }

  /* ---- Alert Center ---- */
  .alert-tabs {
    display: flex; gap: 4px; padding: 4px;
    background: var(--input-bg); border-radius: 8px; margin-bottom: 12px;
  }
  .alert-tab {
    flex: 1; text-align: center; padding: 6px 8px; border-radius: 6px;
    font-size: .8rem; font-weight: 600; color: var(--muted);
    cursor: pointer; user-select: none; transition: all .15s;
    display: flex; align-items: center; justify-content: center; gap: 4px;
  }
  .alert-tab:hover { color: var(--text); }
  .alert-tab.active { background: var(--card-bg); color: var(--text); box-shadow: 0 1px 3px rgba(0,0,0,.08); }
  .alert-tab .badge-count {
    background: #dc2626; color: #fff; font-size: .68rem; padding: 1px 6px; border-radius: 8px; font-weight: 700;
  }
  .alert-tab[data-tab="business"] .badge-count { background: #ea580c; }
  .alert-tab[data-tab="records"]  .badge-count { background: #059669; }

  .alert-panel { display: none; }
  .alert-panel.active { display: block; }

  .alert-item {
    display: flex; align-items: flex-start; gap: 10px;
    padding: 10px 12px; border-radius: 8px;
    border-left: 3px solid var(--al-color, #dc2626);
    background: var(--al-bg, rgba(220,38,38,.06));
    margin-bottom: 8px;
  }
  html[data-theme="dark"] .alert-item { background: var(--al-bg-dark, rgba(220,38,38,.12)); }
  .alert-item .al-ic {
    width: 32px; height: 32px; border-radius: 8px;
    background: var(--al-color, #dc2626); color: #fff;
    display: grid; place-items: center; flex-shrink: 0; font-size: .95rem;
  }
  .alert-item .al-body { flex: 1; min-width: 0; }
  .alert-item .al-title { font-weight: 700; font-size: .9rem; margin-bottom: 2px; }
  .alert-item .al-detail { font-size: .78rem; color: var(--muted); }
  .alert-item .al-count {
    background: var(--al-color, #dc2626); color: #fff; font-weight: 700; font-size: .85rem;
    padding: 2px 10px; border-radius: 12px; flex-shrink: 0;
  }
  .alert-empty {
    text-align: center; padding: 24px 12px; color: var(--muted); font-size: .85rem;
  }
  .alert-cases {
    margin-top: 6px; padding-left: 42px;
    font-size: .75rem; color: var(--muted);
    display: flex; flex-wrap: wrap; gap: 4px 10px;
  }
  .alert-cases .case { background: var(--input-bg); padding: 1px 8px; border-radius: 10px; }

  /* ---- Calendar Heatmap (GitHub-style, fluid) ---- */
  .hm-wrap { padding: 4px 6px; width: 100%; }
  .hm-legend {
    display: flex; align-items: center; gap: 6px;
    font-size: .72rem; color: var(--muted); margin-bottom: 8px;
  }
  .hm-legend .swatch { width: 12px; height: 12px; border-radius: 2px; }

  /* 2x2 grid: [empty][month strip] / [day labels][cell grid] */
  .hm-cal {
    display: grid;
    grid-template-columns: 28px minmax(0, 1fr);
    grid-template-rows: 14px auto;
    gap: 4px;
    width: 100%;
  }
  .hm-months {
    grid-column: 2; grid-row: 1;
    position: relative;
    font-size: .68rem; color: var(--muted);
    height: 14px;
  }
  .hm-month-label {
    position: absolute; top: 0; white-space: nowrap;
    font-weight: 600; transform: translateX(1px);
  }
  .hm-days {
    grid-column: 1; grid-row: 2;
    display: grid;
    grid-template-rows: repeat(7, minmax(0, 1fr));
    gap: 3px;
    font-size: .62rem; color: var(--muted);
    text-align: right; padding-right: 4px;
  }
  .hm-days .d {
    display: flex; align-items: center; justify-content: flex-end;
    line-height: 1;
  }
  .hm-grid {
    grid-column: 2; grid-row: 2;
    display: grid;
    grid-auto-flow: column;
    grid-template-rows: repeat(7, minmax(0, 1fr));
    grid-auto-columns: minmax(0, 1fr);
    gap: 3px;
    width: 100%;
    aspect-ratio: calc(var(--hm-cols, 15) / 7);
  }
  .hm-cell {
    border-radius: 2px;
    background: #ebedf0;
    cursor: default;
    transition: transform .08s ease;
    min-width: 0; min-height: 0;
  }
  html[data-theme="dark"] .hm-cell { background: #21262d; }
  .hm-cell:hover { transform: scale(1.4); z-index: 5; position: relative; box-shadow: 0 2px 6px rgba(0,0,0,.25); }
  .hm-cell.peak { outline: 2px solid #f59e0b; outline-offset: 1px; }
  .hm-cell.empty { background: transparent; }

  .hm-summary {
    display: flex; gap: 14px; margin-top: 12px; flex-wrap: wrap;
    font-size: .78rem;
  }
  .hm-summary .k { color: var(--muted); }
  .hm-summary .v { font-weight: 700; color: var(--text); }
  .hm-summary .peak-badge {
    background: linear-gradient(135deg,#f59e0b,#d97706);
    color: #fff; padding: 2px 10px; border-radius: 12px;
  }

  .ov-report-grid {
    display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px;
  }
  @media (max-width: 991.98px) { .ov-report-grid { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 575.98px) { .ov-report-grid { grid-template-columns: 1fr; } }

  .ov-report-card {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 14px;
    border: 1px solid var(--card-border);
    border-radius: 10px;
    background: var(--card-bg);
    text-decoration: none; color: var(--text);
    transition: border-color .15s, transform .15s;
  }
  .ov-report-card:hover {
    border-color: var(--blue);
    transform: translateX(2px);
    color: var(--text);
  }
  .ov-report-card .ic {
    width: 36px; height: 36px; border-radius: 8px;
    display: grid; place-items: center; color: #fff; flex-shrink: 0;
  }
  .ov-report-card .info { flex: 1; min-width: 0; }
  .ov-report-card .info .t { font-weight: 600; font-size: .88rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .ov-report-card .info .d { font-size: .72rem; color: var(--muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

  .auto-refresh-badge {
    display: inline-flex; align-items: center; gap: 4px;
    font-size: .72rem; color: var(--muted);
  }
  .auto-refresh-badge .dot { width: 8px; height: 8px; border-radius: 50%; background: #94a3b8; }
  .auto-refresh-badge.on .dot { background: #22c55e; animation: pulse 2s ease-in-out infinite; }
  @keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: .3; } }

  .ov-empty { color: var(--muted); font-size: .85rem; padding: 8px 2px; }
</style>
HTML;

require_once __DIR__ . '/../../partials/header.php';
?>

<div class="page-header">
  <h1><span class="msi me-2" style="color:#1d4ed8">dashboard</span>ภาพรวม</h1>
  <div class="d-flex gap-2 align-items-center">
    <span class="auto-refresh-badge <?= !empty($refresh['enabled']) ? 'on' : '' ?>">
      <span class="dot"></span>
      <span><?= !empty($refresh['enabled'])
        ? 'Auto-Refresh ทุก ' . round(($refresh['interval'] ?? 300) / 60) . ' นาที'
        : 'Manual Refresh' ?></span>
    </span>
    <button class="btn btn-outline-secondary btn-sm" onclick="ckOvReload()">
      <span class="msi">refresh</span> Refresh
    </button>
  </div>
</div>

<!-- ===== Global Date Filter ===== -->
<div class="card mb-4">
  <div class="card-body">
    <form id="ovFilter" class="ov-filter-bar" onsubmit="ckOvApply(); return false;">
      <div class="filter-item">
        <label>ตั้งแต่วันที่</label>
        <input type="date" class="form-control form-control-sm" name="from" value="<?= $defFrom ?>">
      </div>
      <div class="filter-item">
        <label>ถึงวันที่</label>
        <input type="date" class="form-control form-control-sm" name="to" value="<?= $defTo ?>">
      </div>
      <div class="filter-item narrow">
        <label>Quick preset</label>
        <div class="btn-group btn-group-sm">
          <button class="btn btn-outline-secondary" type="button" onclick="ckOvPreset(7)">7 วัน</button>
          <button class="btn btn-outline-secondary" type="button" onclick="ckOvPreset(30)">30 วัน</button>
          <button class="btn btn-outline-secondary" type="button" onclick="ckOvPreset(90)">90 วัน</button>
          <button class="btn btn-outline-secondary" type="button" onclick="ckOvPresetMonth()">เดือนนี้</button>
        </div>
      </div>
      <div class="filter-item narrow">
        <label>&nbsp;</label>
        <button class="btn btn-primary btn-sm" type="submit">
          <span class="msi">filter_alt</span> ใช้ตัวกรอง
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ===== Feature Summary Cards ===== -->
<div class="ov-feature-grid">
  <a href="opd.php" class="ov-feat-card" style="--feat-accent:#059669; --feat-accent-2:#10b981">
    <div class="ov-feat-head">
      <div class="ov-feat-icon"><span class="msi">stethoscope</span></div>
      <div>
        <div class="ov-feat-title">OPD</div>
        <div class="ov-feat-sub">ผู้ป่วยนอก</div>
      </div>
    </div>
    <div class="ov-feat-body">
      <div>
        <div class="ov-feat-metric-label">วันนี้</div>
        <div class="ov-feat-metric-value" data-kpi="opd-today">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">เดือนนี้</div>
        <div class="ov-feat-metric-value" data-kpi="opd-month">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">ช่วงเลือก</div>
        <div class="ov-feat-metric-value small" data-kpi="opd-range">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">เฉลี่ย / วัน</div>
        <div class="ov-feat-metric-value small" data-kpi="opd-avg">—</div>
      </div>
    </div>
    <div class="ov-feat-foot">
      <span>ดู Dashboard</span>
      <span class="msi">arrow_forward</span>
    </div>
  </a>

  <a href="drug.php" class="ov-feat-card" style="--feat-accent:#ea580c; --feat-accent-2:#f97316">
    <div class="ov-feat-head">
      <div class="ov-feat-icon"><span class="msi">medication</span></div>
      <div>
        <div class="ov-feat-title">ยา / เวชภัณฑ์</div>
        <div class="ov-feat-sub">Drug Prescriptions</div>
      </div>
    </div>
    <div class="ov-feat-body">
      <div>
        <div class="ov-feat-metric-label">วันนี้ (รายการ)</div>
        <div class="ov-feat-metric-value" data-kpi="drug-today">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">เดือนนี้</div>
        <div class="ov-feat-metric-value" data-kpi="drug-month">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">มูลค่าช่วง</div>
        <div class="ov-feat-metric-value small" data-kpi="drug-amt">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">Top ยา</div>
        <div class="ov-feat-metric-value small" data-kpi="drug-top" style="font-size:.82rem">—</div>
      </div>
    </div>
    <div class="ov-feat-foot">
      <span>ดู Dashboard</span>
      <span class="msi">arrow_forward</span>
    </div>
  </a>

  <a href="ipd.php" class="ov-feat-card" style="--feat-accent:#7c3aed; --feat-accent-2:#a855f7">
    <div class="ov-feat-head">
      <div class="ov-feat-icon"><span class="msi">bed</span></div>
      <div>
        <div class="ov-feat-title">IPD</div>
        <div class="ov-feat-sub">ผู้ป่วยใน</div>
      </div>
    </div>
    <div class="ov-feat-body">
      <div>
        <div class="ov-feat-metric-label">Admit วันนี้</div>
        <div class="ov-feat-metric-value" data-kpi="ipd-today">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">Admit เดือนนี้</div>
        <div class="ov-feat-metric-value" data-kpi="ipd-month">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">Discharge เดือน</div>
        <div class="ov-feat-metric-value small" data-kpi="ipd-dis">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">LOS เฉลี่ย</div>
        <div class="ov-feat-metric-value small" data-kpi="ipd-los">—</div>
      </div>
    </div>
    <div class="ov-feat-foot">
      <span>ดู Dashboard</span>
      <span class="msi">arrow_forward</span>
    </div>
  </a>

  <a href="income.php" class="ov-feat-card" style="--feat-accent:#0891b2; --feat-accent-2:#06b6d4">
    <div class="ov-feat-head">
      <div class="ov-feat-icon"><span class="msi">payments</span></div>
      <div>
        <div class="ov-feat-title">รายได้</div>
        <div class="ov-feat-sub">Income</div>
      </div>
    </div>
    <div class="ov-feat-body">
      <div>
        <div class="ov-feat-metric-label">วันนี้</div>
        <div class="ov-feat-metric-value" data-kpi="income-today">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">เดือนนี้</div>
        <div class="ov-feat-metric-value" data-kpi="income-month">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">ช่วงเลือก</div>
        <div class="ov-feat-metric-value small" data-kpi="income-range">—</div>
      </div>
      <div>
        <div class="ov-feat-metric-label">เฉลี่ย / วัน</div>
        <div class="ov-feat-metric-value small" data-kpi="income-avg">—</div>
      </div>
    </div>
    <div class="ov-feat-foot">
      <span>ดู Dashboard</span>
      <span class="msi">arrow_forward</span>
    </div>
  </a>
</div>

<!-- ===== Alert Center + Heatmap ===== -->
<div class="ov-widget-row">
  <!-- Alert Center -->
  <div class="card">
    <div class="card-header d-flex align-items-center">
      <span class="msi me-2" style="color:#dc2626">notifications_active</span>
      <span>Alert Center</span>
      <small class="ms-auto text-muted" id="alUpdated">—</small>
    </div>
    <div class="card-body">
      <div class="alert-tabs">
        <div class="alert-tab active" data-tab="clinical" onclick="ckAlTab('clinical')">
          <span class="msi" style="font-size:1em">medical_services</span>
          คลินิก <span class="badge-count" id="alBadgeClinical">0</span>
        </div>
        <div class="alert-tab" data-tab="business" onclick="ckAlTab('business')">
          <span class="msi" style="font-size:1em">business_center</span>
          บริหาร <span class="badge-count" id="alBadgeBusiness">0</span>
        </div>
        <div class="alert-tab" data-tab="records" onclick="ckAlTab('records')">
          <span class="msi" style="font-size:1em">emoji_events</span>
          สถิติ <span class="badge-count" id="alBadgeRecords">0</span>
        </div>
      </div>

      <div class="alert-panel active" id="alPanelClinical">
        <div class="alert-empty"><span class="msi msi-spin">progress_activity</span> กำลังโหลด...</div>
      </div>
      <div class="alert-panel" id="alPanelBusiness">
        <div class="alert-empty"><span class="msi msi-spin">progress_activity</span> กำลังโหลด...</div>
      </div>
      <div class="alert-panel" id="alPanelRecords">
        <div class="alert-empty"><span class="msi msi-spin">progress_activity</span> กำลังโหลด...</div>
      </div>
    </div>
  </div>

  <!-- Heatmap -->
  <div class="card">
    <div class="card-header d-flex align-items-center">
      <span class="msi me-2" style="color:#f59e0b">local_fire_department</span>
      <span>ปฏิทินความหนาแน่น (OPD Visits)</span>
      <small class="ms-auto text-muted" id="hmSub">รายวัน</small>
    </div>
    <div class="card-body">
      <div class="hm-wrap">
        <div class="hm-legend">
          <span>น้อย</span>
          <span class="swatch" style="background:#9be9a8"></span>
          <span class="swatch" style="background:#40c463"></span>
          <span class="swatch" style="background:#30a14e"></span>
          <span class="swatch" style="background:#216e39"></span>
          <span>มาก</span>
          <span class="ms-auto">🔥 = Peak day</span>
        </div>
        <div id="hmContainer">
          <div class="alert-empty"><span class="msi msi-spin">progress_activity</span> กำลังโหลด...</div>
        </div>
        <div class="hm-summary" id="hmSummary"></div>
      </div>
    </div>
  </div>
</div>

<!-- ===== Prefab Reports Quick Access ===== -->
<div class="card mb-4">
  <div class="card-header d-flex align-items-center">
    <span class="msi me-2" style="color:#7c3aed">library_books</span>
    <span>Report สำเร็จรูป</span>
    <a href="../reports.php" class="ms-auto small" style="text-decoration:none">
      ดูทั้งหมด <span class="msi" style="font-size:1em">arrow_forward</span>
    </a>
  </div>
  <div class="card-body">
    <div class="ov-report-grid" id="ovReportGrid">
      <div class="ov-empty text-center"><span class="msi msi-spin">progress_activity</span> กำลังโหลด...</div>
    </div>
  </div>
</div>

<script>
const OV_API = '../../api/';
const AR_ENABLED  = <?= !empty($refresh['enabled']) ? 'true' : 'false' ?>;
const AR_INTERVAL = <?= (int)($refresh['interval'] ?? 300) * 1000 ?>;

let OV_TIMER = null;
let AL_DATA = null;

const REPORT_ICON_COLOR = {
  'OPD':              '#059669',
  'IPD':              '#7c3aed',
  'ยา / เวชภัณฑ์':    '#ea580c',
  'รายได้ / การเงิน': '#0891b2',
  'Lab / X-ray':      '#dc2626',
  'อื่นๆ':            '#64748b',
};

function ckOvQuery(extra = {}) {
  const fd = new FormData(document.getElementById('ovFilter'));
  const q = new URLSearchParams();
  for (const [k, v] of fd.entries()) if (v) q.append(k, v);
  for (const [k, v] of Object.entries(extra)) q.append(k, v);
  return q.toString();
}

function ckOvFmtNumber(n) {
  if (n === null || n === undefined) return '—';
  return Number(n).toLocaleString('th-TH');
}
function ckOvFmtMoney(n) {
  if (n === null || n === undefined) return '—';
  const abs = Math.abs(Number(n));
  if (abs >= 1e9) return (n / 1e9).toFixed(2) + ' พันล้าน';
  if (abs >= 1e6) return (n / 1e6).toFixed(2) + ' ล้าน';
  if (abs >= 1e3) return (n / 1e3).toFixed(1) + 'K';
  return Math.round(n).toLocaleString('th-TH');
}
function ckOvSet(key, val) {
  const el = document.querySelector(`[data-kpi="${key}"]`);
  if (el) el.textContent = val;
}

/* -------- Presets -------- */
function ckOvPreset(days) {
  const to = new Date();
  const from = new Date();
  from.setDate(to.getDate() - (days - 1));
  const fmt = d => d.toISOString().slice(0, 10);
  document.querySelector('#ovFilter [name="from"]').value = fmt(from);
  document.querySelector('#ovFilter [name="to"]').value   = fmt(to);
  ckOvApply();
}
function ckOvPresetMonth() {
  const now = new Date();
  const from = new Date(now.getFullYear(), now.getMonth(), 1);
  const fmt = d => d.toISOString().slice(0, 10);
  document.querySelector('#ovFilter [name="from"]').value = fmt(from);
  document.querySelector('#ovFilter [name="to"]').value   = fmt(now);
  ckOvApply();
}

/* -------- KPI loaders -------- */
async function ckOvLoadOpd(q) {
  try {
    const r = await fetch(OV_API + 'dashboard_opd_kpi.php?' + q);
    const j = await r.json();
    if (!j.ok) throw new Error(j.message);
    ckOvSet('opd-today', ckOvFmtNumber(j.data.today));
    ckOvSet('opd-month', ckOvFmtNumber(j.data.month));
    ckOvSet('opd-range', ckOvFmtNumber(j.data.range_total));
    ckOvSet('opd-avg',   ckOvFmtNumber(j.data.avg_per_day));
  } catch (e) {
    ['today','month','range','avg'].forEach(k => ckOvSet('opd-' + k, '⚠'));
  }
}
async function ckOvLoadDrug(q) {
  try {
    const r = await fetch(OV_API + 'dashboard_drug_kpi.php?' + q);
    const j = await r.json();
    if (!j.ok) throw new Error(j.message);
    ckOvSet('drug-today', ckOvFmtNumber(j.data.today));
    ckOvSet('drug-month', ckOvFmtNumber(j.data.month));
    ckOvSet('drug-amt',   '฿ ' + ckOvFmtMoney(j.data.range_amt));
    const top = j.data.top_drug || '-';
    ckOvSet('drug-top', top.length > 20 ? top.substring(0, 18) + '…' : top);
    document.querySelector('[data-kpi="drug-top"]').title = top;
  } catch (e) {
    ['today','month','amt','top'].forEach(k => ckOvSet('drug-' + k, '⚠'));
  }
}
async function ckOvLoadIpd(q) {
  try {
    const r = await fetch(OV_API + 'dashboard_ipd_kpi.php?' + q);
    const j = await r.json();
    if (!j.ok) throw new Error(j.message);
    ckOvSet('ipd-today', ckOvFmtNumber(j.data.today));
    ckOvSet('ipd-month', ckOvFmtNumber(j.data.month));
    ckOvSet('ipd-dis',   ckOvFmtNumber(j.data.dis_mo));
    ckOvSet('ipd-los',   (j.data.avg_los ?? 0) + ' วัน');
  } catch (e) {
    ['today','month','dis','los'].forEach(k => ckOvSet('ipd-' + k, '⚠'));
  }
}
async function ckOvLoadIncome(q) {
  try {
    const r = await fetch(OV_API + 'dashboard_income_kpi.php?' + q);
    const j = await r.json();
    if (!j.ok) throw new Error(j.message);
    ckOvSet('income-today', '฿ ' + ckOvFmtMoney(j.data.today));
    ckOvSet('income-month', '฿ ' + ckOvFmtMoney(j.data.month));
    ckOvSet('income-range', '฿ ' + ckOvFmtMoney(j.data.range_amt));
    ckOvSet('income-avg',   '฿ ' + ckOvFmtMoney(j.data.avg_per_day));
  } catch (e) {
    ['today','month','range','avg'].forEach(k => ckOvSet('income-' + k, '⚠'));
  }
}

/* ============ Alert Center ============ */
function ckAlTab(tab) {
  document.querySelectorAll('.alert-tab').forEach(el => el.classList.toggle('active', el.dataset.tab === tab));
  document.querySelectorAll('.alert-panel').forEach(el => el.classList.remove('active'));
  document.getElementById('alPanel' + tab[0].toUpperCase() + tab.slice(1)).classList.add('active');
}

async function ckOvLoadAlerts() {
  try {
    const r = await fetch(OV_API + 'dashboard_overview_alerts.php');
    const j = await r.json();
    if (!j.ok) throw new Error(j.message);
    AL_DATA = j.data;
    ckAlRenderClinical(j.data.clinical);
    ckAlRenderBusiness(j.data.business);
    ckAlRenderRecords(j.data.records);
    const now = new Date();
    document.getElementById('alUpdated').textContent =
      'อัปเดต ' + now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' });
  } catch (e) {
    ['Clinical', 'Business', 'Records'].forEach(k => {
      document.getElementById('alPanel' + k).innerHTML =
        '<div class="alert-empty text-danger">⚠ โหลดล้มเหลว: ' + escapeHtml(e.message) + '</div>';
    });
  }
}

function ckAlRenderClinical(groups) {
  const total = groups.reduce((s, g) => s + g.count, 0);
  document.getElementById('alBadgeClinical').textContent = total;
  const box = document.getElementById('alPanelClinical');
  if (!total) {
    box.innerHTML = '<div class="alert-empty"><span class="msi" style="color:#059669">check_circle</span> ไม่มีเคสเฝ้าระวังวันนี้</div>';
    return;
  }
  box.innerHTML = groups.filter(g => g.count > 0).map(g => {
    const cases = g.cases.map(c =>
      `<span class="case" title="${escapeHtml(c.ptname)} · ${escapeHtml(c.clinic || '-')}">
         ${escapeHtml(c.hn)}${c.vsttime ? ' · ' + escapeHtml(c.vsttime) : ''}
       </span>`
    ).join('');
    return `<div class="alert-item" style="--al-color:${g.color}; --al-bg:${g.color}15">
      <div class="al-ic"><span class="msi">warning</span></div>
      <div class="al-body">
        <div class="al-title">${escapeHtml(g.label)}</div>
        <div class="al-detail">ICD10 ${escapeHtml(g.icd_pfx)}* · วันนี้</div>
      </div>
      <div class="al-count">${g.count}</div>
    </div>${cases ? `<div class="alert-cases">${cases}</div>` : ''}`;
  }).join('');
}

function ckAlRenderBusiness(d) {
  const badgeCount = (d.los_over_30?.count > 0 ? 1 : 0)
                   + (d.current_admits > 0 ? 1 : 0)
                   + (d.opd_today > 0 ? 1 : 0);
  document.getElementById('alBadgeBusiness').textContent = badgeCount;
  const box = document.getElementById('alPanelBusiness');
  const items = [];

  if (d.los_over_30?.count > 0) {
    const cases = d.los_over_30.cases.slice(0, 5).map(c =>
      `<span class="case" title="${escapeHtml(c.ptname)} · ${escapeHtml(c.ward || '-')}">
         ${escapeHtml(c.hn)} (${c.los_days} วัน)
       </span>`
    ).join('');
    items.push(`<div class="alert-item" style="--al-color:#ea580c; --al-bg:#ea580c15">
      <div class="al-ic"><span class="msi">event_busy</span></div>
      <div class="al-body">
        <div class="al-title">LOS &gt; 30 วัน</div>
        <div class="al-detail">ผู้ป่วยยังไม่ discharge · Top 10</div>
      </div>
      <div class="al-count">${d.los_over_30.count}</div>
    </div>${cases ? `<div class="alert-cases">${cases}</div>` : ''}`);
  }

  items.push(`<div class="alert-item" style="--al-color:#7c3aed; --al-bg:#7c3aed15">
    <div class="al-ic"><span class="msi">bed</span></div>
    <div class="al-body">
      <div class="al-title">คนไข้ IPD ปัจจุบัน</div>
      <div class="al-detail">ยังไม่ discharge (ทุก ward)</div>
    </div>
    <div class="al-count">${ckOvFmtNumber(d.current_admits)}</div>
  </div>`);

  items.push(`<div class="alert-item" style="--al-color:#059669; --al-bg:#05966915">
    <div class="al-ic"><span class="msi">groups</span></div>
    <div class="al-body">
      <div class="al-title">OPD วันนี้</div>
      <div class="al-detail">${ckOvFmtNumber(d.opd_unique_hn)} คน · ${ckOvFmtNumber(d.opd_today)} visits</div>
    </div>
    <div class="al-count">${ckOvFmtNumber(d.opd_today)}</div>
  </div>`);

  box.innerHTML = items.join('') || '<div class="alert-empty">ไม่มีข้อมูล</div>';
}

function ckAlRenderRecords(d) {
  document.getElementById('alBadgeRecords').textContent =
    ['peak_hour_today','top_clinic_today','max_rev_month','max_day_month'].filter(k => d[k]).length;
  const box = document.getElementById('alPanelRecords');
  const items = [];

  if (d.peak_hour_today) {
    items.push(`<div class="alert-item" style="--al-color:#f59e0b; --al-bg:#f59e0b15">
      <div class="al-ic"><span class="msi">schedule</span></div>
      <div class="al-body">
        <div class="al-title">ชั่วโมงหนาแน่นสุดวันนี้</div>
        <div class="al-detail">${String(d.peak_hour_today.hour).padStart(2,'0')}:00 น.</div>
      </div>
      <div class="al-count">${d.peak_hour_today.count}</div>
    </div>`);
  }
  if (d.top_clinic_today) {
    items.push(`<div class="alert-item" style="--al-color:#059669; --al-bg:#05966915">
      <div class="al-ic"><span class="msi">local_hospital</span></div>
      <div class="al-body">
        <div class="al-title">แผนกยอดฮิตวันนี้</div>
        <div class="al-detail">${escapeHtml(d.top_clinic_today.clinic)}</div>
      </div>
      <div class="al-count">${d.top_clinic_today.n}</div>
    </div>`);
  }
  if (d.max_day_month) {
    items.push(`<div class="alert-item" style="--al-color:#3b82f6; --al-bg:#3b82f615">
      <div class="al-ic"><span class="msi">calendar_month</span></div>
      <div class="al-body">
        <div class="al-title">วันหนาแน่นสุดของเดือน</div>
        <div class="al-detail">${escapeHtml(d.max_day_month.date)}</div>
      </div>
      <div class="al-count">${ckOvFmtNumber(d.max_day_month.count)}</div>
    </div>`);
  }
  if (d.max_rev_month) {
    items.push(`<div class="alert-item" style="--al-color:#0891b2; --al-bg:#0891b215">
      <div class="al-ic"><span class="msi">trending_up</span></div>
      <div class="al-body">
        <div class="al-title">รายได้สูงสุดของเดือน</div>
        <div class="al-detail">${escapeHtml(d.max_rev_month.date)}</div>
      </div>
      <div class="al-count">฿${ckOvFmtMoney(d.max_rev_month.amount)}</div>
    </div>`);
  }
  box.innerHTML = items.join('') || '<div class="alert-empty">ยังไม่มีสถิติ</div>';
}

/* ============ Heatmap (Hour x Day-of-Week) ============ */
async function ckOvLoadHeatmap(q) {
  const container = document.getElementById('hmContainer');
  const summary   = document.getElementById('hmSummary');
  try {
    const r = await fetch(OV_API + 'dashboard_overview_heatmap.php?' + q);
    const j = await r.json();
    if (!j.ok) throw new Error(j.message);
    ckHmRender(j.data);
  } catch (e) {
    container.innerHTML = '<div class="alert-empty text-danger">⚠ ' + escapeHtml(e.message) + '</div>';
    summary.innerHTML = '';
  }
}

function ckHmRender(d) {
  // GitHub-style calendar: columns = weeks (Sunday-anchored), rows = day of week
  // Grid orientation: 7 rows top→bottom = Sun..Sat (like GitHub)
  const DAY_LABELS = ['อา','จ','อ','พ','พฤ','ศ','ส']; // 0..6 = Sun..Sat
  const MONTH_TH = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
  const days = d.days || {};
  const max = Math.max(1, d.max);

  // 5-step GitHub green ramp
  function color(v) {
    if (v === 0) return '#ebedf0';
    const t = Math.min(1, v / max);
    if (t < 0.25) return '#9be9a8';
    if (t < 0.50) return '#40c463';
    if (t < 0.75) return '#30a14e';
    return '#216e39';
  }

  // Parse date range
  const fromD = new Date(d.from + 'T00:00:00');
  const toD   = new Date(d.to   + 'T00:00:00');

  // Extend start back to previous Sunday so week column is complete
  const gridStart = new Date(fromD);
  gridStart.setDate(gridStart.getDate() - gridStart.getDay()); // getDay(): 0=Sun

  // Extend end forward to next Saturday
  const gridEnd = new Date(toD);
  gridEnd.setDate(gridEnd.getDate() + (6 - gridEnd.getDay()));

  // Build cells column-by-column (week-by-week)
  const cellsHtml = [];
  const monthLabels = []; // {col, label}
  let col = 0;
  let lastMonth = -1;
  const cur = new Date(gridStart);
  while (cur <= gridEnd) {
    for (let dow = 0; dow < 7; dow++) {
      const inRange = cur >= fromD && cur <= toD;
      if (!inRange) {
        cellsHtml.push(`<div class="hm-cell empty"></div>`);
      } else {
        const key = cur.toISOString().slice(0, 10);
        const v   = days[key] || 0;
        const bg  = color(v);
        const isPeak = d.peak && d.peak.date === key;
        const cls = 'hm-cell' + (isPeak ? ' peak' : '');
        const dowLabel = DAY_LABELS[cur.getDay()];
        const dateLabel = cur.getDate() + ' ' + MONTH_TH[cur.getMonth()] + ' ' + (cur.getFullYear() + 543);
        const title = `${dateLabel} (${dowLabel}) · ${v.toLocaleString('th-TH')} visits`;
        cellsHtml.push(`<div class="${cls}" style="background:${bg}" title="${title}"></div>`);
      }
      // Track month change on first row of each column
      if (dow === 0 && inRange && cur.getMonth() !== lastMonth) {
        monthLabels.push({ col, label: MONTH_TH[cur.getMonth()] });
        lastMonth = cur.getMonth();
      }
      cur.setDate(cur.getDate() + 1);
    }
    col++;
  }

  const totalCols = col;
  // Position month labels as % of column width so it scales with container
  const monthStrip = monthLabels.map(m =>
    `<span class="hm-month-label" style="left:${(m.col / totalCols * 100).toFixed(3)}%">${m.label}</span>`
  ).join('');

  const html = `
    <div class="hm-cal" style="--hm-cols:${totalCols}">
      <div class="hm-months">${monthStrip}</div>
      <div class="hm-days">
        <div class="d">อา</div>
        <div class="d"></div>
        <div class="d">อ</div>
        <div class="d"></div>
        <div class="d">พ</div>
        <div class="d"></div>
        <div class="d">ส</div>
      </div>
      <div class="hm-grid">${cellsHtml.join('')}</div>
    </div>
  `;
  document.getElementById('hmContainer').innerHTML = html;

  const parts = [
    `<span><span class="k">รวม:</span> <span class="v">${ckOvFmtNumber(d.total)}</span> visits</span>`,
    `<span><span class="k">วันมีข้อมูล:</span> <span class="v">${d.active_days}/${d.span_days}</span></span>`,
    `<span><span class="k">เฉลี่ย/วัน:</span> <span class="v">${ckOvFmtNumber(d.avg_per_day)}</span></span>`,
  ];
  if (d.peak) {
    const pd = new Date(d.peak.date + 'T00:00:00');
    const pLabel = pd.getDate() + ' ' + MONTH_TH[pd.getMonth()] + ' ' + (pd.getFullYear() + 543);
    parts.push(`<span class="peak-badge">🔥 ${pLabel} · ${d.peak.count.toLocaleString('th-TH')} visits</span>`);
  }
  document.getElementById('hmSummary').innerHTML = parts.join('');
  document.getElementById('hmSub').textContent = `${d.from} → ${d.to}`;
}

/* -------- Prefab reports list -------- */
async function ckOvLoadReports() {
  const box = document.getElementById('ovReportGrid');
  try {
    const r = await fetch('../../api/report_list.php');
    const j = await r.json();
    if (!j.ok) throw new Error(j.message);
    const items = (j.reports || []).slice(0, 6);
    if (!items.length) {
      box.innerHTML = '<div class="ov-empty text-center">ยังไม่มี Report</div>';
      return;
    }
    box.innerHTML = items.map(rep => {
      const color = REPORT_ICON_COLOR[rep.category] || '#64748b';
      return `<a href="../reports.php#r${rep.id}" class="ov-report-card">
        <div class="ic" style="background:linear-gradient(135deg,${color},${color}dd)">
          <span class="msi">${escapeHtml(rep.icon || 'description')}</span>
        </div>
        <div class="info">
          <div class="t">${escapeHtml(rep.title)}</div>
          <div class="d">${escapeHtml(rep.category)}${rep.needs_date_range ? ' · มีวันที่' : ''}</div>
        </div>
      </a>`;
    }).join('');
  } catch (e) {
    box.innerHTML = '<div class="ov-empty text-center text-danger">โหลดล้มเหลว: ' + escapeHtml(e.message) + '</div>';
  }
}
function escapeHtml(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

/* -------- Orchestration -------- */
async function ckOvReload() {
  const q = ckOvQuery();
  await Promise.all([
    ckOvLoadOpd(q),
    ckOvLoadDrug(q),
    ckOvLoadIpd(q),
    ckOvLoadIncome(q),
    ckOvLoadAlerts(),
    ckOvLoadHeatmap(q),
  ]);
}
function ckOvApply() {
  ckOvReload();
}

function ckOvSchedule() {
  if (!AR_ENABLED) return;
  if (OV_TIMER) clearInterval(OV_TIMER);
  OV_TIMER = setInterval(ckOvReload, AR_INTERVAL);
}

/* -------- Init -------- */
document.addEventListener('DOMContentLoaded', () => {
  ckOvReload();
  ckOvLoadReports();
  ckOvSchedule();
});
</script>

<?php require_once __DIR__ . '/../../partials/footer.php'; ?>
