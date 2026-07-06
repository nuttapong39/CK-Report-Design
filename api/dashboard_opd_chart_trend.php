<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_opd_queries.php';

try {
    $f    = ck_opd_filters($_GET);
    $gran = ($_GET['g'] ?? 'day') === 'month' ? 'month' : 'day';
    $data = ck_opd_chart_trend(ck_pdo(), $f, $gran);
    ck_json(['ok' => true, 'granularity' => $gran, 'chart' => $data]);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
