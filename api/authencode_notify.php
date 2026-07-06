<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/connection.php';
require_once __DIR__ . '/../includes/dashboard_authencode_queries.php';

try {
    $f   = ck_authencode_filters($_GET ?: []);
    $APP = ck_app_config();

    $clientKey = trim(($APP['mophalert']['client_key'] ?? ''));
    $secretKey = trim(($APP['mophalert']['secret_key'] ?? ''));

    if (!$clientKey || !$secretKey) {
        ck_json(['ok' => false, 'message' => 'ยังไม่ได้ตั้งค่า MOPH ALERT Keys ใน Settings'], 400);
    }

    $pdo      = ck_pdo();
    $kpi      = ck_authencode_kpi($pdo, $f);
    $top3     = ck_authencode_top3_pttype($pdo, $f);
    $hospital = $APP['hospital_name_th'] ?? 'โรงพยาบาล';
    $now      = date('H:i');
    $siteUrl  = rtrim($APP['mophalert']['site_url'] ?? 'http://localhost/CK-Report_Design', '/');
    $logoUrl  = $siteUrl . '/' . ltrim($APP['logo_path'] ?? 'assets/img/logo.png', '/');
    $pageUrl  = $siteUrl . '/pages/alerts/authencode.php';

    /* ── Top-3 pttype rows ── */
    $top3Contents = [];
    foreach ($top3 as $t) {
        $top3Contents[] = [
            'type' => 'box', 'layout' => 'horizontal', 'margin' => 'xs',
            'contents' => [
                ['type' => 'text', 'text' => (trim($t['name'] ?? '') ?: '(ไม่ระบุ)'), 'size' => 'xs', 'color' => '#374151', 'flex' => 3, 'wrap' => true],
                ['type' => 'text', 'text' => number_format($t['cnt']) . ' ครั้ง',   'size' => 'xs', 'color' => '#e11d48', 'weight' => 'bold', 'align' => 'end', 'flex' => 2],
            ],
        ];
    }
    if (!$top3Contents) {
        $top3Contents[] = ['type' => 'text', 'text' => '(ไม่มีข้อมูล)', 'size' => 'xs', 'color' => '#9ca3af'];
    }

    /* ── Thai Buddhist Era date format ── */
    $thaiMonths = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
                   'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
    $fmtThai = function(string $ymd) use ($thaiMonths): string {
        $d = DateTime::createFromFormat('Y-m-d', $ymd);
        if (!$d) return $ymd;
        return (int)$d->format('j') . ' ' . $thaiMonths[(int)$d->format('n')] . ' ' . ((int)$d->format('Y') + 543);
    };
    $fromDisplay = $fmtThai($f['from']);
    $toDisplay   = $fmtThai($f['to']);
    $dateLabel   = $f['from'] === $f['to'] ? $fromDisplay : $fromDisplay . "\n— " . $toDisplay;

    /* ── Flex Message bubble ──
       LINE valid text sizes: xs | sm | md | lg | xl | xxl
    ── */
    $bubble = [
        'type' => 'bubble',
        'size' => 'mega',
        'header' => [
            'type' => 'box', 'layout' => 'vertical',
            'backgroundColor' => '#e11d48', 'paddingAll' => '16px', 'spacing' => 'sm',
            'contents' => [
                /* Title row — emoji แทนโลโก้ (logo URL local IP ดึงไม่ได้จาก LINE server) */
                ['type' => 'text', 'text' => '🏥 ' . $hospital,           'color' => '#fecaca', 'size' => 'sm'],
                ['type' => 'text', 'text' => '⚠️ แจ้งเตือน AuthenCode',   'color' => '#ffffff', 'weight' => 'bold', 'size' => 'lg'],
                ['type' => 'separator', 'color' => '#f43f5e', 'margin' => 'sm'],
                /* Date range — prominent */
                ['type' => 'text', 'text' => '📅 วันที่ยังไม่มี AuthenCode', 'color' => '#fecaca', 'size' => 'xs', 'margin' => 'sm'],
                ['type' => 'text', 'text' => $dateLabel,                   'color' => '#ffffff', 'weight' => 'bold', 'size' => 'xl', 'wrap' => true],
                ['type' => 'text', 'text' => 'ส่งเมื่อเวลา ' . $now . ' น.', 'color' => '#fca5a5', 'size' => 'xs'],
            ],
        ],
        'body' => [
            'type' => 'box', 'layout' => 'vertical',
            'paddingAll' => '14px', 'spacing' => 'md',
            'contents' => array_merge(
                [
                    /* stat row */
                    [
                        'type' => 'box', 'layout' => 'horizontal', 'spacing' => 'sm',
                        'contents' => [
                            [
                                'type' => 'box', 'layout' => 'vertical', 'flex' => 1,
                                'backgroundColor' => '#fff1f2', 'cornerRadius' => '8px', 'paddingAll' => '10px',
                                'contents' => [
                                    ['type' => 'text', 'text' => 'รายการรอ',                          'size' => 'xs', 'color' => '#9f1239'],
                                    ['type' => 'text', 'text' => number_format($kpi['total_visits']),  'size' => 'xl', 'weight' => 'bold', 'color' => '#e11d48'],
                                    ['type' => 'text', 'text' => 'ครั้ง',                             'size' => 'xs', 'color' => '#9f1239'],
                                ],
                            ],
                            [
                                'type' => 'box', 'layout' => 'vertical', 'flex' => 1,
                                'backgroundColor' => '#f0fdf4', 'cornerRadius' => '8px', 'paddingAll' => '10px',
                                'contents' => [
                                    ['type' => 'text', 'text' => 'ผู้ป่วย',                           'size' => 'xs', 'color' => '#166534'],
                                    ['type' => 'text', 'text' => number_format($kpi['total_hn']),      'size' => 'xl', 'weight' => 'bold', 'color' => '#059669'],
                                    ['type' => 'text', 'text' => 'ราย',                               'size' => 'xs', 'color' => '#166534'],
                                ],
                            ],
                        ],
                    ],
                    ['type' => 'separator'],
                    ['type' => 'text', 'text' => 'สิทธิ์ที่พบมากสุด 3 อันดับ', 'size' => 'sm', 'weight' => 'bold', 'color' => '#374151'],
                ],
                $top3Contents
            ),
        ],
        'footer' => [
            'type' => 'box', 'layout' => 'vertical', 'paddingAll' => '12px',
            'contents' => [
                [
                    'type'   => 'button',
                    'action' => ['type' => 'uri', 'label' => '🔍 ดูรายชื่อผู้ป่วย', 'uri' => $pageUrl],
                    'style'  => 'primary',
                    'color'  => '#e11d48',
                    'height' => 'sm',
                ],
            ],
        ],
    ];

    /* ── Short Thai date for text messages (e.g. "7 ก.ค. 68") ── */
    $shortMonths = ['','ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    $fmtShort = function(string $ymd) use ($shortMonths): string {
        $d = DateTime::createFromFormat('Y-m-d', $ymd);
        if (!$d) return $ymd;
        $y = ((int)$d->format('Y') + 543) % 100;
        return (int)$d->format('j') . ' ' . $shortMonths[(int)$d->format('n')] . ' ' . str_pad((string)$y, 2, '0', STR_PAD_LEFT);
    };

    /* ── Build text messages: 30 patients per message, max 4 messages (120 patients) ── */
    $patients    = ck_authencode_patients_for_notify($pdo, $f, 120);
    $totalPt     = count($patients);
    $chunks      = array_chunk($patients, 30);
    $totalChunks = count($chunks);
    $textMessages = [];

    foreach ($chunks as $ci => $chunk) {
        $part = $totalChunks > 1 ? ' (ส่วนที่ ' . ($ci + 1) . '/' . $totalChunks . ')' : '';
        $lines = ['📋 รายชื่อผู้ป่วยที่ยังไม่มี AuthenCode' . $part];
        $lines[] = $hospital . ' | ' . $dateLabel;
        $lines[] = str_repeat('─', 28);

        $sep    = '- - - - - - - - - - - - - - - - - -';
        $offset = $ci * 30;
        foreach ($chunk as $ri => $pt) {
            $num     = $offset + $ri + 1;
            $date    = $fmtShort($pt['vstdate']);
            $pttype  = mb_strimwidth(trim($pt['pttype_name']) ?: '(ไม่ระบุ)', 0, 18, '…');
            $name    = mb_strimwidth(trim($pt['ptname']), 0, 22, '…');
            $lines[] = $num . '. ' . $pt['hn'] . ' · ' . $name;
            $lines[] = '    ' . $date . ' · ' . $pttype;
            $lines[] = $sep;
        }

        if ($ci === $totalChunks - 1 && $kpi['total_visits'] > 120) {
            $lines[] = str_repeat('─', 28);
            $lines[] = '* และอีก ' . number_format($kpi['total_visits'] - 120) . ' ราย (ดูทั้งหมดที่ลิงก์)';
        }

        $textMessages[] = ['type' => 'text', 'text' => implode("\n", $lines)];
    }

    /* ── Wrap in MOPH ALERT format ──
       API expects: {"messages": [flex, text, text, ...]}
       HTTP 200 is always returned — real status is inside response body
       LINE push limit: 5 messages per request
    ── */
    $altText = '⚠️ AuthenCode รอดำเนินการ ' . number_format($kpi['total_visits']) . ' รายการ · ' . $hospital;
    $messages = array_merge(
        [['type' => 'flex', 'altText' => $altText, 'contents' => $bubble]],
        $textMessages
    );
    /* Respect LINE 5-message limit */
    $payload = ['messages' => array_slice($messages, 0, 5)];

    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $ch = curl_init('https://morpromt2f.moph.go.th/api/notify/send?messages=yes');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER  => true,
        CURLOPT_POST            => true,
        CURLOPT_POSTFIELDS      => $body,
        CURLOPT_HTTPHEADER      => [
            'Content-Type: application/json',
            'client-key: ' . $clientKey,
            'secret-key: '  . $secretKey,
        ],
        CURLOPT_TIMEOUT         => 20,
        CURLOPT_SSL_VERIFYPEER  => false,
        CURLOPT_SSL_VERIFYHOST  => false,
        CURLOPT_FOLLOWLOCATION  => true,
    ]);

    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) {
        ck_json(['ok' => false, 'message' => 'cURL error: ' . $err, 'debug' => null], 500);
    }

    $result = @json_decode($resp, true);
    /* MOPH ALERT always returns HTTP 200 — check status inside body */
    $bodyStatus = (int)($result['status'] ?? $code);
    $ok = ($bodyStatus >= 200 && $bodyStatus < 300);

    ck_json([
        'ok'      => $ok,
        'message' => $ok
            ? 'ส่งแจ้งเตือนสำเร็จ (' . count($messages) . ' messages · ' . $totalPt . ' ราย)'
            : ('MOPH ALERT ตอบกลับ status ' . $bodyStatus . ': ' . ($result['message'] ?? substr($resp, 0, 200))),
        'stats'   => ['visits' => $kpi['total_visits'], 'hn' => $kpi['total_hn'], 'patients_sent' => $totalPt],
        'debug'   => ['http_code' => $code, 'body_status' => $bodyStatus, 'messages_count' => count($messages), 'response' => $result ?? $resp],
    ]);

} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
