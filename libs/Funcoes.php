<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Calculos.php';
require_once __DIR__ . '/ExcelIntegration.php';

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonInput(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function validarMovimento(array $input): array
{
    $erros = [];

    if (empty($input['data_movimento'])) {
        $erros[] = 'Data do movimento e obrigatoria.';
    }

    if (!in_array($input['natureza'] ?? '', ['entrada', 'saida'], true)) {
        $erros[] = 'Natureza invalida.';
    }

    $valor = isset($input['valor']) ? (float)$input['valor'] : 0;
    if ($valor <= 0) {
        $erros[] = 'Valor deve ser maior que zero.';
    }

    if (($input['natureza'] ?? '') === 'entrada') {
        $tipoCategoria = (string)($input['tipo_categoria'] ?? '');
        if ($tipoCategoria === '') {
            $erros[] = 'Tipo de entrada e obrigatorio.';
        }

        if ($tipoCategoria === 'Outros' && trim((string)($input['tipo_personalizado'] ?? '')) === '') {
            $erros[] = 'Ao selecionar Outros, informe o tipo personalizado.';
        }
    }

    return $erros;
}

function resolverTipoItem(array $input): array
{
    $tipoCategoria = trim((string)($input['tipo_categoria'] ?? 'Outros'));
    $tipoPersonalizado = trim((string)($input['tipo_personalizado'] ?? ''));

    if (($input['natureza'] ?? '') === 'saida') {
        $tipoCategoria = $tipoCategoria !== '' ? $tipoCategoria : 'Saida';
        return [$tipoCategoria, $tipoCategoria];
    }

    if ($tipoCategoria === 'Outros' && $tipoPersonalizado !== '') {
        return [$tipoCategoria, $tipoPersonalizado];
    }

    return [$tipoCategoria !== '' ? $tipoCategoria : 'Outros', $tipoCategoria !== '' ? $tipoCategoria : 'Outros'];
}

function persistirMovimento(PDO $pdo, array $input, string $colaboradorNome): array
{
    $parcelado = !empty($input['parcelado']) ? 1 : 0;
    $totalParcelas = max(1, (int)($input['total_parcelas'] ?? 1));
    $forma = Calculos::normalizarFormaPagamento((string)($input['forma_pagamento'] ?? 'Pix'));
    [$tipoCategoria, $tipoItem] = resolverTipoItem($input);

    $sql = 'INSERT INTO caixa_movimento
        (data_movimento, natureza, tipo_categoria, tipo_item, descricao, valor, forma_pagamento, parcelado, parcela_atual, total_parcelas, colaborador)
        VALUES
        (:data_movimento, :natureza, :tipo_categoria, :tipo_item, :descricao, :valor, :forma_pagamento, :parcelado, :parcela_atual, :total_parcelas, :colaborador)';

    $stmt = $pdo->prepare($sql);
    $datasSincronizadas = [];

    if ($parcelado === 1 && $forma === 'Credito' && ($input['natureza'] ?? 'entrada') === 'entrada' && $totalParcelas > 1) {
        $parcelas = Calculos::gerarParcelas((string)$input['data_movimento'], (float)$input['valor'], $totalParcelas);
        foreach ($parcelas as $parcela) {
            $stmt->execute([
                ':data_movimento' => $parcela['data_movimento'],
                ':natureza' => $input['natureza'],
                ':tipo_categoria' => $tipoCategoria,
                ':tipo_item' => $tipoItem,
                ':descricao' => $input['descricao'] ?: 'Sem descricao',
                ':valor' => $parcela['valor'],
                ':forma_pagamento' => $forma,
                ':parcelado' => 1,
                ':parcela_atual' => $parcela['parcela_atual'],
                ':total_parcelas' => $parcela['total_parcelas'],
                ':colaborador' => $colaboradorNome,
            ]);
            $datasSincronizadas[$parcela['data_movimento']] = true;
        }
    } else {
        $stmt->execute([
            ':data_movimento' => $input['data_movimento'],
            ':natureza' => $input['natureza'],
            ':tipo_categoria' => $tipoCategoria,
            ':tipo_item' => $tipoItem,
            ':descricao' => $input['descricao'] ?: 'Sem descricao',
            ':valor' => (float)$input['valor'],
            ':forma_pagamento' => $forma,
            ':parcelado' => 0,
            ':parcela_atual' => 1,
            ':total_parcelas' => 1,
            ':colaborador' => $colaboradorNome,
        ]);
        $datasSincronizadas[(string)$input['data_movimento']] = true;
    }

    return array_keys($datasSincronizadas);
}

function salvarMovimento(array $input, string $colaboradorNome): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $datas = persistirMovimento($pdo, $input, $colaboradorNome);
        $pdo->commit();
        return $datas;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function buscarMovimentoPorId(int $id): ?array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM caixa_movimento WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $movimento = $stmt->fetch();
    return $movimento ?: null;
}

function movimentoEhGrupoParcelado(array $movimento): bool
{
    return (int)($movimento['parcelado'] ?? 0) === 1
        && (int)($movimento['total_parcelas'] ?? 1) > 1
        && ($movimento['natureza'] ?? '') === 'entrada'
        && Calculos::normalizarFormaPagamento((string)($movimento['forma_pagamento'] ?? '')) === 'Credito';
}

function listarMovimentosRelacionados(array $movimento): array
{
    $pdo = db();

    if (!movimentoEhGrupoParcelado($movimento)) {
        return [$movimento];
    }

    $stmt = $pdo->prepare('SELECT * FROM caixa_movimento
        WHERE parcelado = 1
          AND natureza = :natureza
          AND forma_pagamento = :forma_pagamento
          AND descricao = :descricao
          AND colaborador = :colaborador
          AND total_parcelas = :total_parcelas
          AND tipo_item = :tipo_item
          AND data_criacao = :data_criacao
        ORDER BY parcela_atual ASC, id ASC');
    $stmt->execute([
        ':natureza' => $movimento['natureza'],
        ':forma_pagamento' => $movimento['forma_pagamento'],
        ':descricao' => $movimento['descricao'],
        ':colaborador' => $movimento['colaborador'],
        ':total_parcelas' => (int)$movimento['total_parcelas'],
        ':tipo_item' => $movimento['tipo_item'],
        ':data_criacao' => $movimento['data_criacao'],
    ]);

    $rows = $stmt->fetchAll();
    return $rows ?: [$movimento];
}

function datasDosMovimentos(array $movimentos): array
{
    $datas = [];
    foreach ($movimentos as $movimento) {
        $dataMovimento = (string)($movimento['data_movimento'] ?? '');
        if ($dataMovimento !== '') {
            $datas[$dataMovimento] = true;
        }
    }

    return array_keys($datas);
}

function montarPayloadMovimentoAtualizado(array $movimentoOriginal, array $input): array
{
    $tipoCategoria = trim((string)($input['tipo_categoria'] ?? (string)$movimentoOriginal['tipo_categoria']));
    $tipoPersonalizado = trim((string)($input['tipo_personalizado'] ?? ''));

    if ($tipoCategoria === '' && ($movimentoOriginal['natureza'] ?? '') === 'saida') {
        $tipoCategoria = (string)$movimentoOriginal['tipo_item'];
    }

    return [
        'data_movimento' => (string)($input['data_movimento'] ?? $movimentoOriginal['data_movimento']),
        'natureza' => (string)($input['natureza'] ?? $movimentoOriginal['natureza']),
        'tipo_categoria' => $tipoCategoria !== '' ? $tipoCategoria : (string)$movimentoOriginal['tipo_categoria'],
        'tipo_personalizado' => $tipoPersonalizado !== '' ? $tipoPersonalizado : ((string)($movimentoOriginal['tipo_categoria'] ?? '') === 'Outros' ? (string)$movimentoOriginal['tipo_item'] : ''),
        'descricao' => trim((string)($input['descricao'] ?? $movimentoOriginal['descricao'])),
        'valor' => isset($input['valor']) ? (float)$input['valor'] : (float)$movimentoOriginal['valor'],
        'forma_pagamento' => (string)($input['forma_pagamento'] ?? $movimentoOriginal['forma_pagamento']),
        'parcelado' => isset($input['parcelado']) ? (bool)$input['parcelado'] : ((int)$movimentoOriginal['parcelado'] === 1),
        'total_parcelas' => isset($input['total_parcelas']) ? (int)$input['total_parcelas'] : (int)$movimentoOriginal['total_parcelas'],
    ];
}

function atualizarMovimentoPorId(int $id, array $input): array
{
    $movimento = buscarMovimentoPorId($id);
    if (!$movimento) {
        throw new RuntimeException('Movimento nao encontrado.');
    }

    $relacionados = listarMovimentosRelacionados($movimento);
    $datasAntigas = datasDosMovimentos($relacionados);
    $payload = montarPayloadMovimentoAtualizado($movimento, $input);

    $erros = validarMovimento($payload);
    if ($erros) {
        throw new InvalidArgumentException(implode(' | ', $erros));
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $deveRecriar = count($relacionados) > 1
            || (!empty($payload['parcelado'])
                && ($payload['natureza'] ?? '') === 'entrada'
                && Calculos::normalizarFormaPagamento((string)($payload['forma_pagamento'] ?? '')) === 'Credito'
                && (int)($payload['total_parcelas'] ?? 1) > 1);

        if ($deveRecriar) {
            $ids = array_map(static fn(array $row): int => (int)$row['id'], $relacionados);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmtDelete = $pdo->prepare("DELETE FROM caixa_movimento WHERE id IN ({$placeholders})");
            $stmtDelete->execute($ids);
            $datasNovas = persistirMovimento($pdo, $payload, (string)$movimento['colaborador']);
        } else {
            [$tipoCategoria, $tipoItem] = resolverTipoItem($payload);
            $stmtUpdate = $pdo->prepare('UPDATE caixa_movimento
                SET data_movimento = :data_movimento,
                    natureza = :natureza,
                    tipo_categoria = :tipo_categoria,
                    tipo_item = :tipo_item,
                    descricao = :descricao,
                    valor = :valor,
                    forma_pagamento = :forma_pagamento,
                    parcelado = :parcelado,
                    parcela_atual = :parcela_atual,
                    total_parcelas = :total_parcelas
                WHERE id = :id');
            $stmtUpdate->execute([
                ':data_movimento' => $payload['data_movimento'],
                ':natureza' => $payload['natureza'],
                ':tipo_categoria' => $tipoCategoria,
                ':tipo_item' => $tipoItem,
                ':descricao' => $payload['descricao'],
                ':valor' => (float)$payload['valor'],
                ':forma_pagamento' => Calculos::normalizarFormaPagamento((string)$payload['forma_pagamento']),
                ':parcelado' => 0,
                ':parcela_atual' => 1,
                ':total_parcelas' => 1,
                ':id' => $id,
            ]);
            $datasNovas = [(string)$payload['data_movimento']];
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return array_values(array_unique([...$datasAntigas, ...$datasNovas]));
}

function excluirMovimentoPorId(int $id): array
{
    $movimento = buscarMovimentoPorId($id);
    if (!$movimento) {
        throw new RuntimeException('Movimento nao encontrado.');
    }

    $relacionados = listarMovimentosRelacionados($movimento);
    $datas = datasDosMovimentos($relacionados);
    $ids = array_map(static fn(array $row): int => (int)$row['id'], $relacionados);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmtDelete = $pdo->prepare("DELETE FROM caixa_movimento WHERE id IN ({$placeholders})");
        $stmtDelete->execute($ids);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return $datas;
}

function listarMovimentos(?string $dataFiltro): array
{
    $pdo = db();

    if (!empty($dataFiltro)) {
        $stmt = $pdo->prepare('SELECT * FROM caixa_movimento WHERE data_movimento = :data ORDER BY id DESC');
        $stmt->execute([':data' => $dataFiltro]);
        return $stmt->fetchAll();
    }

    $stmt = $pdo->query('SELECT * FROM caixa_movimento ORDER BY data_movimento DESC, id DESC LIMIT 300');
    return $stmt->fetchAll();
}

function resumoDia(string $data): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT natureza, forma_pagamento, valor FROM caixa_movimento WHERE data_movimento = :data');
    $stmt->execute([':data' => $data]);
    $rows = $stmt->fetchAll();

    $entradas = 0.0;
    $saidas = 0.0;
    $detalhado = [
        'dinheiro' => 0.0,
        'deposito' => 0.0,
        'pix' => 0.0,
        'debito' => 0.0,
        'credito' => 0.0,
    ];

    foreach ($rows as $r) {
        $valor = (float)$r['valor'];
        if ($r['natureza'] === 'entrada') {
            $entradas += $valor;
            $key = strtolower($r['forma_pagamento']);
            if ($key === 'dinheiro') {
                $detalhado['dinheiro'] += $valor;
            } elseif ($key === 'deposito') {
                $detalhado['deposito'] += $valor;
            } elseif ($key === 'pix') {
                $detalhado['pix'] += $valor;
            } elseif ($key === 'debito') {
                $detalhado['debito'] += $valor;
            } elseif ($key === 'credito') {
                $detalhado['credito'] += $valor;
            }
        } else {
            $saidas += $valor;
        }
    }

    return [
        'entradas' => round($entradas, 2),
        'saidas' => round($saidas, 2),
        'saldo' => round($entradas - $saidas, 2),
        'detalhado' => array_map(static fn($v) => round((float)$v, 2), $detalhado),
    ];
}

function resumoCartoes(string $dataReferencia): array
{
    $pdo = db();

    $inicioMes = (new DateTimeImmutable($dataReferencia))->modify('first day of this month')->format('Y-m-d');
    $fimMes = (new DateTimeImmutable($dataReferencia))->modify('last day of this month')->format('Y-m-d');

    $stmtMes = $pdo->prepare("SELECT COALESCE(SUM(valor), 0) AS total FROM caixa_movimento
        WHERE natureza='entrada' AND forma_pagamento='Credito' AND data_movimento BETWEEN :ini AND :fim");
    $stmtMes->execute([':ini' => $inicioMes, ':fim' => $fimMes]);
    $mes = (float)$stmtMes->fetchColumn();

    $stmtTotal = $pdo->prepare("SELECT COALESCE(SUM(valor), 0) AS total FROM caixa_movimento
        WHERE natureza='entrada' AND forma_pagamento='Credito' AND data_movimento >= :hoje");
    $stmtTotal->execute([':hoje' => $dataReferencia]);
    $total = (float)$stmtTotal->fetchColumn();

    return ['mes' => round($mes, 2), 'total' => round($total, 2)];
}

function dadosGrafico(string $dataReferencia, string $visao): array
{
    $pdo = db();
    $ref = new DateTimeImmutable($dataReferencia);

    if ($visao === 'ano') {
        $labels = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
        $entradas = array_fill(0, 12, 0.0);
        $saidas = array_fill(0, 12, 0.0);

        $stmt = $pdo->prepare("SELECT MONTH(data_movimento) AS mes, natureza, COALESCE(SUM(valor),0) AS total
            FROM caixa_movimento
            WHERE YEAR(data_movimento)=:ano
            GROUP BY MONTH(data_movimento), natureza");
        $stmt->execute([':ano' => (int)$ref->format('Y')]);

        foreach ($stmt->fetchAll() as $row) {
            $mes = (int)$row['mes'];
            if ($row['natureza'] === 'entrada') {
                $entradas[$mes - 1] = round((float)$row['total'], 2);
            } else {
                $saidas[$mes - 1] = round((float)$row['total'], 2);
            }
        }

        $saldo = [];
        for ($i = 0; $i < 12; $i++) {
            $saldo[] = round($entradas[$i] - $saidas[$i], 2);
        }

        return ['labels' => $labels, 'entradas' => $entradas, 'saidas' => $saidas, 'saldo' => $saldo];
    }

    $diasNoMes = (int)$ref->format('t');
    $labels = range(1, $diasNoMes);
    $entradas = array_fill(0, $diasNoMes, 0.0);
    $saidas = array_fill(0, $diasNoMes, 0.0);

    $stmt = $pdo->prepare("SELECT DAY(data_movimento) AS dia, natureza, COALESCE(SUM(valor),0) AS total
        FROM caixa_movimento
        WHERE YEAR(data_movimento)=:ano AND MONTH(data_movimento)=:mes
        GROUP BY DAY(data_movimento), natureza");
    $stmt->execute([
        ':ano' => (int)$ref->format('Y'),
        ':mes' => (int)$ref->format('m'),
    ]);

    foreach ($stmt->fetchAll() as $row) {
        $dia = (int)$row['dia'];
        if ($row['natureza'] === 'entrada') {
            $entradas[$dia - 1] = round((float)$row['total'], 2);
        } else {
            $saidas[$dia - 1] = round((float)$row['total'], 2);
        }
    }

    $saldo = [];
    for ($i = 0; $i < $diasNoMes; $i++) {
        $saldo[] = round($entradas[$i] - $saidas[$i], 2);
    }

    return ['labels' => $labels, 'entradas' => $entradas, 'saidas' => $saidas, 'saldo' => $saldo];
}

function formulaExpressao(array $valores): string
{
    if (count($valores) === 0) {
        return '';
    }

    $partes = array_map(static function (float $v): string {
        $txt = number_format($v, 2, '.', '');
        $txt = rtrim(rtrim($txt, '0'), '.');
        return $txt === '' ? '0' : $txt;
    }, $valores);

    return '=' . implode('+', $partes);
}

function consolidadoDiaExcel(string $data): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT natureza, forma_pagamento, valor, descricao FROM caixa_movimento WHERE data_movimento = :data ORDER BY id ASC');
    $stmt->execute([':data' => $data]);
    $rows = $stmt->fetchAll();

    $resumo = [
        'dinheiro' => 0.0,
        'deposito' => 0.0,
        'pix' => 0.0,
        'debito' => 0.0,
        'credito' => 0.0,
        'saida' => 0.0,
    ];

    $componentes = [
        'dinheiro' => [],
        'deposito' => [],
        'pix' => [],
        'debito' => [],
        'credito' => [],
        'saida' => [],
    ];

    $descricaoPartes = [];
    $descricaoItens = [];

    foreach ($rows as $r) {
        $valor = (float)$r['valor'];

        if ($r['natureza'] === 'saida') {
            $resumo['saida'] += $valor;
            $componentes['saida'][] = $valor;
        } else {
            $forma = strtolower($r['forma_pagamento']);
            if ($forma === 'dinheiro') {
                $resumo['dinheiro'] += $valor;
                $componentes['dinheiro'][] = $valor;
            } elseif ($forma === 'deposito') {
                $resumo['deposito'] += $valor;
                $componentes['deposito'][] = $valor;
            } elseif ($forma === 'pix') {
                $resumo['pix'] += $valor;
                $componentes['pix'][] = $valor;
            } elseif ($forma === 'debito') {
                $resumo['debito'] += $valor;
                $componentes['debito'][] = $valor;
            } elseif ($forma === 'credito') {
                $resumo['credito'] += $valor;
                $componentes['credito'][] = $valor;
            }
        }

        $textoDescricao = $r['natureza'] === 'saida'
            ? sprintf('Saida para %s%s (%s)', $r['descricao'], Calculos::moeda($valor), $r['forma_pagamento'])
            : sprintf('%s%s (%s)', $r['descricao'], Calculos::moeda($valor), $r['forma_pagamento']);

        $descricaoPartes[] = $textoDescricao;
        $descricaoItens[] = [
            'texto' => $textoDescricao,
            'cor' => $r['natureza'] === 'saida' ? 'FF0000' : '000000',
        ];
    }

    $totalEntradas = $resumo['dinheiro'] + $resumo['deposito'] + $resumo['pix'] + $resumo['debito'] + $resumo['credito'];
    $total = $totalEntradas - $resumo['saida'];

    $meses = [
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Marco', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
        7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
    ];

    $dt = new DateTimeImmutable($data);

    return [
        'data_movimento' => $data,
        'dia' => (int)$dt->format('d'),
        'aba' => $meses[(int)$dt->format('n')],
        'dinheiro' => round($resumo['dinheiro'], 2),
        'deposito' => round($resumo['deposito'], 2),
        'pix' => round($resumo['pix'], 2),
        'debito' => round($resumo['debito'], 2),
        'credito' => round($resumo['credito'], 2),
        'saida' => round($resumo['saida'], 2),
        'total' => round($total, 2),
        'descricao' => implode(', ', $descricaoPartes),
        'descricao_itens' => $descricaoItens,
        'tem_saida' => $resumo['saida'] > 0,
        'formulas' => [
            'dinheiro' => formulaExpressao($componentes['dinheiro']),
            'deposito' => formulaExpressao($componentes['deposito']),
            'pix' => formulaExpressao($componentes['pix']),
            'debito' => formulaExpressao($componentes['debito']),
            'credito' => formulaExpressao($componentes['credito']),
            'saida' => formulaExpressao($componentes['saida']),
        ],
    ];
}

function sincronizarDiaNoExcel(string $data): array
{
    $excel = new ExcelIntegration();
    $payload = consolidadoDiaExcel($data);
    return $excel->atualizarDia($payload);
}

function historicoVendasCartao(string $dataReferencia): array
{
    $pdo = db();

    $sql = "SELECT
            MIN(data_movimento) AS data_venda,
            MAX(data_movimento) AS data_termino,
            MAX(total_parcelas) AS total_parcelas,
            ROUND(SUM(valor), 2) AS valor_total,
            ROUND(SUM(valor) / NULLIF(MAX(total_parcelas), 0), 2) AS valor_parcela,
            ROUND(SUM(CASE WHEN data_movimento > :data_ref_falta THEN valor ELSE 0 END), 2) AS valor_falta,
            ROUND(SUM(CASE WHEN data_movimento <= :data_ref_recebido THEN valor ELSE 0 END), 2) AS valor_recebido,
            MAX(descricao) AS descricao,
            MAX(colaborador) AS colaborador,
            MAX(tipo_item) AS tipo_item,
            MAX(parcelado) AS parcelado
        FROM caixa_movimento
        WHERE natureza = 'entrada'
          AND forma_pagamento = 'Credito'
        GROUP BY
            CASE
                WHEN parcelado = 1 THEN CONCAT(
                    COALESCE(DATE_FORMAT(data_criacao, '%Y-%m-%d %H:%i:%s'), ''),
                    '|', COALESCE(descricao, ''),
                    '|', COALESCE(colaborador, ''),
                    '|', COALESCE(total_parcelas, 1),
                    '|', COALESCE(tipo_item, '')
                )
                ELSE CONCAT('AVISTA|', id)
            END
        ORDER BY data_venda DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':data_ref_falta' => $dataReferencia,
        ':data_ref_recebido' => $dataReferencia,
    ]);
    $rows = $stmt->fetchAll();

    return array_map(static function (array $r): array {
        return [
            'data_venda' => (string)$r['data_venda'],
            'data_termino' => (string)$r['data_termino'],
            'total_parcelas' => (int)$r['total_parcelas'],
            'valor_parcela' => (float)$r['valor_parcela'],
            'valor_total' => (float)$r['valor_total'],
            'valor_falta' => (float)$r['valor_falta'],
            'valor_recebido' => (float)$r['valor_recebido'],
            'descricao' => (string)$r['descricao'],
            'tipo_item' => (string)$r['tipo_item'],
            'colaborador' => (string)$r['colaborador'],
            'parcelado' => (int)$r['parcelado'] === 1,
        ];
    }, $rows);
}
