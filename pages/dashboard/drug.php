<?php
define('CK_ROOT_PREFIX', '../../');
$PAGE_TITLE = 'ยา / เวชภัณฑ์';
$PAGE_KEY   = 'drug';

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/connection.php';
require_once __DIR__ . '/../../includes/dashboard_opd_queries.php';
$APP = ck_app_config();

$defFrom = date('Y-m-d', strtotime('-29 days'));
$defTo   = date('Y-m-d');
$refresh = $APP['auto_refresh'] ?? ['enabled' => false, 'interval' => 300];

try { $filterOpts = ck_opd_filter_options(ck_pdo()); }
catch (Throwable $e) { $filterOpts = ['clinics' => [], 'pttypes' => []]; }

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
</style>
<script src="../../assets/js/dashboard_topcards.js"></script>
HTML;

require_once __DIR__ . '/../../partials/header.php';
?>

<div class="page-header">
  <h1><span class="msi me-2" style="color:#ea580c">medication</span>ยา / เวชภัณฑ์</h1>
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

<div class="card mb-4">
  <div class="card-body">
    <form id="fFilter" class="filter-bar" onsubmit="reloadAll(); return false;">
      <div class="filter-item"><label>ตั้งแต่</label>
        <input type="date" class="form-control form-control-sm" name="from" value="<?= $defFrom ?>"></div>
      <div class="filter-item"><label>ถึง</label>
        <input type="date" class="form-control form-control-sm" name="to" value="<?= $defTo ?>"></div>
      <div class="filter-item"><label>สิทธิ์</label>
        <select class="form-select form-select-sm" name="pttype">
          <option value="">— ทุกสิทธิ์ —</option>
          <?php foreach ($filterOpts['pttypes'] as $p): ?>
            <option value="<?= ck_e($p['code']) ?>"><?= ck_e($p['name']) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="filter-item" style="flex:0 0 auto"><label>&nbsp;</label>
        <button class="btn btn-primary btn-sm" type="submit"><span class="msi">filter_alt</span> ใช้ตัวกรอง</button></div>
    </form>
  </div>
</div>

<div class="kpi-row">
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#ea580c,#c2410c);box-shadow:0 4px 12px -2px rgba(234,88,12,.35)"><span class="msi">today</span></div>
    <div class="flex-fill"><div class="kpi-label">รายการยาวันนี้</div><div class="kpi-value" id="kToday">—</div></div></div>
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#f97316,#ea580c);box-shadow:0 4px 12px -2px rgba(249,115,22,.35)"><span class="msi">calendar_month</span></div>
    <div class="flex-fill"><div class="kpi-label">รายการเดือนนี้</div><div class="kpi-value" id="kMonth">—</div></div></div>
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#fb923c,#f97316);box-shadow:0 4px 12px -2px rgba(251,146,60,.35)"><span class="msi">payments</span></div>
    <div class="flex-fill"><div class="kpi-label">มูลค่ายา (ช่วงกรอง)</div><div class="kpi-value" id="kAmt">—</div></div></div>
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#9a3412,#7c2d12);box-shadow:0 4px 12px -2px rgba(154,52,18,.35)"><span class="msi">medication</span></div>
    <div class="flex-fill"><div class="kpi-label">ยาที่จ่ายบ่อยสุด</div>
      <div class="kpi-value" id="kTop" style="font-size:1.05rem">—</div></div></div>
</div>

<div class="chart-grid">
  <div class="card">
    <div class="card-header"><span class="msi me-2" style="color:#ea580c">show_chart</span>แนวโน้มการจ่ายยา</div>
    <div class="chart-body"><canvas id="chTrend"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header"><span class="msi me-2" style="color:#ea580c">bar_chart</span>Top 15 ยาที่จ่ายบ่อยสุด</div>
    <div class="chart-body"><canvas id="chTop"></canvas></div>
  </div>
</div>

<!-- Top 4 Drugs -->
<div class="dep-status-row" id="topCards">
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
</div>

<div class="card">
  <div class="card-header d-flex align-items-center">
    <span class="msi me-2" style="color:#ea580c">table_rows</span>
    <span>รายการยา</span>
    <span class="ms-auto small text-muted" id="tblSum"></span>
  </div>
  <div class="card-body p-0">
    <div style="overflow-x:auto">
      <table class="table opd-table mb-0">
        <thead><tr>
          <th>HN</th><th>ชื่อ-สกุล</th><th>ครั้งล่าสุด</th>
          <th class="text-end">รายการ</th><th class="text-end">ชนิดยา</th>
          <th class="text-end">จำนวนรวม</th><th class="text-end">มูลค่ารวม</th>
          <th>สิทธิ์ล่าสุด</th>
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
let PAGE = 1, CH_TREND, CH_TOP;

function q(extra = {}) {
  const fd = new FormData(document.getElementById('fFilter'));
  const p = new URLSearchParams();
  for (const [k, v] of fd.entries()) if (v) p.append(k, v);
  for (const [k, v] of Object.entries(extra)) p.append(k, v);
  return p.toString();
}
const fmtNum = n => Number(n || 0).toLocaleString();
const fmtMoney = n => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });

async function loadKpi() {
  const r = await (await fetch(API + 'dashboard_drug_kpi.php?' + q())).json();
  if (!r.ok) return;
  document.getElementById('kToday').textContent = fmtNum(r.data.today);
  document.getElementById('kMonth').textContent = fmtNum(r.data.month);
  document.getElementById('kAmt').textContent   = '฿ ' + fmtMoney(r.data.range_amt);
  document.getElementById('kTop').textContent   = r.data.top_drug || '-';
  document.getElementById('kTop').title = (r.data.top_drug || '-') + ' (' + fmtNum(r.data.top_qty) + ')';
}
async function loadTrend() {
  const r = await (await fetch(API + 'dashboard_drug_chart_trend.php?' + q())).json();
  if (!r.ok) return;
  const ctx = document.getElementById('chTrend');
  if (CH_TREND) CH_TREND.destroy();
  CH_TREND = new Chart(ctx, {
    type: 'line',
    data: { labels: r.chart.labels, datasets: [{
      label: 'จำนวนรายการ', data: r.chart.data,
      borderColor: '#ea580c', backgroundColor: 'rgba(234,88,12,.12)',
      fill: true, tension: .3
    }]},
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
}
async function loadTop() {
  const r = await (await fetch(API + 'dashboard_drug_chart_top.php?' + q())).json();
  if (!r.ok) return;
  const ctx = document.getElementById('chTop');
  if (CH_TOP) CH_TOP.destroy();
  CH_TOP = new Chart(ctx, {
    type: 'bar',
    data: { labels: r.chart.labels, datasets: [{ label: 'จำนวน', data: r.chart.data, backgroundColor: '#ea580c' }] },
    options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false } } }
  });
}
async function loadTable() {
  const perPage = document.getElementById('pgSz').value;
  const r = await (await fetch(API + 'dashboard_drug_table.php?' + q({ page: PAGE, per_page: perPage }))).json();
  if (!r.ok) return;
  const body = document.getElementById('tbBody');
  body.innerHTML = r.rows.length ? r.rows.map(x => `<tr>
    <td>${e(x.hn)}</td><td>${e(x.ptname)}</td><td>${e(x.last_visit)}</td>
    <td class="text-end"><span class="badge bg-primary">${fmtNum(x.lines)}</span></td>
    <td class="text-end">${fmtNum(x.drug_kinds)}</td>
    <td class="text-end">${fmtNum(x.total_qty)}</td>
    <td class="text-end fw-semibold">${fmtMoney(x.amount)}</td>
    <td>${e(x.latest_pttype || '-')}</td>
  </tr>`).join('') : '<tr><td colspan="8" class="empty-row">ไม่มีข้อมูล</td></tr>';
  const start = (r.page - 1) * r.per_page + 1;
  const end   = Math.min(r.page * r.per_page, r.total);
  document.getElementById('tblSum').textContent = r.total ? `${start}-${end} / ${fmtNum(r.total)}` : '0';
  document.getElementById('pgL').textContent = `Page ${r.page} / ${r.pages || 1}`;
  document.getElementById('pgP').disabled = r.page <= 1;
  document.getElementById('pgN').disabled = r.page >= r.pages;
}
async function loadTopCards() {
  const box = document.getElementById('topCards');
  try {
    const r = await (await fetch(API + 'dashboard_drug_top.php?' + q())).json();
    if (!r.ok) throw new Error(r.message);
    ckTopCards.render(box, r.data.rows, {
      kind: 'drug', metric: 'qty', metricLabel: 'หน่วย',
      subFn: (x) => `${ckTopCards.fmtNumber(x.patients)} คน · ฿ ${ckTopCards.fmtMoney(x.amount)} · <span class="dep-pct">${x.pct}%</span>`,
    });
  } catch (err) {
    box.innerHTML = '<div class="text-danger small text-center py-3" style="grid-column:1/-1">⚠ ' + ckTopCards.esc(err.message) + '</div>';
  }
}
function page(d) { PAGE = Math.max(1, PAGE + d); loadTable(); }
function reloadAll() { PAGE = 1; loadKpi(); loadTrend(); loadTop(); loadTopCards(); loadTable(); }
function e(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

function doExport(format) {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = API + 'dashboard_drug_export.php';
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
if (AR_ON && AR_MS >= 60000) setInterval(reloadAll, AR_MS);
</script>

<?php require_once __DIR__ . '/../../partials/footer.php'; ?>
