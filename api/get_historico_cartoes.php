<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

currentUserOrFail();

try {
    $data = $_GET['data'] ?? date('Y-m-d');

    jsonResponse([
        'ok' => true,
        'resumo_cartoes' => resumoCartoes($data),
        'historico_vendas' => historicoVendasCartao($data),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
