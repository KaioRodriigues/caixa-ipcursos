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

    $subcategoria = atualizarSubcategoriaFinanceira(
        (int)($input['id'] ?? 0),
        (string)($input['nome'] ?? ''),
        (int)($input['categoria_saida_id'] ?? 0)
    );

    jsonResponse([
        'ok' => true,
        'mensagem' => 'Subcategoria atualizada com sucesso.',
        'subcategoria' => $subcategoria,
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 422);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
