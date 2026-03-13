<?php
declare(strict_types=1);

require_once __DIR__ . '/../libs/Auth.php';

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
