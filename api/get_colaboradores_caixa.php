<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

currentUserOrFail();

try {
    jsonResponse([
        'ok' => true,
        'colaboradores' => Caixa::listarColaboradoresDeposito(),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
