<?php
define('CK_ROOT_PREFIX', '../../');
$PAGE_TITLE = 'เช็ค AuthenCode';
$PAGE_KEY   = 'authencode';

ob_start(); ?>
<style>
/* ── Alert page color: #e11d48 ── */
:root { --ac: #e11d48; --ac2: #9f1239; --ac-light: #fff1f2; }

/* Hero Card */
.ac-hero {
  background: linear-gradient(135deg, var(--ac) 0%, var(--ac2) 100%);
  border-radius: 16px;
  padding: 24px 28px;
  color: #fff;
  display: flex;
  align-items: center;
  gap: 20px;
  margin-bottom: 1.5rem;
  box-shadow: 0 4px 20px rgba(225,29,72,.30);
}
.ac-hero-ic {
  width: 64px; height: 64px; border-radius: 16px;
  background: rgba(255,255,255,.18);
  display: grid; place-items: center;
  font-size: 2rem; flex-shrink: 0;
}
.ac-hero-body { flex: 1; min-width: 0; }
.ac-hero-title { font-size: .85rem; opacity: .85; margin-bottom: 4px; }
.ac-hero-number { font-size: 2.8rem; font-weight: 800; line-height: 1; }
.ac-hero-sub { font-size: .8rem; opacity: .75; margin-top: 4px; }
.ac-hero-stats {
  display: flex; gap: 24px; flex-shrink: 0;
  text-align: center;
}
.ac-hero-stat-val { font-size: 1.45rem; font-weight: 700; }
.ac-hero-stat-lbl { font-size: .72rem; opacity: .75; }

/* KPI icon overrides (red) */
.kpi-icon.bg-alert { background: linear-gradient(135deg, #f43f5e, #e11d48); }
.kpi-icon.bg-rose   { background: linear-gradient(135deg, #fb7185, #e11d48); }

/* Section header */
.section-hd {
  display: flex; align-items: center; gap: 8px;
  font-size: 1rem; font-weight: 700; color: var(--text);
  margin-bottom: .75rem;
}
.section-hd .msi { color: var(--ac); font-size: 1.2rem; }

/* Table badge */
.badge-pttype {
  display: inline-block;
  padding: 2px 8px; border-radius: 99px;
  font-size: .72rem; font-weight: 600;
  background: var(--ac-light); color: var(--ac);
}

/* Alert settings card */
.alert-settings-card {
  background: var(--card-bg);
  border: 1.5px solid #fecdd3;
  border-radius: 12px;
  padding: 20px 22px;
  box-shadow: var(--card-shadow);
}
html[data-theme="dark"] .alert-settings-card { border-color: rgba(225,29,72,.3); }

.countdown-display {
  font-size: 1.6rem; font-weight: 800; color: var(--ac);
  font-variant-numeric: tabular-nums;
  letter-spacing: .04em;
}
.countdown-label { font-size: .72rem; color: var(--muted); }
.last-sent-info { font-size: .78rem; color: var(--muted); }

.btn-alert-send {
  background: linear-gradient(135deg, #f43f5e, #e11d48);
  border: none; color: #fff;
  padding: 10px 20px; border-radius: 10px;
  font-weight: 600; font-size: .9rem;
  display: flex; align-items: center; gap: 6px;
  cursor: pointer; transition: opacity .15s, transform .1s;
  white-space: nowrap;
}
.btn-alert-send:hover { opacity: .9; }
.btn-alert-send:active { transform: scale(.97); }
.btn-alert-send:disabled { opacity: .55; cursor: not-allowed; }

/* Pagination */
.ck-pager { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.ck-pager button {
  min-width: 32px; height: 32px; padding: 0 8px;
  border-radius: 7px; border: 1px solid var(--border);
  background: var(--card-bg); color: var(--text);
  font-size: .82rem; cursor: pointer; transition: background .15s;
}
.ck-pager button:hover  { background: var(--blue-50); color: var(--blue); border-color: var(--blue); }
.ck-pager button.active { background: var(--ac); color: #fff; border-color: var(--ac); font-weight: 700; }
.ck-pager button:disabled { opacity: .4; cursor: not-allowed; }

/* Skeleton */
.skel { background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
        background-size: 200% 100%; animation: skel-anim 1.4s ease infinite; border-radius: 6px; }
html[data-theme="dark"] .skel { background: linear-gradient(90deg, #1e293b 25%, #334155 50%, #1e293b 75%); background-size: 200% 100%; }
@keyframes skel-anim { 0%{background-position:200% 0} 100%{background-position:-200% 0} }

/* Filter toggle state */
.form-check-input:checked { background-color: var(--ac) !important; border-color: var(--ac) !important; }
</style>
<?php $EXTRA_HEAD = ob_get_clean();
require_once __DIR__ . '/../../partials/header.php'; ?>

<!-- ── Page Header ── -->
<div class="page-header">
  <h1>
    <span class="msi me-2" style="color:var(--ac)">emergency</span>
    เช็ค AuthenCode
  </h1>
  <div class="d-flex gap-2 align-items-center flex-wrap">
    <span class="badge" style="background:var(--ac-light);color:var(--ac);font-size:.78rem;padding:5px 12px;border-radius:99px">
      <span class="msi me-1" style="font-size:.85em">info</span>visit_pttype ที่ยังไม่มี auth_code
    </span>
  </div>
</div>

<!-- ── Hero Card ── -->
<div class="ac-hero" id="acHero">
  <div class="ac-hero-ic"><span class="msi">assignment_late</span></div>
  <div class="ac-hero-body">
    <div class="ac-hero-title">รายการที่ยังไม่มี Auth Code (ในช่วงที่เลือก)</div>
    <div class="ac-hero-number" id="heroTotal">—</div>
    <div class="ac-hero-sub" id="heroSub">กำลังโหลด...</div>
  </div>
  <div class="ac-hero-stats d-none d-md-flex">
    <div>
      <div class="ac-hero-stat-val" id="heroHn">—</div>
      <div class="ac-hero-stat-lbl">ผู้ป่วย (ราย)</div>
    </div>
    <div>
      <div class="ac-hero-stat-val" id="heroToday">—</div>
      <div class="ac-hero-stat-lbl">วันนี้</div>
    </div>
    <div>
      <div class="ac-hero-stat-val" id="heroPct">—</div>
      <div class="ac-hero-stat-lbl">% ของทั้งหมด</div>
    </div>
  </div>
</div>

<!-- ── Filter Bar ── -->
<div class="card mb-4">
  <div class="card-body py-3">
    <div class="row g-2 align-items-end">
      <div class="col-auto">
        <label class="form-label mb-1 small">ตั้งแต่วันที่</label>
        <input type="date" class="form-control form-control-sm" id="fFrom" style="width:140px">
      </div>
      <div class="col-auto">
        <label class="form-label mb-1 small">ถึงวันที่</label>
        <input type="date" class="form-control form-control-sm" id="fTo" style="width:140px">
      </div>
      <div class="col-auto d-flex gap-2">
        <button class="btn btn-sm btn-primary" onclick="acLoad()">
          <span class="msi me-1">search</span>ค้นหา
        </button>
        <button class="btn btn-sm btn-outline-secondary" onclick="acReset()">
          <span class="msi">refresh</span>
        </button>
      </div>
      <div class="col-auto ms-auto">
        <a id="exportBtn" href="#" class="btn btn-sm btn-outline-success" onclick="acExport(event)">
          <span class="msi me-1">download</span>Export CSV
        </a>
      </div>
    </div>
  </div>
</div>

<!-- ── KPI Row ── -->
<div class="row g-3 mb-4" id="kpiRow">
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="kpi-icon bg-alert"><span class="msi">format_list_numbered</span></div>
      <div><p class="kpi-label">รายการทั้งหมด</p><p class="kpi-value" id="kpiTotal"><span class="skel" style="width:60px;height:28px;display:block"></span></p></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="kpi-icon bg-rose"><span class="msi">person_search</span></div>
      <div><p class="kpi-label">ผู้ป่วยไม่ซ้ำ</p><p class="kpi-value" id="kpiHn"><span class="skel" style="width:60px;height:28px;display:block"></span></p></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="kpi-icon" style="background:linear-gradient(135deg,#fb923c,#ea580c)"><span class="msi">today</span></div>
      <div><p class="kpi-label">วันนี้</p><p class="kpi-value" id="kpiToday"><span class="skel" style="width:60px;height:28px;display:block"></span></p></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="kpi-icon" style="background:linear-gradient(135deg,#a78bfa,#7c3aed)"><span class="msi">percent</span></div>
      <div><p class="kpi-label">% รายการที่รอ auth_code</p><p class="kpi-value" id="kpiPct"><span class="skel" style="width:60px;height:28px;display:block"></span></p></div>
    </div>
  </div>
</div>

<!-- ── Table ── -->
<div class="card mb-4">
  <div class="card-header d-flex align-items-center gap-2 flex-wrap">
    <span class="msi" style="color:var(--ac)">table_rows</span>
    <span>รายการข้อมูล visit_pttype ที่ยังไม่มี auth_code</span>
    <span class="ms-auto badge bg-secondary" id="tableTotal" style="font-size:.78rem">—</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th style="width:44px">#</th>
            <th>HN</th>
            <th>ชื่อ-สกุล</th>
            <th>วันที่รับบริการ</th>
            <th>สิทธิ์การรักษา</th>
            <th>pttypeno</th>
            <th>เจ้าหน้าที่</th>
          </tr>
        </thead>
        <tbody id="acTableBody">
          <tr><td colspan="7" class="text-center py-4 text-muted">กำลังโหลด...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card-footer d-flex align-items-center gap-3 flex-wrap py-2 px-3">
    <div class="ck-pager" id="acPager"></div>
    <div class="ms-auto small text-muted" id="acPageInfo"></div>
  </div>
</div>

<!-- ── MOPH ALERT Settings ── -->
<div class="section-hd mt-4">
  <span class="msi">notifications_active</span>
  <span>การแจ้งเตือน MOPH ALERT</span>
</div>

<div class="alert-settings-card mb-4">
  <div class="row g-3 align-items-start">

    <!-- Toggle + Time picker -->
    <div class="col-md-5">
      <div class="mb-3">
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" role="switch"
                 id="alertToggle" onchange="acAlertToggle()">
          <label class="form-check-label fw-semibold" for="alertToggle">
            เปิดแจ้งเตือนอัตโนมัติ
          </label>
        </div>
        <div class="text-muted small mt-1">แจ้งเตือนไปยัง LINE ผ่าน MOPH ALERT ตามเวลาที่กำหนด (วันละ 1 ครั้ง)</div>
      </div>
      <div>
        <label class="form-label small fw-semibold">เวลาที่ต้องการแจ้งเตือน</label>
        <div class="d-flex align-items-center gap-1">
          <select class="form-select form-select-sm" id="alertHour" onchange="acTimeChanged()" style="width:78px">
            <?php for ($h = 0; $h <= 23; $h++): $v = str_pad($h, 2, '0', STR_PAD_LEFT); ?>
              <option value="<?= $v ?>"><?= $v ?></option>
            <?php endfor; ?>
          </select>
          <span class="fw-bold text-muted">.</span>
          <select class="form-select form-select-sm" id="alertMinute" onchange="acTimeChanged()" style="width:78px">
            <?php for ($m = 0; $m <= 59; $m++): $v = str_pad($m, 2, '0', STR_PAD_LEFT); ?>
              <option value="<?= $v ?>"><?= $v ?></option>
            <?php endfor; ?>
          </select>
          <span class="text-muted small ms-1">น.</span>
        </div>
      </div>
    </div>

    <!-- Countdown -->
    <div class="col-md-3 text-center">
      <div class="countdown-label mb-1">ส่งครั้งถัดไป</div>
      <div class="countdown-display" id="cdDisplay">—</div>
      <div class="countdown-label mt-1" id="cdNextLabel" style="font-size:.78rem"></div>
      <div class="last-sent-info mt-2" id="lastSentInfo">ยังไม่เคยส่ง</div>
    </div>

    <!-- Send button -->
    <div class="col-md-4 d-flex flex-column align-items-center justify-content-center gap-3">
      <button class="btn-alert-send" id="sendNowBtn" onclick="acSendNow()">
        <span class="msi">send</span> ส่งแจ้งเตือนตอนนี้
      </button>
      <div class="text-muted small text-center" id="sendResult"></div>
    </div>

  </div>
</div>

<script src="<?= CK_ROOT_PREFIX ?>assets/js/dashboard_topcards.js?v=<?= filemtime(__DIR__.'/../../assets/js/dashboard_topcards.js') ?>"></script>
<script>
const API = '<?= CK_ROOT_PREFIX ?>api/';
let CURRENT_PAGE = 1;
const PER_PAGE   = 25;

/* ── Default date range ── */
(function(){
  const to  = new Date();
  const fr  = new Date(); fr.setDate(fr.getDate() - 29);
  const fmt = d => d.toISOString().slice(0,10);
  document.getElementById('fFrom').value = fmt(fr);
  document.getElementById('fTo').value   = fmt(to);
})();

function acFilters() {
  return new URLSearchParams({
    from: document.getElementById('fFrom').value,
    to:   document.getElementById('fTo').value,
  });
}

/* ── KPI + Hero ── */
async function acLoadKpi() {
  try {
    const r = await fetch(API + 'authencode_kpi.php?' + acFilters());
    const j = await r.json();
    if (!j.ok) return;
    const d = j.data;

    // Hero
    document.getElementById('heroTotal').textContent = Number(d.total_visits).toLocaleString('th-TH');
    document.getElementById('heroHn').textContent    = Number(d.total_hn).toLocaleString('th-TH');
    document.getElementById('heroToday').textContent = Number(d.today).toLocaleString('th-TH');
    document.getElementById('heroPct').textContent   = d.pct_missing + '%';
    document.getElementById('heroSub').textContent   =
      'สิทธิ์มากสุด: ' + d.top_pttype + ' (' + Number(d.top_pttype_n).toLocaleString('th-TH') + ' ครั้ง)';

    // KPI cards
    document.getElementById('kpiTotal').textContent = Number(d.total_visits).toLocaleString('th-TH');
    document.getElementById('kpiHn').textContent    = Number(d.total_hn).toLocaleString('th-TH');
    document.getElementById('kpiToday').textContent = Number(d.today).toLocaleString('th-TH');
    document.getElementById('kpiPct').textContent   = d.pct_missing + '%';
  } catch(e) { console.error(e); }
}

/* ── Table ── */
async function acLoadTable() {
  const body = document.getElementById('acTableBody');
  body.innerHTML = '<tr><td colspan="7" class="text-center py-4"><span class="msi msi-spin">progress_activity</span></td></tr>';

  try {
    const q = acFilters();
    q.set('page', CURRENT_PAGE);
    q.set('per_page', PER_PAGE);
    const r = await fetch(API + 'authencode_table.php?' + q);
    const j = await r.json();
    if (!j.ok) { body.innerHTML = `<tr><td colspan="7" class="text-danger text-center py-3">${j.message}</td></tr>`; return; }

    const d = j.data;
    document.getElementById('tableTotal').textContent = Number(d.total).toLocaleString('th-TH') + ' รายการ';
    document.getElementById('acPageInfo').textContent =
      `หน้า ${d.page} / ${d.pages} (${((d.page-1)*PER_PAGE+1).toLocaleString()}–${Math.min(d.page*PER_PAGE,d.total).toLocaleString()} จาก ${Number(d.total).toLocaleString('th-TH')})`;

    if (!d.rows.length) {
      body.innerHTML = '<tr><td colspan="7" class="text-muted text-center py-4">ไม่มีข้อมูลในช่วงที่เลือก</td></tr>';
      document.getElementById('acPager').innerHTML = '';
      return;
    }

    const offset = (d.page - 1) * PER_PAGE;
    body.innerHTML = d.rows.map((row, i) => `
      <tr>
        <td class="text-muted" style="font-size:.78rem">${offset + i + 1}</td>
        <td><span class="fw-semibold">${esc(row.hn)}</span></td>
        <td>${esc(row.ptname)}</td>
        <td>${esc(row.vstdate)}</td>
        <td><span class="badge-pttype">${esc(row.pttype_name)}</span></td>
        <td class="text-muted" style="font-size:.82rem">${esc(row.pttypeno ?? '—')}</td>
        <td class="text-muted" style="font-size:.82rem">${esc(row.staff ?? '—')}</td>
      </tr>`).join('');

    renderPager(d.page, d.pages);
  } catch(e) {
    body.innerHTML = `<tr><td colspan="7" class="text-danger text-center py-3">${e.message}</td></tr>`;
  }
}

function renderPager(page, pages) {
  const el = document.getElementById('acPager');
  if (pages <= 1) { el.innerHTML = ''; return; }
  const btn = (label, p, active = false, disabled = false) =>
    `<button ${disabled?'disabled':''} class="${active?'active':''}" onclick="acGo(${p})">${label}</button>`;

  let html = btn('‹', page - 1, false, page <= 1);
  const start = Math.max(1, page - 2), end = Math.min(pages, page + 2);
  if (start > 1) { html += btn('1', 1); if (start > 2) html += '<span class="text-muted px-1">…</span>'; }
  for (let p = start; p <= end; p++) html += btn(p, p, p === page);
  if (end < pages) { if (end < pages - 1) html += '<span class="text-muted px-1">…</span>'; html += btn(pages, pages); }
  html += btn('›', page + 1, false, page >= pages);
  el.innerHTML = html;
}

function acGo(p) { CURRENT_PAGE = p; acLoadTable(); }

/* ── Export CSV ── */
function acExport(e) {
  e.preventDefault();
  const q = acFilters();
  q.set('per_page', 5000);
  q.set('page', 1);
  fetch(API + 'authencode_table.php?' + q)
    .then(r => r.json())
    .then(j => {
      if (!j.ok || !j.data.rows.length) { alert('ไม่มีข้อมูล'); return; }
      const rows = j.data.rows;
      const header = ['vn','hn','ชื่อ-สกุล','วันที่รับบริการ','pttype','สิทธิ์','pttypeno','เจ้าหน้าที่'];
      const csv = [header, ...rows.map(r => [r.vn,r.hn,r.ptname,r.vstdate,r.pttype,r.pttype_name,r.pttypeno??'',r.staff??''])
        .map(row => row.map(v => '"'+String(v).replace(/"/g,'""')+'"').join(','))].join('\r\n');
      const blob = new Blob(['﻿'+csv], {type:'text/csv;charset=utf-8'});
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'authencode_missing_' + document.getElementById('fFrom').value + '_' + document.getElementById('fTo').value + '.csv';
      a.click();
    });
}

/* ── Load all ── */
function acLoad() { CURRENT_PAGE = 1; acLoadKpi(); acLoadTable(); }
function acReset() {
  const to = new Date(), fr = new Date(); fr.setDate(fr.getDate() - 29);
  const fmt = d => d.toISOString().slice(0,10);
  document.getElementById('fFrom').value = fmt(fr);
  document.getElementById('fTo').value   = fmt(to);
  acLoad();
}

/* ── HTML escape helper ── */
function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c =>
    ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

/* ────────────────────────────────────────────────────
   SCHEDULED ALERT (browser-based, time-of-day)
   localStorage keys: ckAlertEnabled, ckAlertTime, ckAlertLastSent, ckAlertLastSentDate
──────────────────────────────────────────────────── */
let _cdTimer = null;

function acGetTime() {
  return document.getElementById('alertHour').value + ':' + document.getElementById('alertMinute').value;
}

function acSetTime(timeStr) {
  const [h, m] = (timeStr || '18:00').split(':');
  document.getElementById('alertHour').value   = h.padStart(2,'0');
  document.getElementById('alertMinute').value = m.padStart(2,'0');
}

function acAlertLoadState() {
  const en   = localStorage.getItem('ckAlertEnabled') === '1';
  const time = localStorage.getItem('ckAlertTime') || '18:00';
  document.getElementById('alertToggle').checked = en;
  acSetTime(time);
  acUpdateCountdown();
}

function acAlertToggle() {
  const en = document.getElementById('alertToggle').checked;
  localStorage.setItem('ckAlertEnabled', en ? '1' : '0');
  acUpdateCountdown();
}

function acTimeChanged() {
  const t = acGetTime();
  localStorage.setItem('ckAlertTime', t);
  acUpdateCountdown();
}

function acUpdateCountdown() {
  const en       = localStorage.getItem('ckAlertEnabled') === '1';
  const target   = localStorage.getItem('ckAlertTime') || '18:00';
  const lastTs   = parseInt(localStorage.getItem('ckAlertLastSent') || '0', 10);
  const lastDate = localStorage.getItem('ckAlertLastSentDate') || '';

  /* Last sent info */
  const lastEl = document.getElementById('lastSentInfo');
  lastEl.textContent = lastTs
    ? 'ส่งล่าสุด: ' + new Date(lastTs).toLocaleString('th-TH', {hour:'2-digit', minute:'2-digit', day:'numeric', month:'short', year:'numeric', calendar:'buddhist'})
    : 'ยังไม่เคยส่ง';

  const cdEl    = document.getElementById('cdDisplay');
  const nextEl  = document.getElementById('cdNextLabel');

  if (!en) { cdEl.textContent = '—'; nextEl.textContent = ''; return; }

  const now        = new Date();
  const todayStr   = now.toISOString().slice(0, 10);
  const [hh, mm]   = target.split(':').map(Number);

  /* Build target datetime for today */
  const todayTarget = new Date(now);
  todayTarget.setHours(hh, mm, 0, 0);

  let fireDate;
  let dayLabel;

  if (lastDate === todayStr) {
    /* Already sent today → fire tomorrow */
    fireDate = new Date(todayTarget);
    fireDate.setDate(fireDate.getDate() + 1);
    dayLabel = 'พรุ่งนี้ (ส่งแล้ววันนี้)';
  } else if (todayTarget > now) {
    /* Not yet sent today and time hasn't come */
    fireDate = todayTarget;
    dayLabel = 'วันนี้';
  } else {
    /* Time already passed today, not sent → fire tomorrow */
    fireDate = new Date(todayTarget);
    fireDate.setDate(fireDate.getDate() + 1);
    dayLabel = 'พรุ่งนี้';
  }

  const diff       = fireDate - now;
  const diffH      = Math.floor(diff / 3600000);
  const diffM      = Math.floor((diff % 3600000) / 60000);
  const thaiTime   = target.replace(':', '.') + ' น.';

  cdEl.textContent   = thaiTime;
  nextEl.textContent = dayLabel + ' · อีก ' + diffH + ' ชม. ' + diffM + ' นาที';
}

/* Check every 30 s whether it's time to auto-send */
function acCheckAutoSend() {
  const en       = localStorage.getItem('ckAlertEnabled') === '1';
  if (!en) return;
  const target   = localStorage.getItem('ckAlertTime') || '18:00';
  const lastDate = localStorage.getItem('ckAlertLastSentDate') || '';
  const now      = new Date();
  const todayStr = now.toISOString().slice(0, 10);
  const nowHHMM  = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');

  if (nowHHMM === target && lastDate !== todayStr) {
    localStorage.setItem('ckAlertLastSentDate', todayStr);
    acAutoSend();
  }
}

async function acAutoSend() {
  const en = localStorage.getItem('ckAlertEnabled') === '1';
  if (!en) return;
  await acSendNow(true);
}

async function acSendNow(auto = false) {
  const btn    = document.getElementById('sendNowBtn');
  const result = document.getElementById('sendResult');
  btn.disabled = true;
  btn.innerHTML = '<span class="msi msi-spin">progress_activity</span> กำลังส่ง...';
  result.textContent = '';

  try {
    const r = await fetch(API + 'authencode_notify.php?' + acFilters());
    const j = await r.json();

    if (j.ok) {
      const now = new Date();
      localStorage.setItem('ckAlertLastSent', String(now.getTime()));
      localStorage.setItem('ckAlertLastSentDate', now.toISOString().slice(0, 10));
      result.innerHTML = '<span class="text-success"><span class="msi me-1">check_circle</span>ส่งสำเร็จ · ' +
        Number(j.stats?.visits||0).toLocaleString('th-TH') + ' รายการ, ' +
        Number(j.stats?.hn||0).toLocaleString('th-TH') + ' ราย</span>';
    } else {
      result.innerHTML = '<span class="text-danger"><span class="msi me-1">error</span>' + esc(j.message) + '</span>';
    }

    if (!auto) {
      Swal.fire({
        toast: true, position: 'top-end',
        icon: j.ok ? 'success' : 'error',
        title: j.ok ? 'ส่งแจ้งเตือนสำเร็จ' : j.message,
        showConfirmButton: false, timer: 3000,
      });
    }
  } catch(e) {
    result.innerHTML = '<span class="text-danger">' + e.message + '</span>';
  } finally {
    btn.disabled = false;
    btn.innerHTML = '<span class="msi">send</span> ส่งแจ้งเตือนตอนนี้';
    acUpdateCountdown();
  }
}

/* ── Bootstrap ── */
acLoad();
acAlertLoadState();
/* Update countdown display every minute */
_cdTimer = setInterval(acUpdateCountdown, 60000);
/* Check if it's time to auto-send every 30 seconds */
setInterval(acCheckAutoSend, 30000);
</script>

<?php require_once __DIR__ . '/../../partials/footer.php'; ?>
