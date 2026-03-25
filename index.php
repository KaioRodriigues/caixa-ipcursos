<?php
declare(strict_types=1);

$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/Auth.php';

Auth::boot();
$user = Auth::user();

if (!$user) {
    header('Location: login.php');
    exit;
}

if (!empty($user['forcar_troca_senha'])) {
    header('Location: trocar_senha.php');
    exit;
}

header('Location: movimentos.php');
exit;
