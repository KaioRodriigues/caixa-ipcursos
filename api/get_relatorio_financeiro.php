<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../libs/Relatorios.php';

currentUserOrFail();

try {
    jsonResponse([
        'ok' => true,
        'relatorio' => relatorioFinanceiroCompleto($_GET),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}