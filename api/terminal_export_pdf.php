<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/auth_terminal.php';
require_once __DIR__ . '/../includes/query_guard.php';
require_once __DIR__ . '/../includes/exporter.php';

if (!ck_terminal_authed()) {
    http_response_code(401);
    echo 'ต้อง Login ก่อนใช้งาน SQL Terminal';
    exit;
}

$sql = trim((string)($_POST['sql'] ?? $_GET['sql'] ?? ''));
$check = ck_query_validate($sql);
if (!$check['ok']) {
    http_response_code(400);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h3>Export ล้มเหลว</h3><p>' . ck_e($check['message']) . '</p>';
    exit;
}

try {
    $rows = ck_pdo()->query($check['sql'])->fetchAll();
    $columns = [];
    if ($rows) {
        foreach (array_keys($rows[0]) as $k) {
            $columns[] = ['key' => $k, 'label' => $k, 'align' => 'left'];
        }
    }
    $meta = [
        'title'     => 'SQL Terminal Export',
        'subtitle'  => 'Query · ' . count($rows) . ' rows',
        'landscape' => true,
    ];
    ck_export_pdf('terminal_query', $columns, $rows, $meta);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h3>Export ล้มเหลว</h3><pre>' . ck_e($e->getMessage()) . '</pre>';
}
