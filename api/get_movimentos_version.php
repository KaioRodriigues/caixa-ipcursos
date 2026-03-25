<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = currentUserOrFail();

try {
    $data = $_GET['data'] ?? date('Y-m-d');
    $data = trim((string)$data);
    if ($data === '') {
        $data = date('Y-m-d');
    }
    $turnoCodigo = isset($_GET['turno_codigo']) ? (int)$_GET['turno_codigo'] : null;

    jsonResponse([
        'ok' => true,
        'data_filtro' => $data,
        'usuario_id' => (int)($user['id'] ?? 0),
        'versao' => versaoMovimentosDia((string)$data, $turnoCodigo),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
