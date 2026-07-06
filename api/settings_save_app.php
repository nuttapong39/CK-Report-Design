<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/config_writer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ck_json(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$in      = $_POST;
$current = ck_app_config();

$section = $in['section'] ?? 'hospital';

$cfg = $current;

switch ($section) {
    case 'hospital':
        $cfg['app_name']         = trim($in['app_name']         ?? $current['app_name']);
        $cfg['hospital_name_th'] = trim($in['hospital_name_th'] ?? $current['hospital_name_th']);
        $cfg['hospital_name_en'] = trim($in['hospital_name_en'] ?? $current['hospital_name_en']);

        if (!empty($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $up = $_FILES['logo'];

            if ($up['size'] > 2 * 1024 * 1024) {
                ck_json(['ok' => false, 'message' => 'ไฟล์โลโก้ใหญ่เกิน 2MB'], 400);
            }
            $info = @getimagesize($up['tmp_name']);
            $allowed = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg',
                        IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
            if (!$info || !isset($allowed[$info[2]])) {
                ck_json(['ok' => false, 'message' => 'รองรับเฉพาะ PNG / JPG / GIF / WEBP'], 400);
            }
            $ext  = $allowed[$info[2]];
            $dest = __DIR__ . '/../assets/img/logo.' . $ext;

            foreach (['png','jpg','gif','webp'] as $e) {
                $old = __DIR__ . '/../assets/img/logo.' . $e;
                if (file_exists($old)) @unlink($old);
            }
            if (!move_uploaded_file($up['tmp_name'], $dest)) {
                ck_json(['ok' => false, 'message' => 'อัปโหลดโลโก้ไม่สำเร็จ'], 500);
            }
            $cfg['logo_path'] = 'assets/img/logo.' . $ext;
        }
        break;

    case 'security':
        $newPass = (string)($in['terminal_password'] ?? '');
        if ($newPass === '') {
            ck_json(['ok' => false, 'message' => 'รหัสผ่านห้ามเว้นว่าง'], 400);
        }
        if (strlen($newPass) < 4) {
            ck_json(['ok' => false, 'message' => 'รหัสผ่านควรมีอย่างน้อย 4 ตัวอักษร'], 400);
        }
        $cfg['terminal_password'] = $newPass;
        break;

    case 'dashboard':
        $cfg['auto_refresh'] = [
            'enabled'  => !empty($in['auto_refresh_enabled']),
            'interval' => max(60, (int)($in['auto_refresh_interval'] ?? 300)),
        ];
        break;

    case 'mophalert':
        $cfg['mophalert'] = [
            'site_url'   => rtrim(trim($in['site_url']   ?? ($current['mophalert']['site_url']   ?? '')), '/'),
            'client_key' => trim($in['client_key'] ?? ($current['mophalert']['client_key'] ?? '')),
            'secret_key' => trim($in['secret_key'] ?? ($current['mophalert']['secret_key'] ?? '')),
        ];
        break;

    default:
        ck_json(['ok' => false, 'message' => 'Unknown section'], 400);
}

$path = __DIR__ . '/../config/app.php';

try {
    ck_write_config($path, $cfg, 'Application Configuration');
    ck_json([
        'ok'      => true,
        'message' => 'บันทึกเรียบร้อย',
        'logo'    => $cfg['logo_path'] ?? null,
    ]);
} catch (Throwable $e) {
    ck_json(['ok' => false, 'message' => 'บันทึกไม่สำเร็จ: ' . $e->getMessage()], 500);
}
