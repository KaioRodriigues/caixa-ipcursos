<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = adminUserOrFail();

try {
    $mes = trim((string)($_GET['mes'] ?? date('Y-m')));
    if (!preg_match('/^\d{4}-\d{2}$/', $mes)) {
        jsonResponse(['ok' => false, 'erro' => 'Mes invalido.'], 422);
    }

    $dataInicio = $mes . '-01';
    $dataFim = date('Y-m-t', strtotime($dataInicio));
    $setorAdministracao = garantirSetorAdministracaoAtivo();
    $categorias = $setorAdministracao ? listarCategoriasSaida((int)$setorAdministracao['id']) : [];

    jsonResponse([
        'ok' => true,
        'usuario' => $user,
        'mes' => $mes,
        'periodo' => [
            'data_inicio' => $dataInicio,
            'data_fim' => $dataFim,
        ],
        'setor_administracao' => $setorAdministracao,
        'categorias' => $categorias,
        'subcategorias' => $setorAdministracao ? listarSubcategoriasFinanceiras() : [],
        'movimentos' => listarMovimentosAdministrativos($dataInicio, $dataFim),
        'resumo' => resumoMovimentosAdministrativos($dataInicio, $dataFim),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
