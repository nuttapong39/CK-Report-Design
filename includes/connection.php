<?php
/**
 * PDO Connection Helper — HOSxP (MySQL / PostgreSQL, TIS620/UTF8)
 *
 * Usage:
 *   require_once __DIR__ . '/../includes/connection.php';
 *   $pdo  = ck_pdo();
 *   $rows = $pdo->query("SELECT ...")->fetchAll();
 */

if (!function_exists('ck_pdo')) {

    /* ---- Driver-specific defaults ---- */
    function ck_driver_defaults(string $driver): array {
        return $driver === 'pgsql'
            ? ['port' => 5432, 'charset' => 'TIS620']
            : ['port' => 3306, 'charset' => 'tis620'];
    }

    function ck_supported_drivers(): array {
        return [
            'pgsql' => 'PostgreSQL',
            'mysql' => 'MySQL / MariaDB',
        ];
    }

    function ck_charset_options(string $driver): array {
        return $driver === 'pgsql'
            ? ['TIS620', 'UTF8', 'WIN874', 'LATIN1', 'SQL_ASCII']
            : ['tis620', 'utf8', 'utf8mb4', 'latin1'];
    }

    function ck_db_config(): array {
        static $cfg = null;
        if ($cfg === null) {
            $cfg = require __DIR__ . '/../config/db.php';
            $cfg['driver'] = $cfg['driver'] ?? 'mysql';
        }
        return $cfg;
    }

    function ck_pdo(?array $overrideCfg = null): PDO {
        static $pdo = null;
        if ($pdo !== null && $overrideCfg === null) return $pdo;

        $cfg    = $overrideCfg ?? ck_db_config();
        $driver = $cfg['driver'] ?? 'mysql';

        if ($driver === 'pgsql') {
            $dsn = sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                $cfg['host'], (int)$cfg['port'], $cfg['dbname']
            );
            $opts = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $conn = new PDO($dsn, $cfg['user'], $cfg['pass'], $opts);

            if (!empty($cfg['charset'])) {
                $safe = preg_replace('/[^A-Za-z0-9_]/', '', $cfg['charset']);
                if ($safe !== '') $conn->exec("SET CLIENT_ENCODING TO '{$safe}'");
            }

        } else {
            $charset = $cfg['charset'] ?? 'tis620';
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $cfg['host'], (int)$cfg['port'], $cfg['dbname'], $charset
            );
            $opts = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset}",
            ];
            $conn = new PDO($dsn, $cfg['user'], $cfg['pass'], $opts);
        }

        if ($overrideCfg === null) $pdo = $conn;
        return $conn;
    }

    function ck_test_connection(array $cfg): array {
        try {
            $driver = $cfg['driver'] ?? 'mysql';
            $conn   = ck_pdo($cfg);
            $ver    = $conn->query('SELECT VERSION() AS v')->fetch()['v'] ?? '?';
            return [
                'ok'      => true,
                'version' => $ver,
                'driver'  => $driver,
                'message' => 'Connected',
            ];
        } catch (Throwable $e) {
            return [
                'ok'      => false,
                'version' => null,
                'driver'  => $cfg['driver'] ?? '?',
                'message' => $e->getMessage(),
            ];
        }
    }
}
