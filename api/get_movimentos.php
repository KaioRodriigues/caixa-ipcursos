<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = currentUserOrFail();

try {
    $data = $_GET['data'] ?? date('Y-m-d');

    jsonResponse([
        'ok' => true,
        'data_filtro' => $data,
        'usuario' => $user,
        'movimentos' => listarMovimentos($data),
        'resumo_dia' => resumoDia($data),
        'resumo_cartoes' => resumoCartoes($data),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
