<?php
define('CK_ROOT_PREFIX', '../../');
$PAGE_TITLE = 'IPD Dashboard';
$PAGE_KEY   = 'ipd';

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/connection.php';
$APP = ck_app_config();
$defFrom = date('Y-m-d', strtotime('-29 days'));
$defTo   = date('Y-m-d');
$refresh = $APP['auto_refresh'] ?? ['enabled' => false, 'interval' => 300];

try {
    $pdo = ck_pdo();
    $wards   = $pdo->query("SELECT ward AS code, name FROM ward
                            WHERE (ward_active IS NULL OR ward_active='Y')
                              AND name IS NOT NULL ORDER BY name")->fetchAll();
    $pttypes = $pdo->query("SELECT pttype AS code, name FROM pttype
                            WHERE (isuse IS NULL OR isuse='Y') AND name IS NOT NULL
                            ORDER BY name")->fetchAll();
} catch (Throwable $e) { $wards = $pttypes = []; }

ob_start(); require __DIR__ . '/../../partials/topcards_css.php';
$EXTRA_HEAD = ob_get_clean() . <<<HTML
<style>
  .kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
  @media (max-width: 991.98px) { .kpi-row { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 575.98px) { .kpi-row { grid-template-columns: 1fr; } }
  .filter-bar { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 20px; }
  .filter-bar .filter-item { flex: 1 1 160px; }
  .filter-bar label { font-size: .78rem; color: var(--muted); display: block; margin-bottom: 3px; }
  .chart-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
  @media (max-width: 991.98px) { .chart-grid { grid-template-columns: 1fr; } }
  .chart-body { position: relative; height: 320px; padding: 8px 4px; }
  .opd-table { width: 100%; font-size: .85rem; }
  .empty-row { text-align: center; color: var(--muted); padding: 32px !important; }

  /* ===== Hero Card ===== */
  .ipd-hero {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 16px;
    box-shadow: var(--card-shadow);
    padding: 20px 24px 0;
    margin-bottom: 20px;
    position: relative;
    overflow: hidden;
  }
  .ipd-hero::before {
    content: '';
    position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, #7c3aed, #a855f7, #c084fc);
  }
  .ipd-hero-inner {
    display: flex; align-items: center; gap: 24px; flex-wrap: wrap;
  }
  .ipd-hero-icon {
    width: 68px; height: 68px; border-radius: 18px; flex-shrink: 0;
    background: linear-gradient(135deg, #7c3aed, #a855f7);
    display: grid; place-items: center; color: #fff;
    box-shadow: 0 8px 20px -4px rgba(124,58,237,.45);
  }
  .ipd-hero-icon .msi { font-size: 2.1rem; }
  .ipd-hero-main { flex: 0 0 auto; }
  .ipd-hero-label {
    font-size: .75rem; font-weight: 600; color: var(--muted);
    text-transform: uppercase; letter-spacing: .07em; margin-bottom: 4px;
    display: flex; align-items: center; gap: 6px;
  }
  .ipd-hero-number {
    font-size: 3.4rem; font-weight: 800; line-height: 1;
    color: #7c3aed;
    font-variant-numeric: tabular-nums;
  }
  .ipd-hero-unit {
    font-size: .88rem; font-weight: 500; color: var(--muted); margin-left: 6px;
  }
  .ipd-hero-sub { font-size: .78rem; color: var(--muted); margin-top: 4px; }

  @keyframes flash-up {
    0%   { color: #7c3aed; transform: scale(1); }
    25%  { color: #16a34a; transform: scale(1.06); }
    100% { color: #7c3aed; transform: scale(1); }
  }
  @keyframes flash-down {
    0%   { color: #7c3aed; transform: scale(1); }
    25%  { color: #dc2626; transform: scale(.95); }
    100% { color: #7c3aed; transform: scale(1); }
  }
  .ipd-hero-number.anim-up   { animation: flash-up   .9s ease-out; }
  .ipd-hero-number.anim-down { animation: flash-down  .9s ease-out; }

  .ipd-hero-vline {
    width: 1px; height: 72px;
    background: var(--card-border);
    flex-shrink: 0; align-self: center;
  }
  .ipd-hero-stats { display: flex; gap: 32px; }
  .ipd-hero-stat-value {
    font-size: 2rem; font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: var(--text);
  }
  .ipd-hero-stat-value.admit { color: #7c3aed; }
  .ipd-hero-stat-value.dis   { color: #16a34a; }
  .ipd-hero-stat-value.net-pos { color: #dc2626; }
  .ipd-hero-stat-value.net-neg { color: #16a34a; }
  .ipd-hero-stat-value.net-zero { color: var(--muted); }
  .ipd-hero-stat-label {
    font-size: .72rem; color: var(--muted); margin-top: 3px;
  }
  .ipd-hero-live {
    margin-left: auto; text-align: right; flex-shrink: 0;
    display: flex; flex-direction: column; align-items: flex-end; gap: 6px;
    align-self: center;
  }
  .ipd-live-badge {
    display: inline-flex; align-items: center; gap: 5px;
    background: rgba(22,163,74,.1); border: 1px solid rgba(22,163,74,.28);
    color: #16a34a; border-radius: 99px;
    padding: 4px 12px; font-size: .73rem; font-weight: 700; letter-spacing: .04em;
  }
  .ipd-live-dot {
    width: 7px; height: 7px; border-radius: 50%; background: #16a34a;
    animation: pulse-dot 2s ease-in-out infinite;
  }
  @keyframes pulse-dot {
    0%,100% { opacity: 1; transform: scale(1); }
    50%      { opacity: .35; transform: scale(.65); }
  }
  .ipd-hero-time { font-size: .72rem; color: var(--muted); }

  /* Progress bar: green = discharged portion, purple bg = active */
  .ipd-hero-bar {
    height: 5px; margin: 18px -24px 0;
    background: rgba(124,58,237,.1);
    overflow: hidden;
  }
  .ipd-hero-bar .bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #10b981, #34d399);
    border-radius: 0 3px 3px 0;
    transition: width .65s cubic-bezier(.4,0,.2,1);
    min-width: 0;
  }

  @media (max-width: 767px) {
    .ipd-hero-inner { gap: 16px; }
    .ipd-hero-number { font-size: 2.6rem; }
    .ipd-hero-vline { display: none; }
    .ipd-hero-live { margin-left: 0; align-items: flex-start; }
  }
</style>
<script src="../../assets/js/dashboard_topcards.js"></script>
HTML;

require_once __DIR__ . '/../../partials/header.php';
?>

<div class="page-header">
  <h1><span class="msi me-2" style="color:#7c3aed">bed</span>IPD Dashboard</h1>
  <div class="d-flex gap-2">
    <div class="dropdown">
      <button class="btn btn-outline-success btn-sm dropdown-toggle" data-bs-toggle="dropdown">
        <span class="msi">download</span> Export
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="#" onclick="doExport('xlsx'); return false;">
          <span class="msi me-2" style="color:#059669">table_view</span>Excel (.xlsx)</a></li>
        <li><a class="dropdown-item" href="#" onclick="doExport('pdf'); return false;">
          <span class="msi me-2" style="color:#dc2626">picture_as_pdf</span>PDF</a></li>
      </ul>
    </div>
    <button class="btn btn-outline-secondary btn-sm" onclick="reloadAll()">
      <span class="msi">refresh</span> Refresh
    </button>
  </div>
</div>

<!-- ===== Hero Card: Current IPD Census ===== -->
<div class="ipd-hero" id="heroCard">
  <div class="ipd-hero-inner">

    <div class="ipd-hero-icon"><span class="msi">bed</span></div>

    <div class="ipd-hero-main">
      <div class="ipd-hero-label">
        <span>ผู้ป่วยในทั้งหมด ณ ปัจจุบัน</span>
      </div>
      <div>
        <span class="ipd-hero-number" id="heroActive">—</span>
        <span class="ipd-hero-unit">คน</span>
      </div>
      <div class="ipd-hero-sub">ยังไม่ discharge ทุก ward · ปรับอัตโนมัติตาม admit / discharge</div>
    </div>

    <div class="ipd-hero-vline"></div>

    <div class="ipd-hero-stats">
      <div>
        <div class="ipd-hero-stat-value admit" id="heroTotal">—</div>
        <div class="ipd-hero-stat-label">
          <span class="msi" style="font-size:.9em;color:#7c3aed;vertical-align:middle">add_circle</span>
          Admit วันนี้
        </div>
      </div>
      <div>
        <div class="ipd-hero-stat-value dis" id="heroDis">—</div>
        <div class="ipd-hero-stat-label">
          <span class="msi" style="font-size:.9em;color:#16a34a;vertical-align:middle">check_circle</span>
          Discharge วันนี้
        </div>
      </div>
      <div id="heroNetWrap">
        <div class="ipd-hero-stat-value" id="heroNet" style="color:var(--muted)">—</div>
        <div class="ipd-hero-stat-label">สุทธิวันนี้</div>
      </div>
    </div>

    <div class="ipd-hero-live">
      <div class="ipd-live-badge"><span class="ipd-live-dot"></span>LIVE</div>
      <div class="ipd-hero-time" id="heroTime">กำลังโหลด...</div>
    </div>

  </div>
  <!-- Progress bar: dis_today / admit_today = discharge rate today -->
  <div class="ipd-hero-bar"><div class="bar-fill" id="heroBar" style="width:0%"></div></div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <form id="fFilter" class="filter-bar" onsubmit="reloadAll(); return false;">
      <div class="filter-item"><label>ตั้งแต่ (Admit)</label>
        <input type="date" class="form-control form-control-sm" name="from" value="<?= $defFrom ?>"></div>
      <div class="filter-item"><label>ถึง</label>
        <input type="date" class="form-control form-control-sm" name="to" value="<?= $defTo ?>"></div>
      <div class="filter-item"><label>Ward</label>
        <select class="form-select form-select-sm" name="ward">
          <option value="">— ทุก Ward —</option>
          <?php foreach ($wards as $w): ?>
            <option value="<?= ck_e($w['code']) ?>"><?= ck_e($w['name']) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="filter-item"><label>สิทธิ์</label>
        <select class="form-select form-select-sm" name="pttype">
          <option value="">— ทุกสิทธิ์ —</option>
          <?php foreach ($pttypes as $p): ?>
            <option value="<?= ck_e($p['code']) ?>"><?= ck_e($p['name']) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="filter-item" style="flex:0 0 auto"><label>&nbsp;</label>
        <button class="btn btn-primary btn-sm" type="submit"><span class="msi">filter_alt</span> ใช้ตัวกรอง</button></div>
    </form>
  </div>
</div>

<div class="kpi-row">
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#7c3aed,#5b21b6);box-shadow:0 4px 12px -2px rgba(124,58,237,.35)"><span class="msi">login</span></div>
    <div class="flex-fill"><div class="kpi-label">Admit วันนี้</div><div class="kpi-value" id="kToday">—</div></div></div>
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);box-shadow:0 4px 12px -2px rgba(139,92,246,.35)"><span class="msi">calendar_month</span></div>
    <div class="flex-fill"><div class="kpi-label">Admit เดือนนี้</div><div class="kpi-value" id="kMonth">—</div></div></div>
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#a855f7,#8b5cf6);box-shadow:0 4px 12px -2px rgba(168,85,247,.35)"><span class="msi">logout</span></div>
    <div class="flex-fill"><div class="kpi-label">Discharge เดือนนี้</div><div class="kpi-value" id="kDis">—</div></div></div>
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#6d28d9,#5b21b6);box-shadow:0 4px 12px -2px rgba(109,40,217,.35)"><span class="msi">schedule</span></div>
    <div class="flex-fill"><div class="kpi-label">เฉลี่ย LOS (วัน)</div><div class="kpi-value" id="kLos">—</div></div></div>
</div>

<div class="chart-grid">
  <div class="card">
    <div class="card-header"><span class="msi me-2" style="color:#7c3aed">show_chart</span>แนวโน้ม Admission</div>
    <div class="chart-body"><canvas id="chTrend"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header"><span class="msi me-2" style="color:#7c3aed">bar_chart</span>Top Ward</div>
    <div class="chart-body"><canvas id="chWard"></canvas></div>
  </div>
</div>

<!-- Top 4 Wards -->
<div class="dep-status-row" id="topCards">
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
</div>

<div class="card">
  <div class="card-header d-flex align-items-center">
    <span class="msi me-2" style="color:#7c3aed">table_rows</span>
    <span>รายการ Admission</span>
    <span class="ms-auto small text-muted" id="tblSum"></span>
  </div>
  <div class="card-body p-0">
    <div style="overflow-x:auto">
      <table class="table opd-table mb-0">
        <thead><tr>
          <th>HN</th><th>ชื่อ-สกุล</th>
          <th class="text-end">Admissions</th>
          <th>Admit แรก</th><th>Admit ล่าสุด</th>
          <th class="text-end">LOS รวม</th>
          <th>Ward ล่าสุด</th><th>สิทธิ์ล่าสุด</th>
        </tr></thead>
        <tbody id="tbBody"><tr><td colspan="8" class="empty-row"><span class="msi msi-spin">progress_activity</span> Loading...</td></tr></tbody>
      </table>
    </div>
    <div class="d-flex align-items-center gap-2 p-3" style="border-top:1px solid var(--card-border)">
      <button class="btn btn-sm btn-outline-secondary" id="pgP" onclick="page(-1)">← Prev</button>
      <span id="pgL" class="small">Page 1</span>
      <button class="btn btn-sm btn-outline-secondary" id="pgN" onclick="page(1)">Next →</button>
      <select class="form-select form-select-sm ms-auto" style="width:auto" id="pgSz" onchange="loadTable()">
        <option value="10">10</option><option value="25" selected>25</option>
        <option value="50">50</option><option value="100">100</option>
      </select>
    </div>
  </div>
</div>

<script>
const API = '../../api/';
const AR_ON = <?= !empty($refresh['enabled']) ? 'true' : 'false' ?>;
const AR_MS = <?= (int)($refresh['interval'] ?? 300) * 1000 ?>;
let PAGE = 1, CH_TREND, CH_WARD;
let HERO_PREV = null;

function q(extra = {}) {
  const fd = new FormData(document.getElementById('fFilter'));
  const p = new URLSearchParams();
  for (const [k, v] of fd.entries()) if (v) p.append(k, v);
  for (const [k, v] of Object.entries(extra)) p.append(k, v);
  return p.toString();
}
const fmtNum = n => Number(n || 0).toLocaleString();

/* ---- Hero Card (live current census) ---- */
async function loadHero() {
  try {
    const r = await (await fetch(API + 'dashboard_ipd_hero.php')).json();
    if (!r.ok) return;
    const d = r.data;
    const numEl = document.getElementById('heroActive');

    // Flash animation when census changes
    if (HERO_PREV !== null && d.current_census !== HERO_PREV) {
      const cls = d.current_census > HERO_PREV ? 'anim-up' : 'anim-down';
      numEl.classList.remove('anim-up', 'anim-down');
      void numEl.offsetWidth;
      numEl.classList.add(cls);
      numEl.addEventListener('animationend', () => numEl.classList.remove(cls), { once: true });
    }
    HERO_PREV = d.current_census;

    numEl.textContent = d.current_census.toLocaleString('th-TH');
    document.getElementById('heroTotal').textContent = d.admit_today.toLocaleString('th-TH');
    document.getElementById('heroDis').textContent   = d.dis_today.toLocaleString('th-TH');

    // Net today: admit - discharge (positive = more in, negative = more out)
    const net    = d.admit_today - d.dis_today;
    const netEl  = document.getElementById('heroNet');
    netEl.textContent = (net > 0 ? '+' : '') + net.toLocaleString('th-TH');
    netEl.className   = 'ipd-hero-stat-value ' + (net > 0 ? 'net-pos' : net < 0 ? 'net-neg' : 'net-zero');

    // Progress bar: discharge rate today = dis / admit (capped 100%)
    const pct = d.admit_today > 0 ? Math.min(100, d.dis_today / d.admit_today * 100).toFixed(1) : 0;
    document.getElementById('heroBar').style.width = pct + '%';

    const now = new Date();
    document.getElementById('heroTime').textContent =
      'อัพเดต ' + now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' น.';
  } catch (_) { /* retry on next tick */ }
}

async function loadKpi() {
  const r = await (await fetch(API + 'dashboard_ipd_kpi.php?' + q())).json();
  if (!r.ok) return;
  document.getElementById('kToday').textContent = fmtNum(r.data.today);
  document.getElementById('kMonth').textContent = fmtNum(r.data.month);
  document.getElementById('kDis').textContent   = fmtNum(r.data.dis_mo);
  document.getElementById('kLos').textContent   = r.data.avg_los;
}
async function loadTrend() {
  const r = await (await fetch(API + 'dashboard_ipd_chart_trend.php?' + q())).json();
  if (!r.ok) return;
  if (CH_TREND) CH_TREND.destroy();
  CH_TREND = new Chart(document.getElementById('chTrend'), {
    type: 'line',
    data: { labels: r.chart.labels, datasets: [{
      label: 'Admissions', data: r.chart.data,
      borderColor: '#7c3aed', backgroundColor: 'rgba(124,58,237,.12)',
      fill: true, tension: .3 }]},
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
}
async function loadWard() {
  const r = await (await fetch(API + 'dashboard_ipd_chart_ward.php?' + q())).json();
  if (!r.ok) return;
  if (CH_WARD) CH_WARD.destroy();
  CH_WARD = new Chart(document.getElementById('chWard'), {
    type: 'bar',
    data: { labels: r.chart.labels, datasets: [{ label: 'Admissions', data: r.chart.data, backgroundColor: '#7c3aed' }]},
    options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false } } }
  });
}
async function loadTopCards() {
  const box = document.getElementById('topCards');
  try {
    const r = await (await fetch(API + 'dashboard_ipd_top.php?' + q())).json();
    if (!r.ok) throw new Error(r.message);
    ckTopCards.render(box, r.data.rows, {
      kind: 'dept', metric: 'admissions', metricLabel: 'admits',
      subFn: (x) => `${ckTopCards.fmtNumber(x.patients)} คน${x.active > 0 ? ' · 🟢 ' + ckTopCards.fmtNumber(x.active) + ' active' : ''} · <span class="dep-pct">${x.pct}%</span>`,
    });
  } catch (err) {
    box.innerHTML = '<div class="text-danger small text-center py-3" style="grid-column:1/-1">⚠ ' + ckTopCards.esc(err.message) + '</div>';
  }
}

async function loadTable() {
  const perPage = document.getElementById('pgSz').value;
  const r = await (await fetch(API + 'dashboard_ipd_table.php?' + q({ page: PAGE, per_page: perPage }))).json();
  if (!r.ok) return;
  const body = document.getElementById('tbBody');
  body.innerHTML = r.rows.length ? r.rows.map(x => {
    const active = Number(x.active_admits) || 0;
    const rowCls = active > 0 ? 'row-warn green' : '';
    const statusBadge = active > 0
      ? `<span class="badge-warn green" title="ยังไม่ Discharge (${active})"><span class="msi">radio_button_checked</span>CURRENT</span>`
      : `<span class="badge-status blue" title="Discharge แล้ว"><span class="msi">check_circle</span>DISCHARGE</span>`;
    const admitBadge = `<span class="badge bg-primary">${Number(x.admissions).toLocaleString()}</span>`;
    return `<tr class="${rowCls}">
      <td>${e(x.hn)}</td><td>${e(x.ptname)}</td>
      <td class="text-end">${admitBadge}</td>
      <td>${e(x.first_admit)}</td><td>${e(x.last_admit)}</td>
      <td class="text-end">${x.total_los !== null ? Number(x.total_los).toFixed(1) : '-'}</td>
      <td>${e(x.latest_ward || '-')}${statusBadge}</td>
      <td>${e(x.latest_pttype || '-')}</td>
    </tr>`;
  }).join('') : '<tr><td colspan="8" class="empty-row">ไม่มีข้อมูล</td></tr>';
  const start = (r.page - 1) * r.per_page + 1;
  document.getElementById('tblSum').textContent = r.total ? `${start}-${Math.min(r.page * r.per_page, r.total)} / ${fmtNum(r.total)}` : '0';
  document.getElementById('pgL').textContent = `Page ${r.page} / ${r.pages || 1}`;
  document.getElementById('pgP').disabled = r.page <= 1;
  document.getElementById('pgN').disabled = r.page >= r.pages;
}
function page(d) { PAGE = Math.max(1, PAGE + d); loadTable(); }
function reloadAll() { PAGE = 1; loadHero(); loadKpi(); loadTrend(); loadWard(); loadTopCards(); loadTable(); }
function e(s) {
  if (s && String(s).startsWith('<span')) return s;
  return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function doExport(format) {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = API + 'dashboard_ipd_export.php';
  form.target = '_blank';
  const fd = new FormData(document.getElementById('fFilter'));
  for (const [k, v] of fd.entries()) if (v) {
    const i = document.createElement('input');
    i.type = 'hidden'; i.name = k; i.value = v; form.appendChild(i);
  }
  const fmt = document.createElement('input');
  fmt.type = 'hidden'; fmt.name = 'format'; fmt.value = format; form.appendChild(fmt);
  document.body.appendChild(form); form.submit(); form.remove();
}

reloadAll();
// Hero card refreshes every 60s regardless of AR setting — always live
setInterval(loadHero, 60000);
if (AR_ON && AR_MS >= 60000) setInterval(reloadAll, AR_MS);
</script>

<?php require_once __DIR__ . '/../../partials/footer.php'; ?>
