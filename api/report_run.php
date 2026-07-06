<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/report_runner.php';

try {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) ck_json(['ok' => false, 'message' => 'Missing report id'], 400);

    $r = ck_report_get($id);
    if (!$r) ck_json(['ok' => false, 'message' => 'ไม่พบ Report'], 404);

    $from    = $_GET['from']     ?? null;
    $to      = $_GET['to']       ?? null;
    $page    = (int)($_GET['page']     ?? 1);
    $perPage = (int)($_GET['per_page'] ?? 25);

    if ($r['needs_date_range'] && (!$from || !$to)) {
        ck_json(['ok' => false, 'message' => 'Report นี้ต้องเลือกช่วงวันที่'], 400);
    }

    $result = ck_report_execute($r, $from, $to, $page, $perPage);
    $result['report'] = [
        'id'          => (int)$r['id'],
        'title'       => $r['title'],
        'description' => $r['description'],
        'category'    => $r['category'],
        'icon'        => $r['icon'],
    ];
    ck_json($result);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 400);
}
