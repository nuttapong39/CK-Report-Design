<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_terminal.php';
require_once __DIR__ . '/../includes/report_runner.php';

if (!ck_terminal_authed()) ck_json(['ok' => false, 'code' => 'AUTH'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') ck_json(['ok' => false, 'message' => 'Method not allowed'], 405);

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) ck_json(['ok' => false, 'message' => 'Missing id'], 400);

try {
    ck_report_delete($id);
    ck_json(['ok' => true]);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
