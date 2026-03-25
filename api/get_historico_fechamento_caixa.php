<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

currentUserOrFail();

try {
    jsonResponse([
        'ok' => true,
        'historico' => Caixa::historicoFechamentos($_GET),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
