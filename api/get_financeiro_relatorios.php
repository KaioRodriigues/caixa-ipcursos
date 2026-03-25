<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = adminUserOrFail();

try {
    $dataInicio = trim((string)($_GET['data_inicio'] ?? date('Y-m-01')));
    $dataFim = trim((string)($_GET['data_fim'] ?? date('Y-m-d')));

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFim)) {
        jsonResponse(['ok' => false, 'erro' => 'Periodo invalido.'], 422);
    }

    if ($dataInicio > $dataFim) {
        jsonResponse(['ok' => false, 'erro' => 'A data inicial nao pode ser maior que a final.'], 422);
    }

    $filtros = [
        'data_inicio' => $dataInicio,
        'data_fim' => $dataFim,
        'natureza' => trim((string)($_GET['natureza'] ?? 'saida')),
        'setor_id' => (int)($_GET['setor_id'] ?? 0),
        'categoria_saida_id' => (int)($_GET['categoria_saida_id'] ?? 0),
        'subcategoria_financeira_id' => (int)($_GET['subcategoria_financeira_id'] ?? 0),
        'forma_pagamento' => trim((string)($_GET['forma_pagamento'] ?? 'todas')),
        'busca' => trim((string)($_GET['busca'] ?? '')),
    ];

    $filtrosEntradas = $filtros;
    $filtrosEntradas['natureza'] = 'entrada';

    $filtrosSaidas = $filtros;
    $filtrosSaidas['natureza'] = 'saida';

    $movimentos = consultarMovimentosFinanceirosFiltrados($filtros);
    $movimentosEntradas = consultarMovimentosFinanceirosFiltrados($filtrosEntradas);
    $movimentosSaidas = consultarMovimentosFinanceirosFiltrados($filtrosSaidas);

    jsonResponse([
        'ok' => true,
        'usuario' => $user,
        'filtros' => $filtros,
        'setores' => listarSetoresAtivos(),
        'categorias' => listarCategoriasSaida(),
        'subcategorias' => listarSubcategoriasFinanceiras(),
        'resumo' => resumirMovimentosFinanceiros($movimentos),
        'resumo_entradas_filtradas' => resumirMovimentosFinanceiros($movimentosEntradas),
        'resumo_saidas_filtradas' => resumirMovimentosFinanceiros($movimentosSaidas),
        'movimentos' => $movimentos,
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
