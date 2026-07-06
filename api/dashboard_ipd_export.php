<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_ipd_queries.php';
require_once __DIR__ . '/../includes/exporter.php';

$format = $_REQUEST['format'] ?? 'xlsx';
$f      = ck_ipd_filters($_REQUEST);

try {
    $rows = ck_ipd_export_rows(ck_pdo(), $f);

    $columns = [
        ['key' => 'hn',             'label' => 'HN',           'align' => 'left'],
        ['key' => 'ptname',         'label' => 'ชื่อ-สกุล',    'align' => 'left'],
        ['key' => 'admissions',     'label' => 'Admissions',   'align' => 'right', 'format' => 'number'],
        ['key' => 'active_admits',  'label' => 'Active',       'align' => 'right', 'format' => 'number'],
        ['key' => 'first_admit',    'label' => 'Admit แรก',    'align' => 'left', 'format' => 'date'],
        ['key' => 'last_admit',     'label' => 'Admit ล่าสุด', 'align' => 'left', 'format' => 'date'],
        ['key' => 'total_los',      'label' => 'LOS รวม',      'align' => 'right', 'format' => 'number'],
        ['key' => 'latest_ward',    'label' => 'Ward ล่าสุด',  'align' => 'left'],
        ['key' => 'latest_pttype',  'label' => 'สิทธิ์ล่าสุด',  'align' => 'left'],
    ];

    $meta = [
        'title'     => 'รายงาน IPD Admissions',
        'subtitle'  => 'ช่วง ' . ck_thai_date_range($f['from'], $f['to']) . ' · ' . count($rows) . ' รายการ',
        'landscape' => true,
    ];

    if ($format === 'pdf') ck_export_pdf('ipd_report', $columns, $rows, $meta);
    else                    ck_export_xlsx('ipd_report', $columns, $rows, $meta);

} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h3>Export ล้มเหลว</h3><pre>' . ck_e($e->getMessage()) . '</pre>';
}
