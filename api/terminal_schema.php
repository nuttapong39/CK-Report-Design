<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/auth_terminal.php';

if (!ck_terminal_authed()) ck_json(['ok' => false, 'code' => 'AUTH'], 401);

$driver = ck_db_config()['driver'] ?? 'mysql';

try {
    if ($driver === 'pgsql') {
        $sql = "SELECT table_name, column_name
                FROM information_schema.columns
                WHERE table_schema = 'public'
                ORDER BY table_name, ordinal_position";
    } else {
        $sql = "SELECT table_name, column_name
                FROM information_schema.columns
                WHERE table_schema = DATABASE()
                ORDER BY table_name, ordinal_position";
    }
    $rows = ck_pdo()->query($sql)->fetchAll();

    $tables = [];
    foreach ($rows as $r) {
        $tables[$r['table_name']][] = $r['column_name'];
    }

    header('Cache-Control: private, max-age=300');
    ck_json([
        'ok'      => true,
        'tables'  => $tables,
        'count'   => count($tables),
        'columns' => count($rows),
        'driver'  => $driver,
    ]);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
