<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

currentUserOrFail();

try {
    jsonResponse([
        'ok' => true,
        'depositos' => Caixa::historicoDepositos($_GET),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
