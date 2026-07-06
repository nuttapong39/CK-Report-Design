<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_opd_queries.php';
require_once __DIR__ . '/../includes/exporter.php';

$format = $_REQUEST['format'] ?? 'xlsx';
$f      = ck_opd_filters($_REQUEST);

try {
    $rows = ck_opd_export_rows(ck_pdo(), $f);

    $columns = [
        ['key' => 'hn',             'label' => 'HN',            'align' => 'left'],
        ['key' => 'ptname',         'label' => 'ชื่อ-สกุล',      'align' => 'left'],
        ['key' => 'first_visit',    'label' => 'ครั้งแรก',       'align' => 'left', 'format' => 'date'],
        ['key' => 'last_visit',     'label' => 'ครั้งล่าสุด',    'align' => 'left', 'format' => 'date'],
        ['key' => 'visits',         'label' => 'จำนวนครั้ง',    'align' => 'right', 'format' => 'number'],
        ['key' => 'clinics',        'label' => 'จำนวนแผนก',    'align' => 'right', 'format' => 'number'],
        ['key' => 'latest_clinic',  'label' => 'แผนกล่าสุด',    'align' => 'left'],
        ['key' => 'latest_pttype',  'label' => 'สิทธิ์ล่าสุด',   'align' => 'left'],
    ];

    $meta = [
        'title'     => 'รายงาน OPD',
        'subtitle'  => 'ช่วง ' . ck_thai_date_range($f['from'], $f['to']) . ' · ' . count($rows) . ' รายการ',
        'landscape' => true,
    ];

    if ($format === 'pdf') ck_export_pdf('opd_report', $columns, $rows, $meta);
    else                    ck_export_xlsx('opd_report', $columns, $rows, $meta);

} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h3>Export ล้มเหลว</h3><pre>' . ck_e($e->getMessage()) . '</pre>';
}
