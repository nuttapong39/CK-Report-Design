<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_terminal.php';
require_once __DIR__ . '/../includes/report_runner.php';

if (!ck_terminal_authed()) ck_json(['ok' => false, 'code' => 'AUTH'], 401);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) ck_json(['ok' => false, 'message' => 'Missing id'], 400);

$r = ck_report_get($id);
if (!$r) ck_json(['ok' => false, 'message' => 'Not found'], 404);

ck_json(['ok' => true, 'report' => $r]);
