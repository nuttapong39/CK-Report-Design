<?php
define('CK_ROOT_PREFIX', '../');
$PAGE_TITLE = 'จัดการ Report';
$PAGE_KEY   = 'report_admin';

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_terminal.php';
require_once __DIR__ . '/../includes/reports_db.php';
ck_terminal_require('terminal_login.php');

$reports = ck_reports_db()->query("SELECT * FROM reports ORDER BY sort_order, id")->fetchAll();
$CATS = ck_report_categories();

$EXTRA_HEAD = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<style>
  .rep-list { display: flex; flex-direction: column; gap: 8px; }
  .rep-item {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 16px;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 12px;
    transition: box-shadow .15s;
  }
  .rep-item:hover { box-shadow: 0 4px 12px rgba(0,0,0,.08); }
  .rep-drag {
    color: var(--muted); cursor: grab; user-select: none;
    padding: 4px; font-size: 1.2em;
  }
  .rep-item.dragging { opacity: .5; }
  .rep-icon {
    width: 40px; height: 40px; border-radius: 10px;
    display: grid; place-items: center;
    color: #fff; font-size: 1.1rem; flex-shrink: 0;
  }
  .rep-info { flex: 1; min-width: 0; }
  .rep-title { font-weight: 600; font-size: .95rem; }
  .rep-desc { font-size: .78rem; color: var(--muted);
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .rep-cat {
    padding: 3px 10px; border-radius: 999px;
    background: var(--nav-ic-bg); font-size: .72rem; font-weight: 500;
  }
  .rep-actions { display: flex; gap: 4px; }
</style>
HTML;

require_once __DIR__ . '/../partials/header.php';
?>

<div class="page-header">
  <h1><span class="msi me-2" style="color:#7c3aed">edit_note</span>จัดการ Report</h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-primary btn-sm" href="reports.php">
      <span class="msi">library_books</span> เปิดหน้า Report
    </a>
    <a class="btn btn-primary btn-sm" href="terminal.php">
      <span class="msi">add</span> เพิ่ม Report ใหม่
    </a>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-3">
    <div class="d-flex align-items-center gap-3 small text-muted">
      <span><span class="msi me-1">info</span>ลากไอคอน <b>⋮⋮</b> เพื่อจัดเรียงลำดับ · แก้ไข = เปิดใน SQL Terminal</span>
      <span class="ms-auto">
        <span class="badge bg-primary"><?= count($reports) ?> reports</span>
      </span>
    </div>
  </div>
</div>

<div class="rep-list" id="repList">
  <?php foreach ($reports as $r):
    $meta = $CATS[$r['category']] ?? ['icon' => 'folder', 'color' => '#64748b'];
  ?>
    <div class="rep-item" data-id="<?= (int)$r['id'] ?>">
      <span class="rep-drag" title="ลากเพื่อเรียงลำดับ"><span class="msi">drag_indicator</span></span>
      <div class="rep-icon" style="background:linear-gradient(135deg, <?= $meta['color'] ?>, #ffffff40)">
        <span class="msi"><?= ck_e($r['icon']) ?></span>
      </div>
      <div class="rep-info">
        <div class="rep-title">#<?= (int)$r['id'] ?> · <?= ck_e($r['title']) ?></div>
        <div class="rep-desc"><?= ck_e($r['description'] ?: '—') ?></div>
      </div>
      <span class="rep-cat"><?= ck_e($r['category']) ?></span>
      <div class="rep-actions">
        <button class="btn btn-outline-secondary btn-sm" onclick="editReport(<?= (int)$r['id'] ?>)" title="แก้ไขใน Terminal">
          <span class="msi">edit</span>
        </button>
        <button class="btn btn-outline-danger btn-sm" onclick="deleteReport(<?= (int)$r['id'] ?>, '<?= ck_e($r['title']) ?>')" title="ลบ">
          <span class="msi">delete</span>
        </button>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if (!$reports): ?>
    <div class="text-center text-muted py-5">
      <span class="msi" style="font-size:3rem; opacity:.3">inbox</span>
      <div class="mt-2">ยังไม่มี Report — เพิ่มจาก SQL Terminal</div>
    </div>
  <?php endif; ?>
</div>

<script>
Sortable.create(document.getElementById('repList'), {
  handle: '.rep-drag',
  animation: 150,
  ghostClass: 'dragging',
  onEnd: async () => {
    const ids = Array.from(document.querySelectorAll('.rep-item')).map(el => el.dataset.id);
    const fd = new FormData();
    ids.forEach(id => fd.append('ids[]', id));
    const r = await fetch('../api/report_reorder.php', { method: 'POST', body: fd });
    const j = await r.json();
    if (!j.ok) Swal.fire({ icon: 'error', title: 'จัดเรียงล้มเหลว', text: j.message });
  }
});

async function editReport(id) {
  const r = await fetch('../api/report_get.php?id=' + id);
  const j = await r.json();
  if (!j.ok) { Swal.fire({ icon: 'error', title: 'โหลดล้มเหลว', text: j.message }); return; }

  sessionStorage.setItem('ckh-edit-report', JSON.stringify(j.report));
  window.location.href = 'terminal.php?edit=' + id;
}

async function deleteReport(id, title) {
  const res = await Swal.fire({
    icon: 'warning',
    title: 'ลบ Report?',
    html: 'ต้องการลบ <b>' + title + '</b> ใช่หรือไม่?<br><small>(ไม่สามารถกู้คืนได้)</small>',
    showCancelButton: true,
    confirmButtonText: 'ลบ', cancelButtonText: 'ยกเลิก',
    confirmButtonColor: '#dc2626',
  });
  if (!res.isConfirmed) return;

  const fd = new FormData(); fd.append('id', id);
  const r = await fetch('../api/report_delete.php', { method: 'POST', body: fd });
  const j = await r.json();
  if (j.ok) location.reload();
  else Swal.fire({ icon: 'error', title: 'ลบล้มเหลว', text: j.message });
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
