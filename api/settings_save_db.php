<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/config_writer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ck_json(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$in      = $_POST;
$current = ck_db_config();

$driver = in_array($in['driver'] ?? '', ['mysql','pgsql'], true)
    ? $in['driver']
    : ($current['driver'] ?? 'mysql');

$cfg = [
    'driver'  => $driver,
    'host'    => trim($in['host']    ?? $current['host']),
    'port'    => (int)($in['port']   ?? $current['port']),
    'dbname'  => trim($in['dbname']  ?? $current['dbname']),
    'user'    => trim($in['user']    ?? $current['user']),
    'pass'    => isset($in['pass']) && $in['pass'] !== '' ? (string)$in['pass'] : $current['pass'],
    'charset' => trim($in['charset'] ?? $current['charset']),
];

if ($cfg['dbname'] === '' || $cfg['user'] === '') {
    ck_json(['ok' => false, 'message' => 'กรุณากรอก Database และ User'], 400);
}

$path = __DIR__ . '/../config/db.php';

try {
    ck_write_config($path, $cfg, 'Database Configuration — HOSxP Connection');
    ck_json(['ok' => true, 'message' => 'บันทึกการตั้งค่าฐานข้อมูลเรียบร้อย']);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => 'บันทึกไม่สำเร็จ: ' . $e->getMessage()], 500);
}
