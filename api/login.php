<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

try {
    $input = getJsonInput();
    $usuario = (string)($input['usuario'] ?? $input['email'] ?? '');
    $senha = (string)($input['senha'] ?? '');

    if ($usuario === '' || $senha === '') {
        jsonResponse(['ok' => false, 'erro' => 'Informe usuario e senha.'], 422);
    }

    $user = Auth::login($usuario, $senha);
    jsonResponse([
        'ok' => true,
        'usuario' => $user,
        'caixa_status' => Caixa::obterStatusAtual($user),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 401);
}
