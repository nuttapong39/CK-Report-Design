<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_terminal.php';
require_once __DIR__ . '/../includes/report_runner.php';

if (!ck_terminal_authed()) ck_json(['ok' => false, 'code' => 'AUTH'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') ck_json(['ok' => false, 'message' => 'Method not allowed'], 405);

$ids = $_POST['ids'] ?? [];
if (!is_array($ids)) ck_json(['ok' => false, 'message' => 'ids must be array'], 400);

try {
    ck_report_reorder(array_map('intval', $ids));
    ck_json(['ok' => true]);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
