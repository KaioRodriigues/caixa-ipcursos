<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

$user = currentUserOrFail();

try {
    $input = getJsonInput();
    if (!$input) {
        $input = $_POST;
    }

    $erros = validarMovimento($input);
    if ($erros) {
        jsonResponse(['ok' => false, 'erros' => $erros], 422);
    }

    validarAcessoMovimentoAdministrativo($input, $user);

    $datas = salvarMovimento($input, (string)$user['nome']);

    jsonResponse([
        'ok' => true,
        'mensagem' => 'Movimento salvo com sucesso.',
        'datas_sincronizadas' => $datas,
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 422);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
