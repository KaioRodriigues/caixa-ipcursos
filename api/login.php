<?php
declare(strict_types=1);

require_once __DIR__ . '/../libs/Funcoes.php';
require_once __DIR__ . '/../libs/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

try {
    $input = getJsonInput();
    $email = (string)($input['email'] ?? '');
    $senha = (string)($input['senha'] ?? '');

    if ($email === '' || $senha === '') {
        jsonResponse(['ok' => false, 'erro' => 'Informe e-mail e senha.'], 422);
    }

    $user = Auth::login($email, $senha);
    jsonResponse(['ok' => true, 'usuario' => $user]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 401);
}
