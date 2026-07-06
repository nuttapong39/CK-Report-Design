<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ck_json(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$in     = $_POST;
$driver = in_array($in['driver'] ?? '', ['mysql','pgsql'], true) ? $in['driver'] : 'mysql';
$def    = ck_driver_defaults($driver);

$cfg = [
    'driver'  => $driver,
    'host'    => trim($in['host']    ?? '127.0.0.1'),
    'port'    => (int)($in['port']   ?? $def['port']),
    'dbname'  => trim($in['dbname']  ?? ''),
    'user'    => trim($in['user']    ?? ''),
    'pass'    => (string)($in['pass'] ?? ''),
    'charset' => trim($in['charset'] ?? $def['charset']),
];

if ($cfg['pass'] === '' && !empty($in['use_saved_password'])) {
    $cfg['pass'] = ck_db_config()['pass'] ?? '';
}

if ($cfg['dbname'] === '' || $cfg['user'] === '') {
    ck_json(['ok' => false, 'message' => 'กรุณากรอก Database และ User'], 400);
}

$available = PDO::getAvailableDrivers();
if (!in_array($driver, $available, true)) {
    ck_json([
        'ok'      => false,
        'message' => "PDO driver '{$driver}' ยังไม่ได้เปิดใน PHP · Available: " . implode(', ', $available),
    ], 400);
}

$result = ck_test_connection($cfg);
ck_json($result);
