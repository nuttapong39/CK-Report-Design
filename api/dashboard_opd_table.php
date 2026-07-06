<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_opd_queries.php';

try {
    $f       = ck_opd_filters($_GET);
    $page    = (int)($_GET['page']     ?? 1);
    $perPage = (int)($_GET['per_page'] ?? 25);
    $sort    = (string)($_GET['sort']  ?? 'vstdate');
    $dir     = (string)($_GET['dir']   ?? 'desc');

    $data = ck_opd_table(ck_pdo(), $f, $page, $perPage, $sort, $dir);
    ck_json(['ok' => true] + $data);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
