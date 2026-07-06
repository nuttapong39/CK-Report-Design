<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_income_queries.php';
try {
    $f = ck_income_filters($_GET);
    ck_json(['ok' => true, 'filters' => $f, 'data' => ck_income_top_categories(ck_pdo(), $f, 4)]);
} catch (Throwable $e) { ck_json(['ok' => false, 'message' => $e->getMessage()], 500); }
