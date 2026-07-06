<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/report_runner.php';
require_once __DIR__ . '/../includes/exporter.php';

$format = $_REQUEST['format'] ?? 'xlsx';
$id     = (int)($_REQUEST['id'] ?? 0);
$from   = $_REQUEST['from'] ?? null;
$to     = $_REQUEST['to']   ?? null;

try {
    $r = ck_report_get($id);
    if (!$r) {
        http_response_code(404);
        echo 'ไม่พบ Report'; exit;
    }

    if ($r['needs_date_range'] && (!$from || !$to)) {
        http_response_code(400);
        echo 'Report นี้ต้องเลือกช่วงวันที่'; exit;
    }

    $result = ck_report_execute($r, $from, $to, 1, 0);
    $rows = $result['rows'];
    $columnNames = $result['columns'];

    $columns = [];
    foreach ($columnNames as $col) {
        $columns[] = ['key' => $col, 'label' => $col, 'align' => 'left'];
    }

    $subtitle = $r['description'];
    if ($from && $to) {
        $subtitle .= ($subtitle ? ' · ' : '') . ck_thai_date_range($from, $to);
    }
    $subtitle .= ' · ' . count($rows) . ' รายการ';

    $meta = [
        'title'     => $r['title'],
        'subtitle'  => $subtitle,
        'landscape' => true,
    ];

    $baseName = 'report_' . preg_replace('/[^A-Za-z0-9]/', '_', substr($r['title'], 0, 40));

    if ($format === 'pdf') ck_export_pdf($baseName, $columns, $rows, $meta);
    else                    ck_export_xlsx($baseName, $columns, $rows, $meta);

} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h3>Export ล้มเหลว</h3><pre>' . ck_e($e->getMessage()) . '</pre>';
}
