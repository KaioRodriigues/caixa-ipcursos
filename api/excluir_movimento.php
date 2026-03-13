<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

currentUserOrFail();

try {
    $input = getJsonInput();
    if (!$input) {
        $input = $_POST;
    }

    $id = (int)($input['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['ok' => false, 'erro' => 'ID do movimento invalido.'], 422);
    }

    $datas = excluirMovimentoPorId($id);

    jsonResponse([
        'ok' => true,
        'mensagem' => 'Movimento excluido com sucesso.',
        'datas_sincronizadas' => $datas,
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
