<?php
define('CK_ROOT_PREFIX', '../');
$PAGE_TITLE = 'Report สำเร็จรูป';
$PAGE_KEY   = 'reports';

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/reports_db.php';
require_once __DIR__ . '/../includes/date_range.php';

$APP        = ck_app_config();
$CATEGORIES = ck_report_categories();
$PRESETS    = ck_date_range_presets();

$EXTRA_HEAD = <<<HTML
<style>
  /* ===== Filter bar ===== */
  .rep-filter {
    display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 24px;
    align-items: center;
  }
  .rep-filter .cat-chip {
    padding: 6px 14px; border-radius: 999px;
    border: 1px solid var(--border);
    background: var(--card-bg); color: var(--text);
    font-size: .85rem; cursor: pointer;
    display: inline-flex; align-items: center; gap: 6px;
    transition: all .15s;
  }
  .rep-filter .cat-chip:hover { background: var(--blue-50); color: var(--blue); border-color: var(--blue-100); }
  .rep-filter .cat-chip.active {
    background: linear-gradient(135deg, #1d4ed8, #4f46e5);
    color: #fff; border-color: transparent;
    box-shadow: 0 4px 12px rgba(29,78,216,.3);
  }
  .rep-filter .cat-chip.active .msi { color: #fff; }
  .rep-filter .search-box {
    flex: 1; min-width: 200px; max-width: 320px;
    margin-left: auto;
    display: flex; align-items: center; gap: 6px;
    padding: 6px 12px; border-radius: 8px;
    background: var(--input-bg); border: 1px solid var(--border);
  }
  .rep-filter .search-box input {
    flex: 1; border: none; outline: none; background: transparent;
    color: var(--text); font-size: .85rem;
  }
  .rep-filter .search-box .msi { color: var(--muted); font-size: 1.05em; }

  /* ===== Cards ===== */
  .reports-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 18px;
  }
  .report-card {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 16px;
    padding: 20px;
    cursor: pointer;
    position: relative;
    overflow: hidden;
    transition: transform .25s cubic-bezier(.4,0,.2,1), box-shadow .25s;
    box-shadow: 0 1px 3px rgba(0,0,0,.05);
    display: flex; flex-direction: column;
    min-height: 180px;
  }
  .report-card::before {
    content: '';
    position: absolute; top: 0; right: 0;
    width: 120px; height: 120px;
    background: radial-gradient(circle at top right, var(--card-accent), transparent 70%);
    opacity: .12; pointer-events: none;
  }
  .report-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(0,0,0,.12);
  }
  .report-card:hover::before { opacity: .22; }
  .report-card-icon {
    width: 56px; height: 56px; border-radius: 14px;
    display: grid; place-items: center;
    background: linear-gradient(135deg, var(--card-accent), var(--card-accent-2));
    color: #fff; font-size: 1.6rem;
    margin-bottom: 14px;
    box-shadow: 0 4px 12px rgba(0,0,0,.15);
    flex-shrink: 0;
  }
  .report-card-title {
    font-size: 1.02rem; font-weight: 700;
    color: var(--text);
    margin-bottom: 6px;
    line-height: 1.35;
  }
  .report-card-desc {
    font-size: .82rem;
    color: var(--muted);
    line-height: 1.45;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    margin-bottom: 12px;
    flex: 1;
  }
  .report-card-meta {
    display: flex; align-items: center; gap: 8px;
    font-size: .72rem; color: var(--muted);
    padding-top: 10px;
    border-top: 1px dashed var(--border);
    margin-top: auto;
  }
  .report-card-meta .badge-cat {
    padding: 3px 8px; border-radius: 999px;
    background: var(--nav-ic-bg);
    font-weight: 500;
  }
  .report-card-meta .arrow {
    margin-left: auto; color: var(--blue);
    transition: transform .2s;
  }
  .report-card:hover .arrow { transform: translateX(4px); }

  /* Empty state */
  .reports-empty {
    text-align: center; padding: 60px 20px;
    color: var(--muted);
  }
  .reports-empty .msi { font-size: 3rem; opacity: .3; }

  /* ===== Drawer ===== */
  #repDrawerOverlay {
    display: none; position: fixed; inset: 0;
    background: rgba(0,0,0,.5);
    z-index: 1045;
  }
  #repDrawerOverlay.show { display: block; animation: fadeIn .2s; }
  @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

  #repDrawer {
    position: fixed; top: 0; right: 0; bottom: 0;
    width: min(80vw, 1200px);
    background: var(--page-bg);
    z-index: 1046;
    transform: translateX(100%);
    transition: transform .3s cubic-bezier(.4,0,.2,1);
    display: flex; flex-direction: column;
    box-shadow: -12px 0 40px rgba(0,0,0,.2);
  }
  #repDrawer.show { transform: translateX(0); }
  @media (max-width: 991.98px) {
    #repDrawer { width: 100vw; }
  }

  .drawer-header {
    padding: 18px 24px;
    border-bottom: 1px solid var(--border);
    background: var(--card-bg);
    display: flex; align-items: center; gap: 12px;
    flex-shrink: 0;
  }
  .drawer-header .drawer-icon {
    width: 44px; height: 44px; border-radius: 12px;
    display: grid; place-items: center;
    color: #fff; font-size: 1.3rem;
    flex-shrink: 0;
  }
  .drawer-title { font-size: 1.15rem; font-weight: 700; line-height: 1.2; margin: 0; }
  .drawer-subtitle { font-size: .82rem; color: var(--muted); margin: 0; }
  .drawer-close {
    margin-left: auto; width: 36px; height: 36px;
    border-radius: 8px; border: none; background: transparent;
    display: grid; place-items: center; cursor: pointer;
    color: var(--muted);
  }
  .drawer-close:hover { background: var(--nav-ic-bg); color: var(--text); }

  .drawer-toolbar {
    padding: 14px 24px;
    border-bottom: 1px solid var(--border);
    background: var(--card-bg);
    display: flex; flex-direction: column; gap: 12px;
    flex-shrink: 0;
  }
  .drawer-toolbar .preset-row {
    display: flex; flex-wrap: wrap; gap: 6px;
  }
  .drawer-toolbar .preset-btn {
    padding: 5px 14px; border-radius: 8px;
    border: 1px solid var(--border);
    background: var(--card-bg); color: var(--text);
    font-size: .82rem; cursor: pointer;
    display: inline-flex; align-items: center; gap: 5px;
    transition: all .15s;
  }
  .drawer-toolbar .preset-btn .msi { font-size: 1em; }
  .drawer-toolbar .preset-btn:hover { background: var(--blue-50); color: var(--blue); border-color: var(--blue-100); }
  .drawer-toolbar .preset-btn.active {
    background: var(--blue); color: #fff; border-color: var(--blue);
    box-shadow: 0 2px 6px rgba(29,78,216,.3);
  }
  .drawer-toolbar .preset-btn.active .msi { color: #fff; }

  .drawer-toolbar .action-row {
    display: flex; flex-wrap: wrap; gap: 8px; align-items: center;
  }
  .drawer-toolbar .action-row input[type="date"] {
    padding: 5px 10px; border-radius: 8px; border: 1px solid var(--border);
    background: var(--input-bg); color: var(--text); font-size: .85rem;
  }
  .drawer-toolbar .action-row .arrow {
    color: var(--muted); font-weight: 600;
  }

  .drawer-body {
    flex: 1; overflow: auto;
    padding: 0 24px 24px;
  }

  .drawer-meta {
    padding: 10px 0;
    display: flex; align-items: center; gap: 12px;
    font-size: .78rem; color: var(--muted);
    flex-wrap: wrap;
  }
  .drawer-meta .pill {
    padding: 3px 10px; border-radius: 999px;
    background: var(--nav-ic-bg); color: var(--text);
    font-weight: 500;
  }
  .drawer-meta .pill.warn { background: #fef3c7; color: #92400e; }

  .rep-table-wrap {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 12px;
    overflow: auto;
  }
  .rep-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .85rem; }
  .rep-table thead th {
    position: sticky; top: 0; z-index: 2;
    background: var(--th-head-bg);
    padding: 10px 14px; text-align: left;
    font-weight: 600; color: var(--text);
    border-bottom: 1px solid var(--border);
    white-space: nowrap;
  }
  .rep-table tbody td {
    padding: 8px 14px;
    border-bottom: 1px solid var(--border);
    color: var(--text);
    white-space: nowrap;
  }
  .rep-table tbody tr:hover td { background: var(--blue-50); }
  .rep-table .null-val { color: #94a3b8; font-style: italic; }

  .rep-pager {
    padding: 12px 0 4px;
    display: flex; align-items: center; gap: 8px;
    font-size: .82rem;
  }
  .rep-pager button {
    padding: 5px 12px; border-radius: 8px;
    border: 1px solid var(--border); background: var(--card-bg); color: var(--text);
    cursor: pointer; font-size: .82rem;
  }
  .rep-pager button:disabled { opacity: .4; cursor: default; }

  .drawer-empty {
    padding: 60px 20px; text-align: center; color: var(--muted);
  }
  .drawer-empty .msi { font-size: 3rem; opacity: .3; }

  .sql-viewer {
    margin-top: 16px; border-radius: 12px;
    background: #0f172a; color: #e2e8f0;
    padding: 14px 16px; font-family: 'JetBrains Mono', ui-monospace, monospace;
    font-size: .78rem; white-space: pre-wrap; word-break: break-word;
    max-height: 300px; overflow: auto;
  }
</style>
HTML;

require_once __DIR__ . '/../partials/header.php';
?>

<div class="page-header">
  <h1><span class="msi me-2" style="color:#7c3aed">library_books</span>Report สำเร็จรูป</h1>
</div>

<!-- Filter Bar -->
<div class="rep-filter">
  <div class="cat-chip active" data-cat="all">
    <span class="msi">apps</span>
    <span>ทั้งหมด</span>
  </div>
  <?php foreach ($CATEGORIES as $name => $meta): ?>
    <div class="cat-chip" data-cat="<?= ck_e($name) ?>">
      <span class="msi" style="color:<?= $meta['color'] ?>"><?= ck_e($meta['icon']) ?></span>
      <span><?= ck_e($name) ?></span>
    </div>
  <?php endforeach; ?>

  <div class="search-box">
    <span class="msi">search</span>
    <input type="search" id="repSearch" placeholder="ค้นหา report..." autocomplete="off">
  </div>
</div>

<!-- Report Cards Grid -->
<div class="reports-grid" id="reportsGrid">
  <div class="reports-empty col-12">
    <span class="msi msi-spin">progress_activity</span>
    <div class="mt-2">กำลังโหลด reports...</div>
  </div>
</div>

<!-- Drawer -->
<div id="repDrawerOverlay" onclick="closeDrawer()"></div>
<aside id="repDrawer" aria-label="Report Drawer">
  <div class="drawer-header">
    <div class="drawer-icon" id="drIcon"><span class="msi">description</span></div>
    <div style="flex:1; min-width:0">
      <h4 class="drawer-title" id="drTitleTxt">Report</h4>
      <div class="drawer-subtitle" id="drDescTxt"></div>
    </div>
    <button class="drawer-close" onclick="closeDrawer()"><span class="msi">close</span></button>
  </div>

  <div class="drawer-toolbar" id="drToolbar">
    <div class="preset-row" id="drPresets">
      <?php foreach ($PRESETS as $p): ?>
        <button type="button" class="preset-btn" data-preset="<?= $p['key'] ?>">
          <span class="msi"><?= $p['icon'] ?></span><?= ck_e($p['label']) ?>
        </button>
      <?php endforeach; ?>
    </div>
    <div class="action-row">
      <input type="date" id="drFrom">
      <span class="arrow">➜</span>
      <input type="date" id="drTo">
      <button class="btn btn-primary btn-sm" id="drRunBtn" onclick="runReport()">
        <span class="msi">play_arrow</span> Run
      </button>
      <div class="dropdown">
        <button class="btn btn-outline-success btn-sm dropdown-toggle" data-bs-toggle="dropdown" id="drExportBtn" disabled>
          <span class="msi">download</span> Export
        </button>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="#" onclick="exportReport('xlsx'); return false;">
            <span class="msi me-2" style="color:#059669">table_view</span>Excel</a></li>
          <li><a class="dropdown-item" href="#" onclick="exportReport('pdf'); return false;">
            <span class="msi me-2" style="color:#dc2626">picture_as_pdf</span>PDF</a></li>
        </ul>
      </div>
      <button class="btn btn-outline-secondary btn-sm ms-auto" onclick="toggleSql()" id="drSqlBtn">
        <span class="msi">code</span> View SQL
      </button>
    </div>
  </div>

  <div class="drawer-body">
    <div class="drawer-meta d-none" id="drMeta"></div>
    <div id="drContent">
      <div class="drawer-empty">
        <span class="msi">query_stats</span>
        <div class="mt-2">เลือกช่วงวันที่แล้วกด <b>Run</b> เพื่อดูผลลัพธ์</div>
      </div>
    </div>
    <pre class="sql-viewer d-none" id="drSql"></pre>
  </div>
</aside>

<script>
const API = '../api/';
const CATS = <?= json_encode(array_keys($CATEGORIES)) ?>;
const CAT_META = <?= json_encode($CATEGORIES) ?>;

let ALL_REPORTS = [];
let CUR_CAT     = 'all';
let CUR_SEARCH  = '';
let CUR_REPORT  = null;
let CUR_PAGE    = 1;
let CUR_PRESET  = 'month';

function loadReports() {
  const grid = document.getElementById('reportsGrid');
  grid.innerHTML = '<div class="reports-empty col-12"><span class="msi msi-spin">progress_activity</span><div class="mt-2">กำลังโหลด reports...</div></div>';

  fetch(API + 'report_list.php')
    .then(r => r.json())
    .then(j => {
      if (!j.ok) throw new Error(j.message);
      ALL_REPORTS = j.reports;
      renderGrid();
    })
    .catch(e => grid.innerHTML = '<div class="reports-empty text-danger">' + e.message + '</div>');
}

function renderGrid() {
  const grid = document.getElementById('reportsGrid');
  const needle = CUR_SEARCH.trim().toLowerCase();
  const rows = ALL_REPORTS.filter(r => {
    if (CUR_CAT !== 'all' && r.category !== CUR_CAT) return false;
    if (needle && !(r.title.toLowerCase().includes(needle) || (r.description || '').toLowerCase().includes(needle))) return false;
    return true;
  });

  if (!rows.length) {
    grid.innerHTML = '<div class="reports-empty col-12" style="grid-column:1/-1"><span class="msi">inbox</span><div class="mt-2">ไม่พบ Report ที่ตรงกัน</div></div>';
    return;
  }

  grid.innerHTML = rows.map(r => {
    const meta = CAT_META[r.category] || { icon: 'folder', color: '#64748b' };
    const c1 = meta.color;
    const c2 = lighten(meta.color, 15);
    return `<div class="report-card" onclick="openDrawer(${r.id})"
                 style="--card-accent:${c1}; --card-accent-2:${c2}">
      <div class="report-card-icon"><span class="msi">${e(r.icon || meta.icon)}</span></div>
      <div class="report-card-title">${e(r.title)}</div>
      <div class="report-card-desc">${e(r.description || '')}</div>
      <div class="report-card-meta">
        <span class="badge-cat">${e(r.category)}</span>
        ${r.needs_date_range ? '<span title="ต้องเลือกช่วงวันที่"><span class="msi" style="font-size:.9em">event</span> Date</span>' : ''}
        <span class="arrow"><span class="msi">arrow_forward</span></span>
      </div>
    </div>`;
  }).join('');
}

/* ===== Category chip ===== */
document.querySelectorAll('.cat-chip').forEach(el => {
  el.addEventListener('click', () => {
    document.querySelectorAll('.cat-chip').forEach(x => x.classList.remove('active'));
    el.classList.add('active');
    CUR_CAT = el.dataset.cat;
    renderGrid();
  });
});
document.getElementById('repSearch').addEventListener('input', e => {
  CUR_SEARCH = e.target.value;
  renderGrid();
});

/* ===== Drawer ===== */
function openDrawer(id) {
  CUR_REPORT = ALL_REPORTS.find(r => r.id === id);
  if (!CUR_REPORT) return;

  const meta = CAT_META[CUR_REPORT.category] || { icon: 'folder', color: '#64748b' };
  const c1 = meta.color;
  const c2 = lighten(meta.color, 15);
  const iconEl = document.getElementById('drIcon');
  iconEl.style.background = `linear-gradient(135deg, ${c1}, ${c2})`;
  iconEl.innerHTML = '<span class="msi">' + e(CUR_REPORT.icon || meta.icon) + '</span>';

  document.getElementById('drTitleTxt').textContent = CUR_REPORT.title;
  document.getElementById('drDescTxt').textContent = CUR_REPORT.description || '';

  document.getElementById('drToolbar').style.display = CUR_REPORT.needs_date_range ? '' : 'none';

  document.getElementById('drContent').innerHTML = `<div class="drawer-empty">
    <span class="msi">query_stats</span>
    <div class="mt-2">${CUR_REPORT.needs_date_range ? 'เลือกช่วงวันที่แล้วกด <b>Run</b> เพื่อดูผลลัพธ์' : 'กด <b>Run</b> เพื่อรัน Report'}</div>
  </div>`;
  document.getElementById('drMeta').classList.add('d-none');
  document.getElementById('drSql').classList.add('d-none');
  document.getElementById('drExportBtn').disabled = true;
  CUR_PAGE = 1;

  applyPreset(CUR_REPORT.needs_date_range ? 'month' : 'custom');

  document.getElementById('repDrawer').classList.add('show');
  document.getElementById('repDrawerOverlay').classList.add('show');

  if (!CUR_REPORT.needs_date_range) runReport();
}

function closeDrawer() {
  document.getElementById('repDrawer').classList.remove('show');
  document.getElementById('repDrawerOverlay').classList.remove('show');
  CUR_REPORT = null;
}

/* ===== Presets ===== */
document.querySelectorAll('#drPresets .preset-btn').forEach(btn => {
  btn.addEventListener('click', () => applyPreset(btn.dataset.preset));
});
document.getElementById('drFrom').addEventListener('change', () => markCustom());
document.getElementById('drTo').addEventListener('change', () => markCustom());

function markCustom() {
  CUR_PRESET = 'custom';
  document.querySelectorAll('#drPresets .preset-btn').forEach(x => x.classList.remove('active'));
  const btn = document.querySelector('#drPresets .preset-btn[data-preset="custom"]');
  if (btn) btn.classList.add('active');
}

function applyPreset(key) {
  CUR_PRESET = key;
  document.querySelectorAll('#drPresets .preset-btn').forEach(x => x.classList.toggle('active', x.dataset.preset === key));
  const range = computePreset(key);
  document.getElementById('drFrom').value = range.from;
  document.getElementById('drTo').value = range.to;
  if (key !== 'custom' && CUR_REPORT && CUR_REPORT.needs_date_range) runReport();
}

function computePreset(key) {
  const now = new Date();
  const y = now.getFullYear();
  const m = now.getMonth() + 1;
  const d = now.getDate();
  const toISO = dt => dt.toISOString().slice(0, 10);
  let from, to;
  if (key === 'week') {
    to = new Date(y, m - 1, d);
    from = new Date(y, m - 1, d - 6);
  } else if (key === 'month') {
    to = new Date(y, m - 1, d);
    from = new Date(y, m - 1, d - 29);
  } else if (key === 'quarter') {
    const [fyCE, qIdx] = fiscalCurrent(y, m);
    const q = fiscalQuarterDates(fyCE, qIdx);
    from = q.from; to = q.to;
  } else if (key === 'fiscal') {
    const [fyCE] = fiscalCurrent(y, m);
    from = new Date(fyCE - 1, 9, 1);
    to = new Date(fyCE, 8, 30);
  } else {
    to = new Date(y, m - 1, d);
    from = new Date(y, m - 1, d - 29);
  }
  return { from: toISO(from), to: toISO(to) };
}
function fiscalCurrent(y, m) {
  const fyCE = (m >= 10) ? y + 1 : y;
  const qIdx = (m >= 10) ? 1 : (m <= 3 ? 2 : (m <= 6 ? 3 : 4));
  return [fyCE, qIdx];
}
function fiscalQuarterDates(fyCE, q) {
  if (q === 1) return { from: new Date(fyCE - 1, 9, 1),  to: new Date(fyCE - 1, 11, 31) };
  if (q === 2) return { from: new Date(fyCE, 0, 1),       to: new Date(fyCE, 2, 31)     };
  if (q === 3) return { from: new Date(fyCE, 3, 1),       to: new Date(fyCE, 5, 30)     };
  return       { from: new Date(fyCE, 6, 1),               to: new Date(fyCE, 8, 30)     };
}

/* ===== Run report ===== */
async function runReport(page = 1) {
  if (!CUR_REPORT) return;
  CUR_PAGE = page;
  const from = document.getElementById('drFrom').value;
  const to   = document.getElementById('drTo').value;
  if (CUR_REPORT.needs_date_range && (!from || !to)) return;

  const btn = document.getElementById('drRunBtn');
  btn.disabled = true;
  const orig = btn.innerHTML;
  btn.innerHTML = '<span class="msi msi-spin">progress_activity</span> Running...';

  const content = document.getElementById('drContent');
  const meta = document.getElementById('drMeta');
  meta.classList.add('d-none');

  try {
    const p = new URLSearchParams({ id: CUR_REPORT.id, page, per_page: 25 });
    if (from) p.append('from', from);
    if (to)   p.append('to',   to);

    const r = await fetch(API + 'report_run.php?' + p.toString());
    const j = await r.json();
    if (!j.ok) throw new Error(j.message);

    renderResult(j);
    document.getElementById('drExportBtn').disabled = j.total === 0;
    document.getElementById('drSql').textContent = j.sql;
  } catch (e) {
    content.innerHTML = '<div class="alert alert-danger"><span class="msi me-1">error</span>' + e.message + '</div>';
  } finally {
    btn.disabled = false;
    btn.innerHTML = orig;
  }
}

function renderResult(j) {
  const content = document.getElementById('drContent');
  const meta = document.getElementById('drMeta');
  meta.classList.remove('d-none');
  meta.innerHTML = `
    <span class="pill">${j.total.toLocaleString()} rows</span>
    <span>${j.elapsed_ms} ms</span>
    ${j.hit_limit ? '<span class="pill warn">⚠️ ถึง limit ' + j.row_limit + '</span>' : ''}
    <span class="ms-auto">Page ${j.page} / ${j.pages || 1}</span>
  `;

  if (!j.rows.length) {
    content.innerHTML = '<div class="drawer-empty"><span class="msi">inbox</span><div class="mt-2">ไม่มีข้อมูลที่ตรงตามเงื่อนไข</div></div>';
    return;
  }

  let html = '<div class="rep-table-wrap"><table class="rep-table"><thead><tr>';
  j.columns.forEach(c => html += '<th>' + e(c) + '</th>');
  html += '</tr></thead><tbody>';
  j.rows.forEach(row => {
    html += '<tr>';
    j.columns.forEach(c => {
      const v = row[c];
      if (v === null || v === undefined || v === '') html += '<td class="null-val">—</td>';
      else html += '<td>' + e(String(v)) + '</td>';
    });
    html += '</tr>';
  });
  html += '</tbody></table></div>';

  const pager = `<div class="rep-pager">
    <button onclick="runReport(${j.page - 1})" ${j.page <= 1 ? 'disabled' : ''}>← Prev</button>
    <button onclick="runReport(${j.page + 1})" ${j.page >= j.pages ? 'disabled' : ''}>Next →</button>
    <span class="ms-auto text-muted">
      แสดง ${(j.page - 1) * j.per_page + 1}-${Math.min(j.page * j.per_page, j.total)} / ${j.total.toLocaleString()}
    </span>
  </div>`;

  content.innerHTML = html + pager;
}

/* ===== SQL viewer ===== */
function toggleSql() {
  const el = document.getElementById('drSql');
  el.classList.toggle('d-none');
}

/* ===== Export ===== */
function exportReport(format) {
  if (!CUR_REPORT) return;
  const from = document.getElementById('drFrom').value;
  const to   = document.getElementById('drTo').value;
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = API + 'report_export.php';
  form.target = '_blank';
  [['id', CUR_REPORT.id], ['format', format], ['from', from], ['to', to]].forEach(([k, v]) => {
    const i = document.createElement('input');
    i.type = 'hidden'; i.name = k; i.value = v ?? '';
    form.appendChild(i);
  });
  document.body.appendChild(form); form.submit(); form.remove();
}

/* ===== Helpers ===== */
function e(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
function lighten(hex, amt) {
  const n = parseInt(hex.slice(1), 16);
  let r = Math.min(255, ((n >> 16) & 0xff) + amt);
  let g = Math.min(255, ((n >> 8)  & 0xff) + amt);
  let b = Math.min(255, ( n        & 0xff) + amt);
  return '#' + [r,g,b].map(x => x.toString(16).padStart(2, '0')).join('');
}

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeDrawer();
});

loadReports();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
