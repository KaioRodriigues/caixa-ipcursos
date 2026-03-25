<?php
declare(strict_types=1);

require_once __DIR__ . '/../libs/Funcoes.php';
require_once __DIR__ . '/../libs/Auth.php';
require_once __DIR__ . '/../libs/Caixa.php';

function currentUserOrFail(): array
{
    try {
        return Auth::requireLogin();
    } catch (Throwable $e) {
        jsonResponse(['ok' => false, 'erro' => 'Nao autenticado.'], 401);
    }
}

function adminUserOrFail(): array
{
    try {
        return Auth::requireAdmin();
    } catch (Throwable $e) {
        jsonResponse(['ok' => false, 'erro' => 'Acesso restrito para administrador.'], 403);
    }
}
