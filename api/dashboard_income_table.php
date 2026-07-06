<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_income_queries.php';
try {
    $f = ck_income_filters($_GET);
    $data = ck_income_table(ck_pdo(), $f, (int)($_GET['page'] ?? 1), (int)($_GET['per_page'] ?? 25));
    ck_json(['ok' => true] + $data);
} catch (Throwable $e) { ck_json(['ok' => false, 'message' => $e->getMessage()], 500); }
