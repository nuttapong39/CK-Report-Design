<?php
define('CK_ROOT_PREFIX', '../');
$PAGE_TITLE = 'ตั้งค่าระบบ';
$PAGE_KEY   = 'settings';

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';

$DB  = ck_db_config();
$APP = ck_app_config();

require_once __DIR__ . '/../partials/header.php';
?>

<div class="page-header">
  <h1><span class="msi me-2" style="color:#64748b">tune</span>ตั้งค่าระบบ</h1>
</div>

<?php
$DRIVER   = $DB['driver'] ?? 'pgsql';
$DRIVERS  = ck_supported_drivers();
$CHARSETS = [
    'mysql' => ck_charset_options('mysql'),
    'pgsql' => ck_charset_options('pgsql'),
];
$AVAIL    = PDO::getAvailableDrivers();
?>
<!-- ===== 1) Database Connection ===== -->
<div class="card mb-4">
  <div class="card-header d-flex align-items-center gap-2">
    <span class="msi" style="color:#1d4ed8">storage</span>
    <span>Database Connection</span>
    <span class="ms-auto small text-muted" id="dbDriverBadge"><?= ck_e($DRIVERS[$DRIVER] ?? $DRIVER) ?></span>
  </div>
  <div class="card-body">
    <form id="dbForm" class="row g-3" onsubmit="return false">
      <div class="col-md-6">
        <label class="form-label">Driver</label>
        <select class="form-select" name="driver" id="dbDriver" onchange="ckDriverChanged()">
          <?php foreach ($DRIVERS as $val => $label): ?>
            <?php $ok = in_array($val, $AVAIL, true); ?>
            <option value="<?= $val ?>" <?= $DRIVER === $val ? 'selected' : '' ?> <?= $ok ? '' : 'disabled' ?>>
              <?= ck_e($label) ?><?= $ok ? '' : ' — (ยังไม่ได้เปิดใน PHP)' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Charset / Client Encoding</label>
        <select class="form-select" name="charset" id="dbCharset">
          <?php foreach ($CHARSETS[$DRIVER] as $c): ?>
            <option value="<?= $c ?>" <?= strcasecmp($DB['charset'], $c) === 0 ? 'selected' : '' ?>><?= $c ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-8">
        <label class="form-label">Host</label>
        <input type="text" class="form-control" name="host" value="<?= ck_e($DB['host']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Port</label>
        <input type="number" class="form-control" name="port" id="dbPort" value="<?= (int)$DB['port'] ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Database</label>
        <input type="text" class="form-control" name="dbname" value="<?= ck_e($DB['dbname']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Username</label>
        <input type="text" class="form-control" name="user" value="<?= ck_e($DB['user']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Password
          <small class="text-muted">(เว้นว่าง = ใช้รหัสเดิม)</small>
        </label>
        <input type="password" class="form-control" name="pass" placeholder="••••••••" autocomplete="new-password">
      </div>
      <div class="col-12 d-flex flex-wrap gap-2 pt-2">
        <button class="btn btn-outline-primary" type="button" onclick="ckTestDb()">
          <span class="msi me-1">plug_connect</span>Test Connection
        </button>
        <button class="btn btn-primary" type="button" onclick="ckSaveDb()">
          <span class="msi me-1">save</span>บันทึก
        </button>
        <div id="dbTestResult" class="ms-2 align-self-center small"></div>
      </div>
    </form>
  </div>
</div>

<script>
const CK_DRIVER_META = {
  mysql: { label: 'MySQL / MariaDB', port: 3306, charsets: <?= json_encode($CHARSETS['mysql']) ?> },
  pgsql: { label: 'PostgreSQL',      port: 5432, charsets: <?= json_encode($CHARSETS['pgsql']) ?> },
};
const CK_CURRENT_PORT = <?= (int)$DB['port'] ?>;
const CK_CURRENT_CHARSET = <?= json_encode($DB['charset']) ?>;

function ckDriverChanged() {
  const drv = document.getElementById('dbDriver').value;
  const meta = CK_DRIVER_META[drv];
  if (!meta) return;

  document.getElementById('dbDriverBadge').textContent = meta.label;

  const portInput = document.getElementById('dbPort');
  const stdPorts = new Set(Object.values(CK_DRIVER_META).map(m => m.port));
  if (stdPorts.has(+portInput.value)) portInput.value = meta.port;

  const sel = document.getElementById('dbCharset');
  const prev = sel.value;
  sel.innerHTML = '';
  meta.charsets.forEach(c => {
    const opt = document.createElement('option');
    opt.value = c; opt.textContent = c;
    if (c.toLowerCase() === prev.toLowerCase()) opt.selected = true;
    sel.appendChild(opt);
  });
  if (sel.selectedIndex < 0) sel.selectedIndex = 0;
}
</script>

<!-- ===== 2) Hospital / Application ===== -->
<div class="card mb-4">
  <div class="card-header d-flex align-items-center gap-2">
    <span class="msi" style="color:#059669">local_hospital</span>
    <span>ข้อมูลโรงพยาบาล & แอปพลิเคชัน</span>
  </div>
  <div class="card-body">
    <form id="hospitalForm" class="row g-3" enctype="multipart/form-data" onsubmit="return false">
      <input type="hidden" name="section" value="hospital">

      <div class="col-md-6">
        <label class="form-label">ชื่อแอปพลิเคชัน</label>
        <input type="text" class="form-control" name="app_name" value="<?= ck_e($APP['app_name']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">ชื่อโรงพยาบาล (ไทย)</label>
        <input type="text" class="form-control" name="hospital_name_th" value="<?= ck_e($APP['hospital_name_th']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">ชื่อโรงพยาบาล (อังกฤษ)</label>
        <input type="text" class="form-control" name="hospital_name_en" value="<?= ck_e($APP['hospital_name_en']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">โลโก้ <small class="text-muted">(PNG/JPG ≤ 2MB)</small></label>
        <input type="file" class="form-control" name="logo" accept=".png,.jpg,.jpeg,.gif,.webp">
      </div>

      <div class="col-12">
        <label class="form-label small text-muted">โลโก้ปัจจุบัน</label>
        <div class="d-flex align-items-center gap-3 p-3 border rounded"
             style="border-color:var(--border) !important; background:var(--th-head-bg)">
          <img id="logoPreview" src="../<?= ck_e($APP['logo_path']) ?>?v=<?= time() ?>"
               style="width:64px; height:64px; object-fit:contain; border-radius:8px; background:#fff"
               onerror="this.style.display='none'; document.getElementById('logoFallback').style.display='grid'">
          <div id="logoFallback" style="display:none; width:64px; height:64px; border-radius:8px;
               background:linear-gradient(135deg,#1d4ed8,#10b981); color:#fff;
               place-items:center;"><span class="msi msi-2x">insights</span></div>
          <div class="small text-muted"><?= ck_e($APP['logo_path']) ?></div>
        </div>
      </div>

      <div class="col-12 d-flex gap-2 pt-2">
        <button class="btn btn-primary" type="button" onclick="ckSaveApp('hospitalForm')">
          <span class="msi me-1">save</span>บันทึก
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ===== 3) Security ===== -->
<div class="card mb-4">
  <div class="card-header d-flex align-items-center gap-2">
    <span class="msi" style="color:#dc2626">lock</span>
    <span>Security</span>
  </div>
  <div class="card-body">
    <form id="securityForm" class="row g-3" onsubmit="return false">
      <input type="hidden" name="section" value="security">
      <div class="col-md-6">
        <label class="form-label">รหัสผ่าน SQL Terminal
          <small class="text-muted">(ใช้ตอนเข้า SQL Terminal)</small>
        </label>
        <input type="password" class="form-control" name="terminal_password"
               placeholder="••••••••" autocomplete="new-password" minlength="4">
      </div>
      <div class="col-12 d-flex gap-2 pt-2">
        <button class="btn btn-primary" type="button" onclick="ckSaveApp('securityForm')">
          <span class="msi me-1">save</span>บันทึก
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ===== 4) Dashboard ===== -->
<div class="card mb-4">
  <div class="card-header d-flex align-items-center gap-2">
    <span class="msi" style="color:#7c3aed">autorenew</span>
    <span>Dashboard Auto-Refresh</span>
  </div>
  <div class="card-body">
    <form id="dashboardForm" class="row g-3" onsubmit="return false">
      <input type="hidden" name="section" value="dashboard">
      <div class="col-md-4">
        <label class="form-label d-block">สถานะ</label>
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" role="switch"
                 name="auto_refresh_enabled" id="arSwitch"
                 <?= !empty($APP['auto_refresh']['enabled']) ? 'checked' : '' ?>>
          <label class="form-check-label" for="arSwitch">เปิด Auto-Refresh</label>
        </div>
      </div>
      <div class="col-md-4">
        <label class="form-label">ทุกกี่วินาที</label>
        <select class="form-select" name="auto_refresh_interval">
          <?php $cur = (int)($APP['auto_refresh']['interval'] ?? 300);
                $opts = [60 => '1 นาที', 300 => '5 นาที', 600 => '10 นาที', 1800 => '30 นาที']; ?>
          <?php foreach ($opts as $sec => $label): ?>
            <option value="<?= $sec ?>" <?= $cur === $sec ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 d-flex gap-2 pt-2">
        <button class="btn btn-primary" type="button" onclick="ckSaveApp('dashboardForm')">
          <span class="msi me-1">save</span>บันทึก
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ===== 5) MOPH ALERT ===== -->
<div class="card mb-4">
  <div class="card-header d-flex align-items-center gap-2">
    <span class="msi" style="color:#e11d48">notifications_active</span>
    <span>MOPH ALERT (LINE Notification)</span>
    <span class="ms-auto small text-muted">morpromt2f.moph.go.th</span>
  </div>
  <div class="card-body">
    <form id="mophalertForm" class="row g-3" onsubmit="return false">
      <input type="hidden" name="section" value="mophalert">
      <div class="col-12">
        <div class="alert" style="background:rgba(225,29,72,.07);border:1px solid rgba(225,29,72,.25);border-radius:10px;color:var(--text);font-size:.82rem;padding:10px 14px">
          <span class="msi me-1" style="color:#e11d48">info</span>
          ใช้สำหรับส่งแจ้งเตือนไปยัง LINE ผ่านระบบ MOPH ALERT — กรุณากรอก Client Key และ Secret Key จากระบบ
        </div>
      </div>
      <div class="col-12">
        <label class="form-label">URL ฐานระบบ <small class="text-muted">(ใช้สร้าง link ใน LINE และ URL โลโก้)</small></label>
        <input type="url" class="form-control" name="site_url"
               value="<?= ck_e($APP['mophalert']['site_url'] ?? '') ?>"
               placeholder="http://192.168.1.xx/CK-Report_Design">
      </div>
      <div class="col-md-6">
        <label class="form-label">Client Key</label>
        <input type="text" class="form-control" name="client_key"
               value="<?= ck_e($APP['mophalert']['client_key'] ?? '') ?>"
               placeholder="กรอก Client Key" autocomplete="off">
      </div>
      <div class="col-md-6">
        <label class="form-label">Secret Key</label>
        <div class="input-group">
          <input type="password" class="form-control" name="secret_key" id="mophSecretKey"
                 value="<?= ck_e($APP['mophalert']['secret_key'] ?? '') ?>"
                 placeholder="กรอก Secret Key" autocomplete="new-password">
          <button class="btn btn-outline-secondary" type="button"
                  onclick="const i=document.getElementById('mophSecretKey');i.type=i.type==='password'?'text':'password'"
                  title="แสดง/ซ่อน">
            <span class="msi">visibility</span>
          </button>
        </div>
      </div>
      <div class="col-12 d-flex gap-2 pt-2">
        <button class="btn btn-primary" type="button" onclick="ckSaveApp('mophalertForm')">
          <span class="msi me-1">save</span>บันทึก
        </button>
      </div>
    </form>
  </div>
</div>

<script>
const API_BASE = '../api/';

function toast(ok, msg) {
  Swal.fire({
    toast: true, position: 'top-end',
    icon: ok ? 'success' : 'error',
    title: msg,
    showConfirmButton: false, timer: 2500
  });
}

async function ckTestDb() {
  const btn = event.currentTarget;
  const box = document.getElementById('dbTestResult');
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<span class="msi msi-spin me-1">progress_activity</span>กำลังทดสอบ...';
  box.innerHTML = '';

  const fd = new FormData(document.getElementById('dbForm'));
  if (!fd.get('pass')) fd.append('use_saved_password', '1');

  try {
    const r = await fetch(API_BASE + 'settings_test_db.php', { method: 'POST', body: fd });
    const j = await r.json();
    if (j.ok) {
      box.innerHTML = '<span class="text-success"><span class="msi me-1">check_circle</span>เชื่อมต่อสำเร็จ · MySQL ' + (j.version || '?') + '</span>';
    } else {
      box.innerHTML = '<span class="text-danger"><span class="msi me-1">error</span>' + (j.message || 'ล้มเหลว') + '</span>';
    }
  } catch (e) {
    box.innerHTML = '<span class="text-danger">' + e.message + '</span>';
  } finally {
    btn.disabled = false;
    btn.innerHTML = orig;
  }
}

async function ckSaveDb() {
  const btn = event.currentTarget;
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<span class="msi msi-spin me-1">progress_activity</span>บันทึก...';
  try {
    const r = await fetch(API_BASE + 'settings_save_db.php', {
      method: 'POST', body: new FormData(document.getElementById('dbForm'))
    });
    const j = await r.json();
    toast(j.ok, j.message);
    if (j.ok) setTimeout(() => location.reload(), 800);
  } catch (e) {
    toast(false, e.message);
  } finally {
    btn.disabled = false;
    btn.innerHTML = orig;
  }
}

async function ckSaveApp(formId) {
  const btn = event.currentTarget;
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<span class="msi msi-spin me-1">progress_activity</span>บันทึก...';
  try {
    const r = await fetch(API_BASE + 'settings_save_app.php', {
      method: 'POST', body: new FormData(document.getElementById(formId))
    });
    const j = await r.json();
    toast(j.ok, j.message);
    if (j.ok) setTimeout(() => location.reload(), 800);
  } catch (e) {
    toast(false, e.message);
  } finally {
    btn.disabled = false;
    btn.innerHTML = orig;
  }
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
