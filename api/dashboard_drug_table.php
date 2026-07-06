<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_drug_queries.php';
try {
    $f = ck_drug_filters($_GET);
    $data = ck_drug_table(ck_pdo(), $f, (int)($_GET['page'] ?? 1), (int)($_GET['per_page'] ?? 25));
    ck_json(['ok' => true] + $data);
} catch (Throwable $e) { ck_json(['ok' => false, 'message' => $e->getMessage()], 500); }
