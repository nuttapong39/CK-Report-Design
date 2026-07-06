<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_ipd_queries.php';
try {
    $f = ck_ipd_filters($_GET);
    ck_json(['ok' => true, 'filters' => $f, 'data' => ck_ipd_top_wards(ck_pdo(), $f, 4)]);
} catch (Throwable $e) { ck_json(['ok' => false, 'message' => $e->getMessage()], 500); }
