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

    $categoriaSaidaId = (int)($input['categoria_saida_id'] ?? 0);
    if ($categoriaSaidaId <= 0) {
        jsonResponse(['ok' => false, 'erro' => 'Selecione uma categoria valida.'], 422);
    }

    $subcategoria = criarSubcategoriaFinanceira((string)($input['nome'] ?? ''), $categoriaSaidaId);

    jsonResponse([
        'ok' => true,
        'mensagem' => 'Subcategoria criada com sucesso.',
        'subcategoria' => $subcategoria,
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 422);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
