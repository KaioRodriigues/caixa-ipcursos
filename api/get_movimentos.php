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
        'versao' => versaoMovimentosDia((string)$data, $turnoCodigo),
        'usuario' => $user,
        'caixa_status' => Caixa::obterStatus($user, (string)$data, $turnoCodigo),
        'turnos' => Caixa::turnosDisponiveis(),
        'movimentos' => listarMovimentos($data),
        'setores' => listarSetoresAtivos(),
        'categorias_saida' => listarCategoriasSaida(),
        'tipos_entrada' => listarTiposEntradaAtivos(),
        'resumo_dia' => resumoDia($data),
        'resumo_cartoes' => resumoCartoes($data),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
