<?php
declare(strict_types=1);

require_once __DIR__ . '/Auth.php';

function requirePageLogin(bool $requireAdmin = false): array
{
    Auth::boot();
    $user = Auth::user();

    if (!$user) {
        header('Location: login.php');
        exit;
    }

    if (!str_ends_with($_SERVER['PHP_SELF'] ?? '', 'trocar_senha.php') && !empty($user['forcar_troca_senha'])) {
        header('Location: trocar_senha.php');
        exit;
    }

    if ($requireAdmin && (($user['perfil'] ?? '') !== 'admin')) {
        header('Location: movimentos.php');
        exit;
    }

    return $user;
}
