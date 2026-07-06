<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_opd_queries.php';

try {
    $f = ck_opd_filters($_GET);
    $data = ck_opd_chart_pttype(ck_pdo(), $f);
    ck_json(['ok' => true, 'chart' => $data]);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
