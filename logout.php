<?php
declare(strict_types=1);

$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/Auth.php';
Auth::logout();
header('Location: login.php');
exit;
