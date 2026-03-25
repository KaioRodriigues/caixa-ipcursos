<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

adminUserOrFail();

try {
    $input = getJsonInput();
    if (!$input) {
        $input = $_POST;
    }

    $nome = trim((string)($input['nome'] ?? ''));
    $setorId = (int)($input['setor_id'] ?? 0);
    if ($setorId <= 0) {
        jsonResponse(['ok' => false, 'erro' => 'Selecione um setor valido.'], 422);
    }

    $categoria = criarCategoriaSaida($nome, $setorId);

    jsonResponse([
        'ok' => true,
        'mensagem' => 'Categoria criada com sucesso.',
        'categoria' => $categoria,
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 422);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
