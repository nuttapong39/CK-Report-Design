<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_authencode_queries.php';
try {
    $f = ck_authencode_filters($_GET);
    ck_json(['ok' => true, 'data' => ck_authencode_kpi(ck_pdo(), $f)]);
} catch (Throwable $e) { ck_json(['ok' => false, 'message' => $e->getMessage()], 500); }
