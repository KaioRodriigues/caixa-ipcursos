<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = currentUserOrFail();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

$input = getJsonInput();
$senhaAtual = (string)($input['senha_atual'] ?? '');
$novaSenha = (string)($input['nova_senha'] ?? '');

if ($senhaAtual === '' || $novaSenha === '') {
    jsonResponse(['ok' => false, 'erro' => 'Informe senha atual e nova senha.'], 422);
}

try {
    Auth::changePassword((int)$user['id'], $senhaAtual, $novaSenha);
    jsonResponse(['ok' => true]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 422);
}
