<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_drug_queries.php';
try {
    $f = ck_drug_filters($_GET);
    ck_json(['ok' => true, 'chart' => ck_drug_chart_trend(ck_pdo(), $f)]);
} catch (Throwable $e) { ck_json(['ok' => false, 'message' => $e->getMessage()], 500); }
