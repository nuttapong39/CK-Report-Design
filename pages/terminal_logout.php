<?php
require_once __DIR__ . '/../includes/auth_terminal.php';
ck_terminal_logout();
header('Location: terminal_login.php');
exit;
