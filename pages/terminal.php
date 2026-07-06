<?php
define('CK_ROOT_PREFIX', '../');
$PAGE_TITLE = 'SQL Terminal';
$PAGE_KEY   = 'terminal';

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_terminal.php';
require_once __DIR__ . '/../includes/reports_db.php';
ck_terminal_require('terminal_login.php');

$EXTRA_HEAD = <<<HTML
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/dracula.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/show-hint.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/sql/sql.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/show-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/sql-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/matchbrackets.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/closebrackets.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/selection/active-line.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/comment/comment.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/search/searchcursor.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sql-formatter@15.4.1/dist/sql-formatter.min.js"></script>
<style>
  .term-layout {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 16px;
    height: calc(100vh - var(--th) - 48px);
    min-height: 560px;
  }
  @media (max-width: 991.98px) {
    .term-layout { grid-template-columns: 1fr; height: auto; }
    .term-sidebar { max-height: 260px; }
  }

  .term-sidebar {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 12px;
    display: flex; flex-direction: column;
    overflow: hidden;
  }
  .term-sidebar-header {
    padding: 10px 12px;
    border-bottom: 1px solid var(--card-border);
    display: flex; align-items: center; gap: 8px;
  }
  .term-sidebar-search { flex: 1; }
  .term-sidebar-search input {
    width: 100%; padding: 6px 10px;
    border-radius: 8px; border: 1px solid var(--border);
    background: var(--input-bg); color: var(--text);
    font-size: .82rem;
  }
  .term-sidebar-body { flex: 1; overflow-y: auto; padding: 8px; }
  .term-schema-label {
    font-size: .68rem; font-weight: 600;
    color: var(--section-lbl);
    letter-spacing: .06em;
    text-transform: uppercase;
    padding: 8px 6px 4px;
  }
  .term-table-item {
    display: flex; align-items: center; gap: 6px;
    padding: 5px 8px; border-radius: 6px;
    cursor: pointer; font-size: .8rem;
    font-family: 'JetBrains Mono', ui-monospace, monospace;
    color: var(--text);
    transition: background .12s;
  }
  .term-table-item:hover { background: var(--blue-50); color: var(--blue); }
  .term-table-item .msi { font-size: .95em; color: var(--muted); }

  .term-main {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 12px;
    display: flex; flex-direction: column;
    overflow: hidden;
    min-height: 0;
  }
  .term-toolbar {
    padding: 10px 12px;
    border-bottom: 1px solid var(--card-border);
    display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
    background: linear-gradient(to bottom, var(--card-bg), var(--th-head-bg));
  }
  .term-toolbar .btn { font-size: .82rem; padding: 5px 12px; }
  .term-toolbar .btn .msi { font-size: 1.05em; margin-right: 4px; }
  .toolbar-divider {
    width: 1px; align-self: stretch;
    background: var(--border);
    margin: 4px 4px;
  }
  .schema-status {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px; border-radius: 999px;
    font-size: .72rem; color: var(--muted);
    background: var(--nav-ic-bg); border: 1px solid var(--border);
    white-space: nowrap;
  }
  .schema-status.ready {
    color: #166534; background: #dcfce7; border-color: #86efac;
  }
  html[data-theme="dark"] .schema-status.ready {
    color: #86efac; background: rgba(34,197,94,.15); border-color: rgba(34,197,94,.35);
  }
  .schema-status.fail {
    color: #991b1b; background: #fee2e2; border-color: #fca5a5;
  }

  /* ===== CodeMirror hint dropdown (IntelliSense-like) ===== */
  .CodeMirror-hints {
    position: absolute; z-index: 10000;
    max-height: 22em; overflow-y: auto; overflow-x: hidden;
    padding: 6px 0;
    border-radius: 8px;
    box-shadow: 0 12px 32px rgba(0,0,0,.25), 0 2px 6px rgba(0,0,0,.15);
    font-family: 'JetBrains Mono', ui-monospace, monospace;
    font-size: .82rem;
    list-style: none;
    background: var(--card-bg); color: var(--text);
    border: 1px solid var(--border);
    min-width: 200px;
  }
  .CodeMirror-hint {
    padding: 4px 12px 4px 26px;
    cursor: pointer;
    color: var(--text);
    position: relative;
    line-height: 1.4;
  }
  .CodeMirror-hint::before {
    content: 'text_snippet';
    font-family: 'Material Symbols Outlined';
    position: absolute; left: 6px; top: 50%;
    transform: translateY(-50%);
    font-size: 14px;
    color: var(--muted);
    font-variation-settings: 'FILL' 0;
  }
  li.CodeMirror-hint-active {
    background: linear-gradient(135deg, #4f46e5, #7c3aed) !important;
    color: #fff !important;
  }
  li.CodeMirror-hint-active::before { color: #fff; }

  html[data-theme="dark"] .CodeMirror-hints {
    background: #1e293b; color: #f1f5f9;
    border-color: #334155;
    box-shadow: 0 12px 32px rgba(0,0,0,.55);
  }

  .CodeMirror {
    height: 220px;
    font-family: 'JetBrains Mono', ui-monospace, 'Consolas', monospace;
    font-size: .9rem;
    border-bottom: 1px solid var(--card-border);
  }

  .term-result {
    flex: 1; overflow: auto;
    min-height: 0;
    position: relative;
    background: var(--card-bg);
  }
  .term-result-empty {
    display: grid; place-items: center;
    height: 100%; color: var(--muted); font-size: .9rem;
    text-align: center; padding: 40px 20px;
  }
  .term-result-empty .msi { font-size: 3rem; opacity: .35; }

  .term-status {
    padding: 8px 12px;
    border-top: 1px solid var(--card-border);
    display: flex; align-items: center; gap: 12px;
    font-size: .78rem; color: var(--muted);
    flex-wrap: wrap;
  }
  .term-status .pill {
    padding: 2px 8px; border-radius: 999px;
    background: var(--nav-ic-bg); color: var(--text);
    font-weight: 500;
  }

  .term-table-wrap { padding: 0; }
  .term-table-wrap table {
    width: 100%; border-collapse: separate; border-spacing: 0;
    font-size: .82rem;
    font-family: 'JetBrains Mono', ui-monospace, monospace;
  }
  .term-table-wrap thead th {
    position: sticky; top: 0; z-index: 2;
    background: var(--th-head-bg);
    padding: 8px 10px;
    border-bottom: 1px solid var(--border);
    font-weight: 600; text-align: left;
    color: var(--text);
    white-space: nowrap;
  }
  .term-table-wrap tbody td {
    padding: 6px 10px;
    border-bottom: 1px solid var(--border);
    vertical-align: top; color: var(--text);
    max-width: 320px; overflow: hidden;
    text-overflow: ellipsis; white-space: nowrap;
  }
  .term-table-wrap tbody tr:hover td { background: var(--blue-50); }
  .term-table-wrap .null-val { color: #94a3b8; font-style: italic; }

  .term-pager {
    padding: 8px 12px;
    border-top: 1px solid var(--card-border);
    display: flex; align-items: center; gap: 8px;
    font-size: .82rem;
  }
  .term-pager button {
    border: 1px solid var(--border);
    background: var(--card-bg); color: var(--text);
    padding: 4px 12px; border-radius: 8px;
    cursor: pointer;
  }
  .term-pager button:disabled { opacity: .4; cursor: default; }

  .term-history-item {
    padding: 8px 12px;
    border-bottom: 1px solid var(--border);
    cursor: pointer;
    font-family: 'JetBrains Mono', monospace;
    font-size: .78rem;
    white-space: pre; overflow: hidden; text-overflow: ellipsis;
  }
  .term-history-item:hover { background: var(--blue-50); color: var(--blue); }

  .term-modal-body { max-height: 60vh; overflow-y: auto; padding: 0; }

  html[data-theme="dark"] .CodeMirror,
  html[data-theme="dark"] .CodeMirror-gutters {
    background: #0f172a !important;
  }
</style>
HTML;

require_once __DIR__ . '/../partials/header.php';
?>

<div class="page-header">
  <h1><span class="msi me-2" style="color:#4f46e5">terminal</span>SQL Terminal</h1>
  <div class="d-flex gap-2 align-items-center">
    <span class="small text-muted">Session · 4h</span>
    <a href="terminal_logout.php" class="btn btn-outline-secondary btn-sm">
      <span class="msi">logout</span> ออก
    </a>
  </div>
</div>

<div class="term-layout">

  <!-- ============ Sidebar: Tables ============ -->
  <aside class="term-sidebar">
    <div class="term-sidebar-header">
      <span class="msi" style="color:#1d4ed8">table</span>
      <div class="term-sidebar-search">
        <input type="search" id="termTblSearch" placeholder="ค้นหา table..." autocomplete="off">
      </div>
      <button class="btn btn-sm btn-link p-1" onclick="ckLoadTables(true)" title="Reload"
              style="line-height:1"><span class="msi">refresh</span></button>
    </div>
    <div class="term-sidebar-body" id="termTblList">
      <div class="text-center text-muted p-3 small">
        <span class="msi msi-spin">progress_activity</span> กำลังโหลด...
      </div>
    </div>
  </aside>

  <!-- ============ Main: Editor + Result ============ -->
  <div class="term-main">

    <div class="term-toolbar">
      <button class="btn btn-primary" id="btnRun" onclick="ckRun()" title="รัน query (F5 / Ctrl+Enter)">
        <span class="msi">play_arrow</span>Run <kbd class="small ms-1">F5</kbd>
      </button>

      <div class="toolbar-divider"></div>

      <button class="btn btn-outline-info" onclick="ckDateRangeOpen()" title="เลือก / แก้ไขช่วงวันที่ในคำสั่ง">
        <span class="msi">date_range</span>Date Range
      </button>
      <button class="btn btn-outline-primary" onclick="ckTemplatesOpen()" title="แทรก query สำเร็จรูป">
        <span class="msi">library_books</span>Templates
      </button>
      <button class="btn btn-outline-secondary" onclick="ckHistoryOpen()" title="ประวัติ query ล่าสุด">
        <span class="msi">history</span>History
      </button>
      <button class="btn btn-outline-secondary" onclick="ckFormatSql()" title="จัดรูปแบบ SQL ให้อ่านง่าย (Shift+Alt+F)">
        <span class="msi">auto_fix_high</span>Format
      </button>
      <button class="btn btn-outline-secondary" onclick="ckClearEditor()" title="ล้าง editor">
        <span class="msi">delete_sweep</span>Clear
      </button>

      <div class="toolbar-divider"></div>

      <button class="btn btn-outline-warning" onclick="ckSaveAsReportOpen()" title="บันทึกเป็น Report สำเร็จรูป">
        <span class="msi">bookmark_add</span>Save as Report
      </button>

      <div class="toolbar-divider"></div>

      <span class="schema-status" id="schemaStatus" title="สถานะ IntelliSense">
        <span class="msi msi-spin">progress_activity</span>
        <span>โหลด schema...</span>
      </span>

      <div class="dropdown ms-auto">
        <button class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown"
                id="btnExport" disabled>
          <span class="msi">download</span>Export
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="#" onclick="ckExport('xlsx'); return false;">
            <span class="msi me-2" style="color:#059669">table_view</span>Excel (.xlsx)
          </a></li>
          <li><a class="dropdown-item" href="#" onclick="ckExport('pdf'); return false;">
            <span class="msi me-2" style="color:#dc2626">picture_as_pdf</span>PDF
          </a></li>
        </ul>
      </div>
    </div>

    <textarea id="editor">SELECT * FROM information_schema.tables LIMIT 10;</textarea>

    <div class="term-result" id="termResult">
      <div class="term-result-empty">
        <div>
          <span class="msi">query_stats</span>
          <div class="mt-2">กด <kbd>F5</kbd> หรือ <b>Run</b> เพื่อรัน query</div>
          <div class="small mt-1">อนุญาต SELECT / WITH / SHOW / EXPLAIN / DESCRIBE</div>
        </div>
      </div>
    </div>

    <div class="term-status" id="termStatus">
      <span>พร้อมใช้งาน</span>
    </div>

    <div class="term-pager d-none" id="termPager">
      <button onclick="ckPage(-1)" id="pgPrev">← Prev</button>
      <span id="pgLabel">Page 1</span>
      <button onclick="ckPage(1)" id="pgNext">Next →</button>
      <span class="ms-auto text-muted small" id="pgTotalLabel"></span>
    </div>

  </div>
</div>

<!-- History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content" style="background:var(--card-bg); color:var(--text)">
      <div class="modal-header">
        <h5 class="modal-title"><span class="msi me-2" style="color:#4f46e5">history</span>Query History</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body term-modal-body" id="historyBody"></div>
      <div class="modal-footer">
        <button class="btn btn-outline-danger btn-sm" onclick="ckHistoryClear()">
          <span class="msi">delete</span>ล้างประวัติ
        </button>
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">ปิด</button>
      </div>
    </div>
  </div>
</div>

<!-- ============ Date Range Modal ============ -->
<div class="modal fade" id="dateRangeModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="background:var(--card-bg); color:var(--text)">
      <div class="modal-header">
        <h5 class="modal-title"><span class="msi me-2" style="color:#0891b2">date_range</span>
          <span id="drTitle">ช่วงวันที่</span>
        </h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">

        <div id="drDetected" class="alert alert-info d-none">
          <span class="msi me-1">info</span>
          <b>พบ BETWEEN ในคำสั่ง:</b> <code id="drDetectedText"></code><br>
          <small class="text-muted">แก้ไขค่าด้านล่าง แล้วกด <b>Update</b> เพื่อแทนที่</small>
        </div>

        <div class="mb-3">
          <label class="form-label small text-muted mb-1">Quick preset</label>
          <div class="d-flex flex-wrap gap-1" id="datePresets">
            <button class="btn btn-sm btn-outline-secondary" data-preset="today">วันนี้</button>
            <button class="btn btn-sm btn-outline-secondary" data-preset="yesterday">เมื่อวาน</button>
            <button class="btn btn-sm btn-outline-secondary" data-preset="7d">7 วันล่าสุด</button>
            <button class="btn btn-sm btn-outline-secondary" data-preset="30d">30 วันล่าสุด</button>
            <button class="btn btn-sm btn-outline-secondary" data-preset="thisMonth">เดือนนี้</button>
            <button class="btn btn-sm btn-outline-secondary" data-preset="lastMonth">เดือนที่แล้ว</button>
            <button class="btn btn-sm btn-outline-secondary" data-preset="thisYear">ปีนี้</button>
            <button class="btn btn-sm btn-outline-secondary" data-preset="lastYear">ปีที่แล้ว</button>
          </div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-md-4">
            <label class="form-label small text-muted mb-1">ชื่อ Column</label>
            <input type="text" class="form-control form-control-sm" id="snpColumn" value="vstdate"
                   placeholder="เช่น vstdate, regdate">
          </div>
          <div class="col-md-4">
            <label class="form-label small text-muted mb-1">
              <span class="msi" style="font-size:.9em">event</span> ตั้งแต่วันที่</label>
            <input type="date" class="form-control form-control-sm" id="snpFrom">
          </div>
          <div class="col-md-4">
            <label class="form-label small text-muted mb-1">
              <span class="msi" style="font-size:.9em">event_available</span> ถึงวันที่</label>
            <input type="date" class="form-control form-control-sm" id="snpTo">
          </div>
        </div>

        <div class="mb-2">
          <label class="form-label small text-muted mb-1">Preview</label>
          <div class="p-2 rounded" style="background:var(--input-bg); border:1px solid var(--border);
               font-family:'JetBrains Mono',monospace; font-size:.85rem; color:var(--text)" id="snpPreview">
            vstdate BETWEEN '2026-06-04' AND '2026-07-03'
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <div class="me-auto small text-muted" id="drSmartHint">
          <span class="msi" style="font-size:1em; color:#0891b2">auto_fix_high</span>
          <span id="drSmartHintText">Smart Insert · จะเลือกบรรทัดเองอัตโนมัติ</span>
        </div>
        <button class="btn btn-primary" id="drApplyBtn" onclick="ckDateRangeApply()">
          <span class="msi">bolt</span> <span id="drApplyLabel">Insert</span>
        </button>
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">ปิด</button>
      </div>
    </div>
  </div>
</div>

<!-- ============ Save as Report Modal ============ -->
<div class="modal fade" id="saveReportModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="background:var(--card-bg); color:var(--text)">
      <div class="modal-header">
        <h5 class="modal-title"><span class="msi me-2" style="color:#7c3aed">bookmark_add</span>บันทึกเป็น Report สำเร็จรูป</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label small">ชื่อ Report *</label>
            <input type="text" class="form-control form-control-sm" id="srTitle" placeholder="เช่น คนไข้ Sepsis ER" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small">หมวด</label>
            <select class="form-select form-select-sm" id="srCategory">
              <?php foreach (ck_report_categories() as $name => $m): ?>
                <option value="<?= ck_e($name) ?>"><?= ck_e($name) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small">คำอธิบาย</label>
            <input type="text" class="form-control form-control-sm" id="srDesc" placeholder="สรุปสั้นๆ ว่า Report นี้แสดงอะไร">
          </div>
          <div class="col-md-6">
            <label class="form-label small">Icon (Material Symbol name)
              <a href="https://fonts.google.com/icons" target="_blank" class="ms-1 small">🔍 หา icon</a>
            </label>
            <div class="input-group input-group-sm">
              <span class="input-group-text" id="srIconPrev"><span class="msi">description</span></span>
              <input type="text" class="form-control" id="srIcon" value="description" placeholder="stethoscope">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label small">Row Limit
              <small class="text-muted">(0 = ไม่จำกัด)</small>
            </label>
            <input type="number" class="form-control form-control-sm" id="srLimit" value="10000" min="0" max="1000000">
          </div>
          <div class="col-12">
            <label class="form-label small">SQL (จาก editor)
              <small class="text-muted">— ใช้ <code>{FROM}</code> และ <code>{TO}</code> เพื่อให้ User เลือกช่วงวันที่ได้</small>
            </label>
            <pre class="p-2 rounded" style="background:var(--input-bg); border:1px solid var(--border);
                 font-family:'JetBrains Mono',monospace; font-size:.8rem; color:var(--text);
                 max-height:180px; overflow:auto; margin:0" id="srSqlPreview"></pre>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <div class="me-auto small" id="srDateBadge"></div>
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">ยกเลิก</button>
        <button class="btn btn-primary" onclick="ckSaveAsReportSubmit()">
          <span class="msi">save</span> บันทึก Report
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ============ Templates Modal ============ -->
<div class="modal fade" id="templatesModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content" style="background:var(--card-bg); color:var(--text)">
      <div class="modal-header">
        <h5 class="modal-title"><span class="msi me-2" style="color:#4f46e5">library_books</span>Query Templates</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">

        <div class="list-group" id="snpQueries">
          <a href="#" class="list-group-item list-group-item-action snp-query"
             data-sql="SELECT * FROM ovst&#10;WHERE vstdate = CURRENT_DATE&#10;LIMIT 100;">
            <div class="fw-semibold">OPD วันนี้</div>
            <div class="small text-muted"><code>SELECT * FROM ovst WHERE vstdate = CURRENT_DATE</code></div>
          </a>
          <a href="#" class="list-group-item list-group-item-action snp-query"
             data-sql="SELECT o.vstdate, o.hn, p.pname||p.fname||' '||p.lname AS ptname, c.name AS clinic&#10;FROM ovst o&#10;LEFT JOIN patient p ON o.hn = p.hn&#10;LEFT JOIN clinic c ON o.main_dep = c.clinic&#10;WHERE o.vstdate BETWEEN CURRENT_DATE - INTERVAL '7 days' AND CURRENT_DATE&#10;ORDER BY o.vstdate DESC&#10;LIMIT 500;">
            <div class="fw-semibold">OPD 7 วันล่าสุด + ชื่อผู้ป่วย + แผนก</div>
            <div class="small text-muted"><code>JOIN patient, clinic · ORDER BY vstdate DESC</code></div>
          </a>
          <a href="#" class="list-group-item list-group-item-action snp-query"
             data-sql="SELECT c.name AS clinic, COUNT(*) AS visits&#10;FROM ovst o&#10;LEFT JOIN clinic c ON o.main_dep = c.clinic&#10;WHERE o.vstdate BETWEEN CURRENT_DATE - INTERVAL '30 days' AND CURRENT_DATE&#10;GROUP BY c.name&#10;ORDER BY visits DESC&#10;LIMIT 20;">
            <div class="fw-semibold">Top 20 แผนก (30 วันล่าสุด)</div>
            <div class="small text-muted"><code>GROUP BY clinic · COUNT visits</code></div>
          </a>
          <a href="#" class="list-group-item list-group-item-action snp-query"
             data-sql="SELECT pt.name AS pttype, COUNT(*) AS visits&#10;FROM ovst o&#10;LEFT JOIN pttype pt ON o.pttype = pt.pttype&#10;WHERE o.vstdate BETWEEN CURRENT_DATE - INTERVAL '30 days' AND CURRENT_DATE&#10;GROUP BY pt.name&#10;ORDER BY visits DESC;">
            <div class="fw-semibold">สัดส่วนสิทธิ์การรักษา (30 วันล่าสุด)</div>
            <div class="small text-muted"><code>GROUP BY pttype</code></div>
          </a>
          <a href="#" class="list-group-item list-group-item-action snp-query"
             data-sql="SELECT d.name AS drug, SUM(o.qty) AS qty&#10;FROM opitemrece o&#10;LEFT JOIN drugitems d ON o.icode = d.icode&#10;WHERE o.vstdate BETWEEN CURRENT_DATE - INTERVAL '30 days' AND CURRENT_DATE&#10;GROUP BY d.name&#10;ORDER BY qty DESC&#10;LIMIT 30;">
            <div class="fw-semibold">Top 30 ยา (30 วันล่าสุด)</div>
            <div class="small text-muted"><code>SUM(qty) FROM opitemrece</code></div>
          </a>
          <a href="#" class="list-group-item list-group-item-action snp-query"
             data-sql="SELECT i.an, i.hn, w.name AS ward, i.regdate, i.dchdate, a.los&#10;FROM ipt i&#10;LEFT JOIN ward w ON i.ward = w.ward&#10;LEFT JOIN an_stat a ON i.an = a.an&#10;WHERE i.regdate BETWEEN CURRENT_DATE - INTERVAL '30 days' AND CURRENT_DATE&#10;ORDER BY i.regdate DESC;">
            <div class="fw-semibold">IPD Admissions (30 วันล่าสุด)</div>
            <div class="small text-muted"><code>ipt · ward · an_stat</code></div>
          </a>
          <a href="#" class="list-group-item list-group-item-action snp-query"
             data-sql="SELECT DATE_TRUNC('day', vstdate) AS day, SUM(qty * unitprice) AS revenue&#10;FROM opitemrece&#10;WHERE vstdate BETWEEN CURRENT_DATE - INTERVAL '30 days' AND CURRENT_DATE&#10;GROUP BY day&#10;ORDER BY day;">
            <div class="fw-semibold">รายรับรายวัน (30 วันล่าสุด)</div>
            <div class="small text-muted"><code>SUM(qty*unitprice) GROUP BY day</code></div>
          </a>
        </div>

      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">ปิด</button>
      </div>
    </div>
  </div>
</div>

<script>
/* ============ IntelliSense schema ============ */
let SCHEMA_MAP = null;

async function ckLoadSchema() {
  const status = document.getElementById('schemaStatus');
  const cached = sessionStorage.getItem('ckh-schema');
  if (cached) {
    try {
      SCHEMA_MAP = JSON.parse(cached);
      const nTbl = Object.keys(SCHEMA_MAP).length;
      let nCol = 0; for (const k in SCHEMA_MAP) nCol += SCHEMA_MAP[k].length;
      status.classList.add('ready');
      status.innerHTML = '<span class="msi">bolt</span>IntelliSense · ' + nTbl.toLocaleString() + ' tables · cached';
      status.title = nTbl + ' tables, ' + nCol.toLocaleString() + ' columns loaded (session cache)';
      return;
    } catch(e) { sessionStorage.removeItem('ckh-schema'); }
  }
  try {
    const t0 = performance.now();
    const r = await fetch('../api/terminal_schema.php');
    const j = await r.json();
    if (!j.ok) throw new Error(j.message || 'load failed');
    SCHEMA_MAP = j.tables;
    sessionStorage.setItem('ckh-schema', JSON.stringify(j.tables));
    const ms = Math.round(performance.now() - t0);
    status.classList.add('ready');
    status.innerHTML = '<span class="msi">bolt</span>IntelliSense · ' + j.count.toLocaleString() + ' tables · ' + ms + 'ms';
    status.title = j.count + ' tables, ' + j.columns.toLocaleString() + ' columns loaded';
  } catch (e) {
    status.classList.add('fail');
    status.innerHTML = '<span class="msi">error</span>IntelliSense ปิด · ' + e.message;
  }
}

/* ============ CodeMirror editor ============ */
const editor = CodeMirror.fromTextArea(document.getElementById('editor'), {
  mode: 'text/x-sql',
  theme: (localStorage.getItem('ckh-theme') === 'dark') ? 'dracula' : 'default',
  lineNumbers: true,
  matchBrackets: true,
  autoCloseBrackets: true,
  styleActiveLine: true,
  indentWithTabs: false,
  smartIndent: true,
  tabSize: 2,
  hintOptions: {
    completeSingle: false,
    closeCharacters: /[\s()\[\];]/,
  },
  extraKeys: {
    'F5':           function () { ckRun(); },
    'Ctrl-Enter':   function () { ckRun(); },
    'Cmd-Enter':    function () { ckRun(); },
    'Ctrl-/':       'toggleComment',
    'Ctrl-Space':   ckManualHint,
    'Shift-Alt-F':  ckFormatSql,
  }
});

/* IntelliSense hint helpers */
function ckManualHint(cm) {
  if (!SCHEMA_MAP) return CodeMirror.showHint(cm);
  cm.showHint({ hint: CodeMirror.hint.sql, completeSingle: false, tables: SCHEMA_MAP });
}

editor.on('inputRead', function (cm, change) {
  if (!SCHEMA_MAP) return;
  if (cm.state.completionActive) return;
  const t = change.text[0];
  if (!/[\w.]/.test(t)) return;
  const cur = cm.getCursor();
  const tok = cm.getTokenAt(cur);
  if (tok.string.length < 1) return;
  cm.showHint({ hint: CodeMirror.hint.sql, completeSingle: false, tables: SCHEMA_MAP });
});

document.addEventListener('keydown', e => {
  if (e.key === 'F5') { e.preventDefault(); ckRun(); }
});

const themeObserver = new MutationObserver(() => {
  editor.setOption('theme',
    document.documentElement.getAttribute('data-theme') === 'dark' ? 'dracula' : 'default');
});
themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

/* ============ Table sidebar ============ */
let ALL_GROUPS = {};

async function ckLoadTables(force = false) {
  const box = document.getElementById('termTblList');
  box.innerHTML = '<div class="text-center text-muted p-3 small"><span class="msi msi-spin">progress_activity</span> กำลังโหลด...</div>';
  try {
    const r = await fetch('../api/terminal_tables.php');
    const j = await r.json();
    if (!j.ok) { box.innerHTML = '<div class="text-danger p-3 small">' + (j.message || 'โหลดล้มเหลว') + '</div>'; return; }
    ALL_GROUPS = j.groups;
    ckRenderTables('');
  } catch (e) {
    box.innerHTML = '<div class="text-danger p-3 small">' + e.message + '</div>';
  }
}

function ckRenderTables(q) {
  const box = document.getElementById('termTblList');
  const parts = [];
  const needle = q.toLowerCase();
  let shown = 0;
  const LIMIT_PER_SCHEMA = 200;

  for (const [schema, tables] of Object.entries(ALL_GROUPS)) {
    const filtered = needle
      ? tables.filter(t => t.toLowerCase().includes(needle))
      : tables;
    if (!filtered.length) continue;
    parts.push('<div class="term-schema-label">' + schema + ' (' + filtered.length + ')</div>');
    filtered.slice(0, LIMIT_PER_SCHEMA).forEach(t => {
      const full = schema && schema !== 'public' ? `${schema}.${t}` : t;
      parts.push(`<div class="term-table-item" onclick="ckInsertTable('${full.replace(/'/g,"\\'")}')">` +
                 `<span class="msi">table</span><span>${t}</span></div>`);
      shown++;
    });
    if (filtered.length > LIMIT_PER_SCHEMA) {
      parts.push(`<div class="text-muted small px-2 pb-2">... อีก ${filtered.length - LIMIT_PER_SCHEMA} table</div>`);
    }
  }
  box.innerHTML = parts.join('') || '<div class="text-muted p-3 small">ไม่พบ table ที่ตรง</div>';
}

document.getElementById('termTblSearch').addEventListener('input', e => ckRenderTables(e.target.value));

function ckInsertTable(name) {
  editor.setValue(`SELECT * FROM ${name} LIMIT 100;`);
  editor.setCursor({ line: 0, ch: 0 });
  editor.focus();
}

/* ============ Run query ============ */
let LAST_RESULT = null;
let CUR_PAGE = 0;
const PAGE_SIZE = 100;

async function ckRun() {
  const sql = editor.getValue().trim();
  if (!sql) return;

  const btn = document.getElementById('btnRun');
  btn.disabled = true;
  const orig = btn.innerHTML;
  btn.innerHTML = '<span class="msi msi-spin">progress_activity</span>กำลังรัน...';

  document.getElementById('termStatus').innerHTML = '<span class="msi msi-spin">progress_activity</span> กำลังรัน...';

  try {
    const fd = new FormData();
    fd.append('sql', sql);
    const r = await fetch('../api/terminal_run.php', { method: 'POST', body: fd });
    const j = await r.json();

    if (!j.ok) {
      if (j.code === 'AUTH') { location.href = 'terminal_login.php'; return; }
      LAST_RESULT = null;
      ckRenderError(j.message || 'Query failed');
      document.getElementById('btnExport').disabled = true;
      return;
    }

    LAST_RESULT = j;
    ckHistoryAdd(sql);
    CUR_PAGE = 0;
    ckRenderResult();
    document.getElementById('btnExport').disabled = j.row_count === 0;

  } catch (e) {
    ckRenderError(e.message);
  } finally {
    btn.disabled = false;
    btn.innerHTML = orig;
  }
}

function ckRenderError(msg) {
  const box = document.getElementById('termResult');
  box.innerHTML = `<div class="p-3">
    <div class="alert alert-danger mb-0" style="white-space:pre-wrap">
      <span class="msi me-2">error</span>${escapeHtml(msg)}
    </div>
  </div>`;
  document.getElementById('termPager').classList.add('d-none');
  document.getElementById('termStatus').innerHTML = '<span class="text-danger">Error</span>';
}

function ckRenderResult() {
  const r = LAST_RESULT;
  if (!r) return;
  const box = document.getElementById('termResult');

  if (r.row_count === 0) {
    box.innerHTML = `<div class="term-result-empty">
      <div><span class="msi">inbox</span>
        <div class="mt-2">Query สำเร็จ แต่ไม่มีข้อมูล</div>
      </div></div>`;
    document.getElementById('termPager').classList.add('d-none');
    document.getElementById('termStatus').innerHTML =
      `<span class="pill">0 rows</span><span>${r.elapsed_ms} ms</span>`;
    return;
  }

  const start = CUR_PAGE * PAGE_SIZE;
  const slice = r.rows.slice(start, start + PAGE_SIZE);
  const totalPages = Math.max(1, Math.ceil(r.rows.length / PAGE_SIZE));

  let html = '<div class="term-table-wrap"><table><thead><tr>';
  html += '<th>#</th>';
  r.columns.forEach(c => html += `<th>${escapeHtml(c)}</th>`);
  html += '</tr></thead><tbody>';

  slice.forEach((row, i) => {
    html += `<tr><td class="text-muted">${start + i + 1}</td>`;
    r.columns.forEach(c => {
      const v = row[c];
      if (v === null || v === undefined) {
        html += '<td class="null-val">NULL</td>';
      } else {
        html += `<td title="${escapeHtml(String(v))}">${escapeHtml(String(v))}</td>`;
      }
    });
    html += '</tr>';
  });
  html += '</tbody></table></div>';
  box.innerHTML = html;

  const pager = document.getElementById('termPager');
  if (totalPages > 1) {
    pager.classList.remove('d-none');
    document.getElementById('pgPrev').disabled = CUR_PAGE === 0;
    document.getElementById('pgNext').disabled = CUR_PAGE >= totalPages - 1;
    document.getElementById('pgLabel').textContent = `Page ${CUR_PAGE + 1} / ${totalPages}`;
    document.getElementById('pgTotalLabel').textContent =
      `แสดง ${start + 1}-${Math.min(start + PAGE_SIZE, r.rows.length)} จาก ${r.rows.length} rows`;
  } else {
    pager.classList.add('d-none');
  }

  let status = `<span class="pill">${r.row_count} rows</span><span>${r.elapsed_ms} ms</span>`;
  if (r.limit_added) {
    status += `<span class="text-warning"><span class="msi">warning</span> Auto LIMIT ${r.limit_value}</span>`;
  }
  document.getElementById('termStatus').innerHTML = status;
}

function ckPage(delta) {
  if (!LAST_RESULT) return;
  const total = Math.ceil(LAST_RESULT.rows.length / PAGE_SIZE);
  CUR_PAGE = Math.max(0, Math.min(total - 1, CUR_PAGE + delta));
  ckRenderResult();
}

function ckClearEditor() {
  editor.setValue('');
  editor.focus();
}

/* ============ History (localStorage) ============ */
const HIST_KEY = 'ckh-terminal-history';
const HIST_MAX = 20;

function ckHistoryList() {
  try { return JSON.parse(localStorage.getItem(HIST_KEY) || '[]'); }
  catch { return []; }
}
function ckHistoryAdd(sql) {
  const list = ckHistoryList().filter(x => x.sql !== sql);
  list.unshift({ sql, at: Date.now() });
  localStorage.setItem(HIST_KEY, JSON.stringify(list.slice(0, HIST_MAX)));
}
function ckHistoryOpen() {
  const list = ckHistoryList();
  const body = document.getElementById('historyBody');
  if (!list.length) {
    body.innerHTML = '<div class="p-4 text-center text-muted">ยังไม่มีประวัติ</div>';
  } else {
    body.innerHTML = list.map((h, i) => {
      const d = new Date(h.at);
      const ts = d.toLocaleString('th-TH');
      const preview = h.sql.replace(/\s+/g, ' ').substring(0, 120);
      return `<div class="term-history-item" onclick="ckHistoryUse(${i})">
        <div class="small text-muted">${ts}</div>
        <div>${escapeHtml(preview)}${h.sql.length > 120 ? '…' : ''}</div>
      </div>`;
    }).join('');
  }
  new bootstrap.Modal(document.getElementById('historyModal')).show();
}
function ckHistoryUse(i) {
  const list = ckHistoryList();
  if (!list[i]) return;
  editor.setValue(list[i].sql);
  bootstrap.Modal.getInstance(document.getElementById('historyModal')).hide();
  editor.focus();
}
function ckHistoryClear() {
  if (!confirm('ล้างประวัติทั้งหมด?')) return;
  localStorage.removeItem(HIST_KEY);
  ckHistoryOpen();
}

/* ============ Date Range: parse existing BETWEEN + insert/replace ============ */
// Strict: BETWEEN 'YYYY-MM-DD' AND 'YYYY-MM-DD'  → extract exact dates
const BETWEEN_QUOTED_RE = /([\w.]+(?:::\w+)?)\s+BETWEEN\s+'(\d{4}-\d{2}-\d{2})'\s+AND\s+'(\d{4}-\d{2}-\d{2})'/i;
// Loose: BETWEEN <expr> AND <expr>  — matches CURRENT_DATE, INTERVAL, DATE '...', function calls
// Stops at next SQL keyword (AND/OR/GROUP/ORDER/LIMIT/OFFSET/HAVING) or ) ; EOF
const BETWEEN_LOOSE_RE = /([\w.]+(?:::\w+)?)\s+BETWEEN\s+([\s\S]+?)\s+AND\s+([\s\S]+?)(?=\s+(?:AND|OR|GROUP|ORDER|LIMIT|OFFSET|HAVING)\b|\s*[;)]|\s*$)/i;
let DR_DETECTED = null;  // {col, from, to, match, index}

function ckFmtDate(d) {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${dd}`;
}

function ckApplyPreset(preset) {
  const now = new Date();
  const y = now.getFullYear();
  const m = now.getMonth();
  let from, to;
  switch (preset) {
    case 'today':      from = to = new Date(y, m, now.getDate()); break;
    case 'yesterday':  from = to = new Date(y, m, now.getDate() - 1); break;
    case '7d':         to = new Date(y, m, now.getDate()); from = new Date(y, m, now.getDate() - 6); break;
    case '30d':        to = new Date(y, m, now.getDate()); from = new Date(y, m, now.getDate() - 29); break;
    case 'thisMonth':  from = new Date(y, m, 1); to = new Date(y, m, now.getDate()); break;
    case 'lastMonth':  from = new Date(y, m - 1, 1); to = new Date(y, m, 0); break;
    case 'thisYear':   from = new Date(y, 0, 1); to = new Date(y, m, now.getDate()); break;
    case 'lastYear':   from = new Date(y - 1, 0, 1); to = new Date(y - 1, 11, 31); break;
    default: return;
  }
  document.getElementById('snpFrom').value = ckFmtDate(from);
  document.getElementById('snpTo').value   = ckFmtDate(to);
  ckUpdatePreview();
}

function ckUpdatePreview() {
  const col  = (document.getElementById('snpColumn').value || 'vstdate').trim();
  const from = document.getElementById('snpFrom').value;
  const to   = document.getElementById('snpTo').value;
  if (!from || !to) return;
  document.getElementById('snpPreview').textContent =
    `${col} BETWEEN '${from}' AND '${to}'`;
}

function ckDateRangeOpen() {
  const sql = editor.getValue();
  DR_DETECTED = null;

  // Try strict first (quoted YYYY-MM-DD) → pre-fill exact dates.
  // Fallback to loose (CURRENT_DATE / INTERVAL / etc.) → still replace whole clause.
  let m = sql.match(BETWEEN_QUOTED_RE);
  let looseMode = false;
  if (!m) {
    m = sql.match(BETWEEN_LOOSE_RE);
    looseMode = !!m;
  }

  const detectedBox = document.getElementById('drDetected');
  const title = document.getElementById('drTitle');
  const applyLabel = document.getElementById('drApplyLabel');
  const hintText = document.getElementById('drSmartHintText');

  if (m) {
    DR_DETECTED = {
      col:   m[1] || 'vstdate',
      from:  looseMode ? null : m[2],
      to:    looseMode ? null : m[3],
      match: m[0],
      index: m.index,
    };
    detectedBox.classList.remove('d-none');
    document.getElementById('drDetectedText').textContent = m[0];
    title.textContent = looseMode ? 'แก้ไข BETWEEN (พบนิพจน์ SQL)' : 'แก้ไข BETWEEN ที่มีอยู่';
    applyLabel.textContent = 'Update BETWEEN';
    hintText.textContent = 'จะแทนที่ BETWEEN เดิมในบรรทัดที่พบ';
    document.getElementById('snpColumn').value = DR_DETECTED.col;
    if (!looseMode) {
      document.getElementById('snpFrom').value = DR_DETECTED.from;
      document.getElementById('snpTo').value = DR_DETECTED.to;
    } else if (!document.getElementById('snpFrom').value) {
      ckApplyPreset('30d');
    }
  } else {
    detectedBox.classList.add('d-none');
    title.textContent = 'แทรกช่วงวันที่';
    applyLabel.textContent = 'Insert';
    const plan = ckPlanInsert(sql);
    hintText.textContent = plan.mode === 'append_and'
      ? 'จะแทรก AND … ต่อท้าย WHERE (ก่อน ' + plan.stopKeyword + ')'
      : plan.mode === 'new_where'
        ? 'จะแทรก WHERE … ใหม่ ก่อน ' + (plan.stopKeyword || 'ท้าย SQL')
        : 'จะแทรกท้าย SQL';
    if (!document.getElementById('snpFrom').value) ckApplyPreset('30d');
  }
  ckUpdatePreview();
  new bootstrap.Modal(document.getElementById('dateRangeModal')).show();
}

/**
 * Smart Insert planner — figure out WHERE the BETWEEN should go, using SQL
 * structure alone (never editor cursor). Called both on open (to preview hint)
 * and on apply (to actually insert).
 *
 * Returns { mode, insertIndex, stopKeyword }
 *   mode:
 *     'replace'    — DR_DETECTED handles this branch separately
 *     'append_and' — WHERE exists → append " AND <snippet>"
 *     'new_where'  — no WHERE → insert "WHERE <snippet>" before stopKeyword
 *     'append_end' — no FROM/WHERE anchor → append at very end
 */
function ckPlanInsert(sql) {
  // Strip trailing semicolon + whitespace for cleaner insert anchor
  const stripRe = /;\s*$/;
  const stripMatch = sql.match(stripRe);
  const effectiveLen = stripMatch ? stripMatch.index : sql.length;
  const scanText = sql.substring(0, effectiveLen);

  // Anchor: first WHERE (word boundary, case-insensitive)
  const whereMatch = /\bWHERE\b/i.exec(scanText);
  // Stop keywords that end the WHERE clause
  const stopRe = /\b(GROUP\s+BY|ORDER\s+BY|LIMIT|OFFSET|HAVING)\b/i;
  let stopMatch = stopRe.exec(scanText);

  // If WHERE exists, stop only counts if it appears AFTER WHERE
  if (whereMatch && stopMatch && stopMatch.index < whereMatch.index) {
    // Search for stop keyword only after WHERE
    stopRe.lastIndex = whereMatch.index;
    const rest = scanText.substring(whereMatch.index);
    const m2 = stopRe.exec(rest);
    stopMatch = m2 ? { index: whereMatch.index + m2.index, 0: m2[0] } : null;
  }

  const stopIndex = stopMatch ? stopMatch.index : effectiveLen;
  const stopKeyword = stopMatch ? stopMatch[0].toUpperCase() : null;

  // Walk back over whitespace so we insert on the correct line
  let insertIndex = stopIndex;
  while (insertIndex > 0 && /\s/.test(scanText[insertIndex - 1])) insertIndex--;

  if (whereMatch) {
    return { mode: 'append_and', insertIndex, stopIndex, stopKeyword };
  }
  // No WHERE — need FROM to be a valid target
  const fromMatch = /\bFROM\b/i.exec(scanText);
  if (fromMatch) {
    return { mode: 'new_where', insertIndex, stopIndex, stopKeyword };
  }
  return { mode: 'append_end', insertIndex: effectiveLen, stopIndex: effectiveLen, stopKeyword: null };
}

function ckDateRangeApply() {
  const col  = (document.getElementById('snpColumn').value || 'vstdate').trim();
  const from = document.getElementById('snpFrom').value;
  const to   = document.getElementById('snpTo').value;
  if (!from || !to) { alert('กรุณาเลือกช่วงวันที่'); return; }
  const snippet = `${col} BETWEEN '${from}' AND '${to}'`;
  const doc = editor.getDoc();

  if (DR_DETECTED) {
    // Case A: replace in place — preserves indentation and line
    const start = doc.posFromIndex(DR_DETECTED.index);
    const end   = doc.posFromIndex(DR_DETECTED.index + DR_DETECTED.match.length);
    editor.replaceRange(snippet, start, end);
    editor.setCursor(doc.posFromIndex(DR_DETECTED.index + snippet.length));
  } else {
    // Case B/C: smart insert planner. Replace whitespace between anchor and
    // stop keyword with clean formatting — avoids extra blank lines.
    const sql  = editor.getValue();
    const plan = ckPlanInsert(sql);
    const startPos = doc.posFromIndex(plan.insertIndex);
    const endPos   = doc.posFromIndex(plan.stopIndex);
    let text = plan.mode === 'append_and' ? `\n  AND ${snippet}` : `\nWHERE ${snippet}`;
    if (plan.stopKeyword) text += '\n';
    editor.replaceRange(text, startPos, endPos);
    editor.setCursor(doc.posFromIndex(plan.insertIndex + text.length));
  }
  bootstrap.Modal.getInstance(document.getElementById('dateRangeModal')).hide();
  editor.focus();
}

/* ============ Templates ============ */
function ckTemplatesOpen() {
  new bootstrap.Modal(document.getElementById('templatesModal')).show();
}

/* ============ Save as Report ============ */
function ckSaveAsReportOpen() {
  const sql = editor.getValue().trim();
  if (!sql) { alert('กรุณาพิมพ์ SQL ก่อน'); return; }

  document.getElementById('srSqlPreview').textContent = sql;

  const hasFrom = sql.includes('{FROM}');
  const hasTo   = sql.includes('{TO}');
  const badge = document.getElementById('srDateBadge');
  if (hasFrom && hasTo) {
    badge.innerHTML = '<span class="badge bg-success">✓ พบ {FROM} และ {TO} · User จะเลือกวันที่ได้</span>';
  } else {
    badge.innerHTML = '<span class="badge bg-secondary">ⓘ ไม่มี {FROM}/{TO} — Report จะไม่มี date picker</span>';
  }

  document.getElementById('srIcon').addEventListener('input', function () {
    document.getElementById('srIconPrev').innerHTML = '<span class="msi">' + this.value + '</span>';
  }, { once: false });

  new bootstrap.Modal(document.getElementById('saveReportModal')).show();
}

async function ckSaveAsReportSubmit() {
  const title    = document.getElementById('srTitle').value.trim();
  const category = document.getElementById('srCategory').value;
  const desc     = document.getElementById('srDesc').value.trim();
  const icon     = document.getElementById('srIcon').value.trim() || 'description';
  const rowLimit = document.getElementById('srLimit').value || 10000;
  const sql      = editor.getValue();

  if (!title) { alert('กรอกชื่อ Report'); return; }

  const fd = new FormData();
  fd.append('title', title);
  fd.append('category', category);
  fd.append('description', desc);
  fd.append('icon', icon);
  fd.append('row_limit', rowLimit);
  fd.append('sql', sql);

  try {
    const r = await fetch('../api/report_save.php', { method: 'POST', body: fd });
    const j = await r.json();
    if (!j.ok) throw new Error(j.message);

    bootstrap.Modal.getInstance(document.getElementById('saveReportModal')).hide();
    Swal.fire({
      icon: 'success', title: 'บันทึกเรียบร้อย!',
      html: 'Report #' + j.id + ' บันทึกแล้ว<br><small class="text-muted">เปิดหน้า Report สำเร็จรูปเพื่อดู</small>',
      showCancelButton: true,
      confirmButtonText: '<span class="msi me-1">library_books</span>เปิดหน้า Report',
      cancelButtonText: 'อยู่หน้านี้ต่อ',
    }).then(res => {
      if (res.isConfirmed) window.location.href = 'reports.php';
    });
  } catch (e) {
    Swal.fire({ icon: 'error', title: 'บันทึกล้มเหลว', text: e.message });
  }
}

/* ============ Format SQL ============ */
function ckFormatSql() {
  const sql = editor.getValue();
  if (!sql.trim()) return;
  try {
    const formatted = window.sqlFormatter.format(sql, {
      language: 'postgresql',
      tabWidth: 2, keywordCase: 'upper', linesBetweenQueries: 2,
    });
    editor.setValue(formatted);
  } catch (e) {
    console.warn('SQL format failed:', e);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('#datePresets button[data-preset]').forEach(b => {
    b.addEventListener('click', () => ckApplyPreset(b.dataset.preset));
  });
  ['snpColumn', 'snpFrom', 'snpTo'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', ckUpdatePreview);
  });
  document.querySelectorAll('.snp-query').forEach(a => {
    a.addEventListener('click', e => {
      e.preventDefault();
      editor.setValue(a.dataset.sql);
      bootstrap.Modal.getInstance(document.getElementById('templatesModal')).hide();
      editor.focus();
    });
  });
});

/* ============ Export ============ */
function ckExport(type) {
  if (!LAST_RESULT || !LAST_RESULT.rows.length) return;
  const sql = editor.getValue();
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = '../api/terminal_export_' + type + '.php';
  form.target = '_blank';
  const f = document.createElement('input');
  f.type = 'hidden'; f.name = 'sql'; f.value = sql;
  form.appendChild(f);
  document.body.appendChild(form);
  form.submit();
  form.remove();
}

/* ============ Helpers ============ */
function escapeHtml(s) {
  return String(s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

/* ============ Edit-existing-report mode ============ */
let EDIT_REPORT = null;
(function () {
  const raw = sessionStorage.getItem('ckh-edit-report');
  if (!raw) return;
  try {
    EDIT_REPORT = JSON.parse(raw);
    sessionStorage.removeItem('ckh-edit-report');
    editor.setValue(EDIT_REPORT.sql || '');
    Swal.fire({
      toast: true, position: 'top-end', icon: 'info',
      title: 'โหมดแก้ไข: #' + EDIT_REPORT.id + ' · ' + EDIT_REPORT.title,
      timer: 3000, showConfirmButton: false,
    });
  } catch (e) {}
})();

/* Prefill Save-as-Report modal when in edit mode */
const _origSaveOpen = ckSaveAsReportOpen;
ckSaveAsReportOpen = function () {
  _origSaveOpen();
  if (!EDIT_REPORT) return;
  document.getElementById('srTitle').value    = EDIT_REPORT.title;
  document.getElementById('srCategory').value = EDIT_REPORT.category;
  document.getElementById('srDesc').value     = EDIT_REPORT.description || '';
  document.getElementById('srIcon').value     = EDIT_REPORT.icon || 'description';
  document.getElementById('srLimit').value    = EDIT_REPORT.row_limit || 10000;
  document.getElementById('srIconPrev').innerHTML = '<span class="msi">' + (EDIT_REPORT.icon || 'description') + '</span>';
};

const _origSaveSubmit = ckSaveAsReportSubmit;
ckSaveAsReportSubmit = async function () {
  if (!EDIT_REPORT) return _origSaveSubmit();
  const title    = document.getElementById('srTitle').value.trim();
  const category = document.getElementById('srCategory').value;
  const desc     = document.getElementById('srDesc').value.trim();
  const icon     = document.getElementById('srIcon').value.trim() || 'description';
  const rowLimit = document.getElementById('srLimit').value || 10000;
  const sql      = editor.getValue();

  const fd = new FormData();
  fd.append('id', EDIT_REPORT.id);
  fd.append('title', title);
  fd.append('category', category);
  fd.append('description', desc);
  fd.append('icon', icon);
  fd.append('row_limit', rowLimit);
  fd.append('sql', sql);

  try {
    const r = await fetch('../api/report_save.php', { method: 'POST', body: fd });
    const j = await r.json();
    if (!j.ok) throw new Error(j.message);
    bootstrap.Modal.getInstance(document.getElementById('saveReportModal')).hide();
    Swal.fire({
      icon: 'success', title: 'อัพเดทเรียบร้อย!',
      showCancelButton: true,
      confirmButtonText: '<span class="msi me-1">edit_note</span>กลับหน้าจัดการ',
      cancelButtonText: 'อยู่หน้านี้ต่อ',
    }).then(res => {
      if (res.isConfirmed) window.location.href = 'report_admin.php';
    });
  } catch (e) {
    Swal.fire({ icon: 'error', title: 'บันทึกล้มเหลว', text: e.message });
  }
};

/* ============ Init ============ */
ckLoadTables();
ckLoadSchema();
setTimeout(() => editor.focus(), 100);
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
