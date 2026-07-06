<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/auth_terminal.php';
require_once __DIR__ . '/../includes/query_guard.php';

if (!ck_terminal_authed()) {
    ck_json(['ok' => false, 'message' => 'ต้อง Login ก่อนใช้งาน SQL Terminal', 'code' => 'AUTH'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ck_json(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$sql = (string)($_POST['sql'] ?? '');
$sql = trim($sql);

$check = ck_query_validate($sql);
if (!$check['ok']) ck_json($check, 400);

$prepared    = ck_query_add_limit($check['sql']);
$finalSql    = $prepared['sql'];
$limitAdded  = $prepared['added'];

$driver = ck_db_config()['driver'] ?? 'mysql';

try {
    $t0 = microtime(true);
    $stmt = ck_pdo()->query($finalSql);
    $rows = $stmt->fetchAll();
    $elapsed = microtime(true) - $t0;

    $columns = [];
    if (!empty($rows)) {
        $columns = array_keys($rows[0]);
    } elseif ($stmt->columnCount() > 0) {
        for ($i = 0; $i < $stmt->columnCount(); $i++) {
            $meta = $stmt->getColumnMeta($i);
            $columns[] = $meta['name'] ?? "col_$i";
        }
    }

    $mustConvert = ($driver === 'pgsql')
        && strcasecmp(ck_db_config()['charset'] ?? '', 'TIS620') === 0;
    if ($mustConvert) {
    }

    ck_json([
        'ok'          => true,
        'columns'     => $columns,
        'rows'        => $rows,
        'row_count'   => count($rows),
        'elapsed_ms'  => (int)round($elapsed * 1000),
        'limit_added' => $limitAdded,
        'limit_value' => CK_QUERY_MAX_ROWS,
        'sql'         => $finalSql,
    ]);
} catch (Throwable $e) {
    ck_json([
        'ok'      => false,
        'message' => $e->getMessage(),
        'sql'     => $finalSql,
    ], 400);
}
