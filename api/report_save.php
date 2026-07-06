<?php
@ini_set('display_errors', '0');
error_reporting(E_ERROR | E_PARSE);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_terminal.php';
require_once __DIR__ . '/../includes/report_runner.php';

if (!ck_terminal_authed()) {
    ck_json(['ok' => false, 'message' => 'ต้อง Login Dev ก่อน', 'code' => 'AUTH'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ck_json(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$in = $_POST;

$title    = trim($in['title']    ?? '');
$sql      = trim($in['sql']      ?? '');
$category = trim($in['category'] ?? 'อื่นๆ');
$icon     = trim($in['icon']     ?? 'description') ?: 'description';
$desc     = trim($in['description'] ?? '');
$rowLimit = max(0, (int)($in['row_limit'] ?? 10000));
$id       = (int)($in['id'] ?? 0);

if ($title === '' || $sql === '') {
    ck_json(['ok' => false, 'message' => 'กรอกชื่อและ SQL ให้ครบ'], 400);
}
if (!array_key_exists($category, ck_report_categories())) {
    $category = 'อื่นๆ';
}

require_once __DIR__ . '/../includes/query_guard.php';
$testSql = str_replace(['{FROM}','{TO}'], date('Y-m-d'), $sql);
$check = ck_query_validate($testSql);
if (!$check['ok']) {
    ck_json(['ok' => false, 'message' => 'SQL ไม่ผ่านการตรวจสอบ: ' . $check['message']], 400);
}

$data = [
    'title'       => $title,
    'description' => $desc,
    'category'    => $category,
    'icon'        => $icon,
    'sql'         => $sql,
    'row_limit'   => $rowLimit,
];

try {
    if ($id > 0) {
        ck_report_update($id, $data);
        ck_json(['ok' => true, 'id' => $id, 'action' => 'updated']);
    } else {
        $newId = ck_report_create($data);
        ck_json(['ok' => true, 'id' => $newId, 'action' => 'created']);
    }
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
