<?php
@ini_set('display_errors', '0');
error_reporting(E_ERROR | E_PARSE);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/reports_db.php';
require_once __DIR__ . '/../includes/report_runner.php';

try {
    $cat    = $_GET['category'] ?? null;
    $search = $_GET['q'] ?? null;
    $rows   = ck_reports_all($cat, $search);

    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id'               => (int)$r['id'],
            'title'            => $r['title'],
            'description'      => $r['description'],
            'category'         => $r['category'],
            'icon'             => $r['icon'],
            'needs_date_range' => (bool)$r['needs_date_range'],
            'row_limit'        => (int)$r['row_limit'],
            'updated_at'       => $r['updated_at'],
        ];
    }

    ck_json([
        'ok'         => true,
        'reports'    => $out,
        'categories' => array_keys(ck_report_categories()),
    ]);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
