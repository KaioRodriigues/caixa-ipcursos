<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../libs/Relatorios.php';

$user = adminUserOrFail();

function h(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function moedaRelatorio(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

$modo = (string)($_GET['modo'] ?? 'detalhado');
$modo = in_array($modo, ['detalhado', 'resumido', 'financeiro', 'saidas_setor', 'saidas_categoria'], true) ? $modo : 'detalhado';
$relatorio = relatorioFinanceiroCompleto($_GET);
$filtros = $relatorio['filtros'];
$resumo = $relatorio['resumo'];

$nomeArquivo = sprintf('relatorio-%s-%s.xls', $modo, date('Ymd-His'));
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename=' . $nomeArquivo);

echo "<html><head><meta charset='UTF-8'></head><body>";
echo '<table border="1" cellspacing="0" cellpadding="6">';
echo '<tr><th colspan="6">Relatorio Financeiro - IP Cursos</th></tr>';
echo '<tr><td colspan="6">Periodo: ' . h($filtros['data_inicio']) . ' ate ' . h($filtros['data_fim']) . '</td></tr>';
echo '<tr><td colspan="6">Gerado por: ' . h((string)$user['nome']) . ' em ' . h(date('d/m/Y H:i')) . '</td></tr>';
echo '<tr><td colspan="6">Natureza: ' . h((string)$filtros['natureza']) . ' | Forma: ' . h((string)$filtros['forma_pagamento']) . ' | Categoria: ' . h((string)$filtros['categoria']) . ' | Tipo: ' . h((string)$filtros['tipo_item']) . '</td></tr>';
echo '<tr><td colspan="6">Colaborador: ' . h((string)$filtros['colaborador']) . ' | Parcelado: ' . h((string)$filtros['parcelado']) . ' | Busca: ' . h((string)$filtros['busca']) . '</td></tr>';
echo '</table><br>';

echo '<table border="1" cellspacing="0" cellpadding="6">';
echo '<tr><th>Total Entradas</th><th>Total Saidas</th><th>Saldo</th><th>Quantidade</th><th>Pix</th><th>Dinheiro</th><th>Debito</th><th>Credito</th><th>Deposito</th></tr>';
echo '<tr>';
echo '<td>' . h(moedaRelatorio((float)$resumo['entradas'])) . '</td>';
echo '<td>' . h(moedaRelatorio((float)$resumo['saidas'])) . '</td>';
echo '<td>' . h(moedaRelatorio((float)$resumo['saldo'])) . '</td>';
echo '<td>' . (int)$resumo['quantidade'] . '</td>';
echo '<td>' . h(moedaRelatorio((float)$resumo['formas']['pix'])) . '</td>';
echo '<td>' . h(moedaRelatorio((float)$resumo['formas']['dinheiro'])) . '</td>';
echo '<td>' . h(moedaRelatorio((float)$resumo['formas']['debito'])) . '</td>';
echo '<td>' . h(moedaRelatorio((float)$resumo['formas']['credito'])) . '</td>';
echo '<td>' . h(moedaRelatorio((float)$resumo['formas']['deposito'])) . '</td>';
echo '</tr>';
echo '</table><br>';

if ($modo === 'financeiro') {
    $modo = 'detalhado';
}

if ($modo === 'saidas_setor') {
    echo '<table border="1" cellspacing="0" cellpadding="6">';
    echo '<tr><th colspan="3">Saidas por Setor</th></tr>';
    echo '<tr><th>Setor</th><th>Total</th><th>Quantidade</th></tr>';
    foreach ($relatorio['saidas_por_setor'] as $row) {
        echo '<tr>';
        echo '<td>' . h((string)$row['setor']) . '</td>';
        echo '<td>' . h(moedaRelatorio((float)$row['total'])) . '</td>';
        echo '<td>' . (int)$row['quantidade'] . '</td>';
        echo '</tr>';
    }
    echo '</table>';
} elseif ($modo === 'saidas_categoria') {
    echo '<table border="1" cellspacing="0" cellpadding="6">';
    echo '<tr><th colspan="4">Saidas por Categoria</th></tr>';
    echo '<tr><th>Categoria</th><th>Setor</th><th>Total</th><th>Quantidade</th></tr>';
    foreach ($relatorio['saidas_por_categoria'] as $row) {
        echo '<tr>';
        echo '<td>' . h((string)$row['categoria']) . '</td>';
        echo '<td>' . h((string)$row['setor']) . '</td>';
        echo '<td>' . h(moedaRelatorio((float)$row['total'])) . '</td>';
        echo '<td>' . (int)$row['quantidade'] . '</td>';
        echo '</tr>';
    }
    echo '</table>';
} elseif ($modo === 'resumido') {
    echo '<table border="1" cellspacing="0" cellpadding="6">';
    echo '<tr><th colspan="5">Resumo por Colaborador</th></tr>';
    echo '<tr><th>Colaborador</th><th>Entradas</th><th>Saidas</th><th>Saldo</th><th>Quantidade</th></tr>';
    foreach ($relatorio['resumo_colaborador'] as $row) {
        echo '<tr>';
        echo '<td>' . h((string)$row['colaborador']) . '</td>';
        echo '<td>' . h(moedaRelatorio((float)$row['entradas'])) . '</td>';
        echo '<td>' . h(moedaRelatorio((float)$row['saidas'])) . '</td>';
        echo '<td>' . h(moedaRelatorio((float)$row['saldo'])) . '</td>';
        echo '<td>' . (int)$row['quantidade'] . '</td>';
        echo '</tr>';
    }
    echo '</table><br>';

    echo '<table border="1" cellspacing="0" cellpadding="6">';
    echo '<tr><th colspan="4">Resumo por Forma</th></tr>';
    echo '<tr><th>Forma</th><th>Entradas</th><th>Saidas</th><th>Total</th></tr>';
    foreach ($relatorio['resumo_forma'] as $row) {
        echo '<tr>';
        echo '<td>' . h((string)$row['forma_pagamento']) . '</td>';
        echo '<td>' . h(moedaRelatorio((float)$row['entradas'])) . '</td>';
        echo '<td>' . h(moedaRelatorio((float)$row['saidas'])) . '</td>';
        echo '<td>' . h(moedaRelatorio((float)$row['total'])) . '</td>';
        echo '</tr>';
    }
    echo '</table><br>';

    echo '<table border="1" cellspacing="0" cellpadding="6">';
    echo '<tr><th colspan="4">Resumo por Categoria</th></tr>';
    echo '<tr><th>Categoria</th><th>Tipo</th><th>Total</th><th>Quantidade</th></tr>';
    foreach ($relatorio['resumo_categoria'] as $row) {
        echo '<tr>';
        echo '<td>' . h((string)$row['tipo_categoria']) . '</td>';
        echo '<td>' . h((string)$row['tipo_item']) . '</td>';
        echo '<td>' . h(moedaRelatorio((float)$row['total'])) . '</td>';
        echo '<td>' . (int)$row['quantidade'] . '</td>';
        echo '</tr>';
    }
    echo '</table>';
} else {
    echo '<table border="1" cellspacing="0" cellpadding="6">';
    echo '<tr><th>Data</th><th>Natureza</th><th>Categoria</th><th>Tipo</th><th>Descricao</th><th>Valor</th><th>Forma</th><th>Parcelado</th><th>Parcela</th><th>Colaborador</th><th>Data criacao</th></tr>';
    foreach ($relatorio['detalhes']['registros'] as $row) {
        echo '<tr>';
        echo '<td>' . h((string)$row['data_movimento']) . '</td>';
        echo '<td>' . h((string)$row['natureza']) . '</td>';
        echo '<td>' . h((string)$row['tipo_categoria']) . '</td>';
        echo '<td>' . h((string)$row['tipo_item']) . '</td>';
        echo '<td>' . h((string)$row['descricao']) . '</td>';
        echo '<td>' . h(moedaRelatorio((float)$row['valor'])) . '</td>';
        echo '<td>' . h((string)$row['forma_pagamento']) . '</td>';
        echo '<td>' . ($row['parcelado'] ? 'Sim' : 'Nao') . '</td>';
        echo '<td>' . h((string)$row['parcela_label']) . '</td>';
        echo '<td>' . h((string)$row['colaborador']) . '</td>';
        echo '<td>' . h((string)$row['data_criacao']) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
}

echo '</body></html>';
