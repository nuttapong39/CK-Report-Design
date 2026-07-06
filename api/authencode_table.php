<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_authencode_queries.php';
try {
    $f       = ck_authencode_filters($_GET);
    $page    = max(1, (int)($_GET['page']     ?? 1));
    $perPage = max(10, min(200, (int)($_GET['per_page'] ?? 25)));
    ck_json(['ok' => true, 'data' => ck_authencode_table(ck_pdo(), $f, $page, $perPage)]);
} catch (Throwable $e) { ck_json(['ok' => false, 'message' => $e->getMessage()], 500); }
