<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_ipd_queries.php';
try {
    $f = ck_ipd_filters($_GET);
    ck_json(['ok' => true, 'filters' => $f, 'data' => ck_ipd_kpi(ck_pdo(), $f)]);
} catch (Throwable $e) { ck_json(['ok' => false, 'message' => $e->getMessage()], 500); }
