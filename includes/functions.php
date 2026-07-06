<?php
/**
 * Shared helper functions
 */

if (!function_exists('ck_app_config')) {

    function ck_app_config(): array {
        static $cfg = null;
        if ($cfg === null) {
            $cfg = require __DIR__ . '/../config/app.php';
        }
        return $cfg;
    }

    function ck_e(?string $s): string {
        return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    function ck_tis620_to_utf8(?string $s): string {
        if ($s === null || $s === '') return '';
        return mb_convert_encoding($s, 'UTF-8', 'TIS-620');
    }

    function ck_utf8_to_tis620(?string $s): string {
        if ($s === null || $s === '') return '';
        return mb_convert_encoding($s, 'TIS-620', 'UTF-8');
    }

    function ck_json(array $data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Simple file-based cache.
     * $key   — cache filename slug (alphanumeric + underscore)
     * $ttl   — seconds until stale
     * $build — callable that returns the data to cache
     */
    function ck_cache(string $key, int $ttl, callable $build): mixed {
        $safe = preg_replace('/[^a-zA-Z0-9_]/', '_', $key);
        $file = __DIR__ . '/../data/cache/' . $safe . '.json';
        if (file_exists($file) && (time() - filemtime($file)) < $ttl) {
            $data = json_decode(file_get_contents($file), true);
            if ($data !== null) return $data;
        }
        $data = $build();
        file_put_contents($file, json_encode($data), LOCK_EX);
        return $data;
    }

    function ck_thai_date(?string $date, bool $withTime = false): string {
        if (!$date) return '-';
        $ts = strtotime($date);
        if (!$ts) return '-';
        $months = ['','ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.',
                   'ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
        $d = date('j', $ts);
        $m = $months[(int)date('n', $ts)];
        $y = (int)date('Y', $ts) + 543;
        $out = "$d $m $y";
        if ($withTime) $out .= ' ' . date('H:i', $ts);
        return $out;
    }
}
