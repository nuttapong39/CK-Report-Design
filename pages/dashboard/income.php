<?php
define('CK_ROOT_PREFIX', '../../');
$PAGE_TITLE = 'รายได้ / การเงิน';
$PAGE_KEY   = 'income';

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/connection.php';
$APP = ck_app_config();
$defFrom = date('Y-m-d', strtotime('-29 days'));
$defTo   = date('Y-m-d');
$refresh = $APP['auto_refresh'] ?? ['enabled' => false, 'interval' => 300];

try {
    $pdo = ck_pdo();
    $pttypes = $pdo->query("SELECT pttype AS code, name FROM pttype
                            WHERE (isuse IS NULL OR isuse='Y') AND name IS NOT NULL
                            ORDER BY name")->fetchAll();
    $incomes = $pdo->query("SELECT income AS code, name FROM income
                            WHERE name IS NOT NULL ORDER BY bill_order NULLS LAST, name")->fetchAll();
} catch (Throwable $e) { $pttypes = $incomes = []; }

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
  <h1><span class="msi me-2" style="color:#0891b2">payments</span>รายได้ / การเงิน</h1>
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
          <?php foreach ($pttypes as $p): ?>
            <option value="<?= ck_e($p['code']) ?>"><?= ck_e($p['name']) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="filter-item"><label>หมวดรายรับ</label>
        <select class="form-select form-select-sm" name="incomeg">
          <option value="">— ทุกหมวด —</option>
          <?php foreach ($incomes as $i): ?>
            <option value="<?= ck_e($i['code']) ?>"><?= ck_e($i['name']) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="filter-item" style="flex:0 0 auto"><label>&nbsp;</label>
        <button class="btn btn-primary btn-sm" type="submit"><span class="msi">filter_alt</span> ใช้ตัวกรอง</button></div>
    </form>
  </div>
</div>

<div class="kpi-row">
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#0891b2,#0e7490);box-shadow:0 4px 12px -2px rgba(8,145,178,.35)"><span class="msi">today</span></div>
    <div class="flex-fill"><div class="kpi-label">รายรับวันนี้</div><div class="kpi-value" id="kToday">—</div></div></div>
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#06b6d4,#0891b2);box-shadow:0 4px 12px -2px rgba(6,182,212,.35)"><span class="msi">calendar_month</span></div>
    <div class="flex-fill"><div class="kpi-label">รายรับเดือนนี้</div><div class="kpi-value" id="kMonth">—</div></div></div>
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#22d3ee,#06b6d4);box-shadow:0 4px 12px -2px rgba(34,211,238,.35)"><span class="msi">trending_up</span></div>
    <div class="flex-fill"><div class="kpi-label">เฉลี่ย/วัน (ช่วงกรอง)</div><div class="kpi-value" id="kAvg">—</div></div></div>
  <div class="kpi-card"><div class="kpi-icon" style="background:linear-gradient(135deg,#155e75,#0e7490);box-shadow:0 4px 12px -2px rgba(21,94,117,.35)"><span class="msi">stacked_bar_chart</span></div>
    <div class="flex-fill"><div class="kpi-label">หมวดสูงสุด</div>
      <div class="kpi-value" id="kTop" style="font-size:1.05rem">—</div></div></div>
</div>

<div class="chart-grid">
  <div class="card">
    <div class="card-header"><span class="msi me-2" style="color:#0891b2">show_chart</span>แนวโน้มรายรับรายวัน</div>
    <div class="chart-body"><canvas id="chTrend"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header"><span class="msi me-2" style="color:#0891b2">bar_chart</span>Top 15 หมวดรายรับ</div>
    <div class="chart-body"><canvas id="chCat"></canvas></div>
  </div>
</div>

<!-- Top 4 Income Categories -->
<div class="dep-status-row" id="topCards">
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
  <div class="dep-card skeleton"><div class="dep-ic">&nbsp;</div><div class="dep-body"><div class="dep-name">&nbsp;</div><div class="dep-meta">&nbsp;</div><div class="dep-value">&nbsp;</div></div></div>
</div>

<div class="card">
  <div class="card-header d-flex align-items-center">
    <span class="msi me-2" style="color:#0891b2">table_rows</span>
    <span>รายการค่ารักษา</span>
    <span class="ms-auto small text-muted" id="tblSum"></span>
  </div>
  <div class="card-body p-0">
    <div style="overflow-x:auto">
      <table class="table opd-table mb-0">
        <thead><tr>
          <th>HN</th><th>ชื่อ-สกุล</th><th>ครั้งล่าสุด</th>
          <th class="text-end">รายการ</th><th class="text-end">หมวด</th>
          <th class="text-end">มูลค่ารวม</th>
          <th>หมวดสูงสุด</th><th>สิทธิ์ล่าสุด</th>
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
let PAGE = 1, CH_TREND, CH_CAT;

function q(extra = {}) {
  const fd = new FormData(document.getElementById('fFilter'));
  const p = new URLSearchParams();
  for (const [k, v] of fd.entries()) if (v) p.append(k, v);
  for (const [k, v] of Object.entries(extra)) p.append(k, v);
  return p.toString();
}
const fmtNum = n => Number(n || 0).toLocaleString();
const fmtMoney = n => '฿ ' + Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });

async function loadKpi() {
  const r = await (await fetch(API + 'dashboard_income_kpi.php?' + q())).json();
  if (!r.ok) return;
  document.getElementById('kToday').textContent = fmtMoney(r.data.today);
  document.getElementById('kMonth').textContent = fmtMoney(r.data.month);
  document.getElementById('kAvg').textContent   = fmtMoney(r.data.avg_per_day);
  document.getElementById('kTop').textContent   = r.data.top_cat || '-';
  document.getElementById('kTop').title = (r.data.top_cat || '-') + ' — ' + fmtMoney(r.data.top_amt);
}
async function loadTrend() {
  const r = await (await fetch(API + 'dashboard_income_chart_trend.php?' + q())).json();
  if (!r.ok) return;
  if (CH_TREND) CH_TREND.destroy();
  CH_TREND = new Chart(document.getElementById('chTrend'), {
    type: 'line',
    data: { labels: r.chart.labels, datasets: [{
      label: 'บาท', data: r.chart.data,
      borderColor: '#0891b2', backgroundColor: 'rgba(8,145,178,.12)',
      fill: true, tension: .3 }]},
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { callback: v => '฿ ' + Number(v).toLocaleString() } } } }
  });
}
async function loadCat() {
  const r = await (await fetch(API + 'dashboard_income_chart_category.php?' + q())).json();
  if (!r.ok) return;
  if (CH_CAT) CH_CAT.destroy();
  CH_CAT = new Chart(document.getElementById('chCat'), {
    type: 'bar',
    data: { labels: r.chart.labels, datasets: [{ label: 'บาท', data: r.chart.data, backgroundColor: '#0891b2' }]},
    options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false } },
      scales: { x: { ticks: { callback: v => '฿' + Number(v).toLocaleString() } } } }
  });
}
async function loadTable() {
  const perPage = document.getElementById('pgSz').value;
  const r = await (await fetch(API + 'dashboard_income_table.php?' + q({ page: PAGE, per_page: perPage }))).json();
  if (!r.ok) return;
  const body = document.getElementById('tbBody');
  body.innerHTML = r.rows.length ? r.rows.map(x => `<tr>
    <td>${e(x.hn)}</td><td>${e(x.ptname)}</td><td>${e(x.last_visit)}</td>
    <td class="text-end"><span class="badge bg-primary">${fmtNum(x.lines)}</span></td>
    <td class="text-end">${fmtNum(x.categories)}</td>
    <td class="text-end fw-semibold">${fmtMoney(x.amount)}</td>
    <td>${e(x.top_income || '-')}</td>
    <td>${e(x.latest_pttype || '-')}</td>
  </tr>`).join('') : '<tr><td colspan="8" class="empty-row">ไม่มีข้อมูล</td></tr>';
  const start = (r.page - 1) * r.per_page + 1;
  document.getElementById('tblSum').textContent = r.total ? `${start}-${Math.min(r.page * r.per_page, r.total)} / ${fmtNum(r.total)}` : '0';
  document.getElementById('pgL').textContent = `Page ${r.page} / ${r.pages || 1}`;
  document.getElementById('pgP').disabled = r.page <= 1;
  document.getElementById('pgN').disabled = r.page >= r.pages;
}
function page(d) { PAGE = Math.max(1, PAGE + d); loadTable(); }
async function loadTopCards() {
  const box = document.getElementById('topCards');
  try {
    const r = await (await fetch(API + 'dashboard_income_top.php?' + q())).json();
    if (!r.ok) throw new Error(r.message);
    ckTopCards.render(box, r.data.rows, {
      kind: 'income', metric: 'amount', metricLabel: 'บาท',
      subFn: (x) => `${ckTopCards.fmtNumber(x.patients)} คน · ${ckTopCards.fmtNumber(x.lines)} รายการ · <span class="dep-pct">${x.pct}%</span>`,
    });
  } catch (err) {
    box.innerHTML = '<div class="text-danger small text-center py-3" style="grid-column:1/-1">⚠ ' + ckTopCards.esc(err.message) + '</div>';
  }
}
function reloadAll() { PAGE = 1; loadKpi(); loadTrend(); loadCat(); loadTopCards(); loadTable(); }
function e(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

function doExport(format) {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = API + 'dashboard_income_export.php';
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
