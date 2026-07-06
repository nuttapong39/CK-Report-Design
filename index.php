<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/connection.php';

date_default_timezone_set(ck_app_config()['timezone']);

header('Location: pages/dashboard/overview.php');
exit;
