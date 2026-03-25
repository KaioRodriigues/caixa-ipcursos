<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = Auth::user();
if (!$user) {
    jsonResponse(['ok' => false, 'erro' => 'Nao autenticado.'], 401);
}

jsonResponse([
    'ok' => true,
    'usuario' => $user,
    'caixa_status' => Caixa::obterStatusAtual($user),
]);
