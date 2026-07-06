<?php
/**
 * SQL Terminal Session Guard
 * Session-based auth · 4-hour sliding timeout
 */
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/functions.php';

const CK_TERMINAL_TIMEOUT = 4 * 3600;

function ck_terminal_authed(): bool {
    if (empty($_SESSION['ck_terminal_at'])) return false;
    if (time() - (int)$_SESSION['ck_terminal_at'] > CK_TERMINAL_TIMEOUT) {
        unset($_SESSION['ck_terminal_at']);
        return false;
    }
    $_SESSION['ck_terminal_at'] = time();
    return true;
}

function ck_terminal_login(string $password): bool {
    $expected = ck_app_config()['terminal_password'] ?? '';
    if ($expected === '' || !hash_equals($expected, $password)) return false;
    $_SESSION['ck_terminal_at'] = time();
    return true;
}

function ck_terminal_logout(): void {
    unset($_SESSION['ck_terminal_at']);
}

function ck_terminal_require(string $loginUrl): void {
    if (!ck_terminal_authed()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}
