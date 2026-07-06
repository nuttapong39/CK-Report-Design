<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/auth_terminal.php';

if (!ck_terminal_authed()) {
    ck_json(['ok' => false, 'message' => 'AUTH', 'code' => 'AUTH'], 401);
}

$driver = ck_db_config()['driver'] ?? 'mysql';

try {
    if ($driver === 'pgsql') {
        $sql = "SELECT table_schema AS schema_name, table_name
                FROM information_schema.tables
                WHERE table_schema NOT IN ('pg_catalog','information_schema')
                  AND table_type IN ('BASE TABLE','VIEW')
                ORDER BY table_schema, table_name";
    } else {
        $sql = "SELECT table_schema AS schema_name, table_name
                FROM information_schema.tables
                WHERE table_schema = DATABASE()
                ORDER BY table_name";
    }
    $rows = ck_pdo()->query($sql)->fetchAll();

    $groups = [];
    foreach ($rows as $r) {
        $s = $r['schema_name'];
        $groups[$s] = $groups[$s] ?? [];
        $groups[$s][] = $r['table_name'];
    }

    ck_json([
        'ok'     => true,
        'driver' => $driver,
        'count'  => count($rows),
        'groups' => $groups,
    ]);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
