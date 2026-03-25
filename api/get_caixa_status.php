<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = currentUserOrFail();

try {
    $dataCaixa = isset($_GET['data_caixa']) ? (string)$_GET['data_caixa'] : null;
    $turnoCodigo = isset($_GET['turno_codigo']) ? (int)$_GET['turno_codigo'] : null;

    jsonResponse([
        'ok' => true,
        'caixa_status' => Caixa::obterStatus($user, $dataCaixa, $turnoCodigo),
        'turnos' => Caixa::turnosDisponiveis(),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
