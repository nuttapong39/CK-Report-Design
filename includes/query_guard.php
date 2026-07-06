<?php
/**
 * SQL Query Safety Guard for SQL Terminal
 *
 * - Strip single-line and block comments before validation
 * - Whitelist first keyword: SELECT / WITH / SHOW / EXPLAIN / DESCRIBE / DESC
 * - Blacklist mutating keywords anywhere in the statement
 * - Auto-append LIMIT for SELECT/WITH if missing
 * - Reject multi-statement queries
 */

const CK_QUERY_MAX_ROWS = 10000;

if (!function_exists('ck_query_strip_comments')) {

    function ck_query_strip_comments(string $sql): string {
        $sql = preg_replace('/\/\*.*?\*\//s', ' ', $sql);
        $sql = preg_replace('/--[^\n\r]*/', ' ', $sql);
        return trim($sql);
    }

    function ck_query_validate(string $sql): array {
        $clean = ck_query_strip_comments($sql);
        if ($clean === '') {
            return ['ok' => false, 'message' => 'Query ว่างเปล่า'];
        }

        $trimmed = rtrim($clean, "; \t\n\r\0");
        $parts = array_filter(array_map('trim', explode(';', $trimmed)), 'strlen');
        if (count($parts) > 1) {
            return ['ok' => false, 'message' => 'ไม่อนุญาต multi-statement (มี ";" มากกว่า 1 statement)'];
        }

        if (!preg_match('/^\s*(SELECT|WITH|SHOW|EXPLAIN|DESCRIBE|DESC)\b/i', $trimmed)) {
            return [
                'ok'      => false,
                'message' => 'อนุญาตเฉพาะ SELECT / WITH / SHOW / EXPLAIN / DESCRIBE เท่านั้น',
            ];
        }

        $blacklist = 'INSERT|UPDATE|DELETE|DROP|TRUNCATE|ALTER|CREATE|GRANT|REVOKE|'
                   . 'REPLACE|MERGE|CALL|COPY|LOAD\s+DATA|LOCK|RENAME|'
                   . 'SET\s+GLOBAL|SET\s+SESSION|SET\s+PASSWORD|'
                   . 'HANDLER|RESET|FLUSH|SHUTDOWN|KILL';

        if (preg_match('/\b(' . $blacklist . ')\b/i', $trimmed, $m)) {
            return [
                'ok'      => false,
                'message' => 'พบ keyword ที่ไม่อนุญาต: ' . strtoupper(trim($m[1])),
            ];
        }

        return ['ok' => true, 'sql' => $trimmed];
    }

    function ck_query_add_limit(string $sql, int $limit = CK_QUERY_MAX_ROWS): array {
        $sql = rtrim($sql, "; \t\n\r\0");
        if (!preg_match('/^\s*(SELECT|WITH)\b/i', $sql)) {
            return ['sql' => $sql, 'added' => false];
        }
        if (preg_match('/\bLIMIT\s+\d+/i', $sql)) {
            return ['sql' => $sql, 'added' => false];
        }
        return ['sql' => $sql . ' LIMIT ' . $limit, 'added' => true];
    }
}
