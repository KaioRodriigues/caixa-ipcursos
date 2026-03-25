<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

function relatorioNormalizarFiltros(array $input): array
{
    $hoje = new DateTimeImmutable('today');
    $inicioPadrao = $hoje->modify('first day of this month')->format('Y-m-d');
    $fimPadrao = $hoje->format('Y-m-d');

    $dataInicio = (string)($input['data_inicio'] ?? $inicioPadrao);
    $dataFim = (string)($input['data_fim'] ?? $fimPadrao);

    $dtInicio = DateTimeImmutable::createFromFormat('Y-m-d', $dataInicio) ?: new DateTimeImmutable($inicioPadrao);
    $dtFim = DateTimeImmutable::createFromFormat('Y-m-d', $dataFim) ?: new DateTimeImmutable($fimPadrao);

    if ($dtInicio > $dtFim) {
        [$dtInicio, $dtFim] = [$dtFim, $dtInicio];
    }

    $naturzasValidas = ['todos', 'entrada', 'saida'];
    $formasValidas = ['todas', 'Pix', 'Dinheiro', 'Debito', 'Credito', 'Deposito'];
    $parceladoValido = ['todos', 'parcelado', 'avista'];
    $exibicaoCreditoValida = ['baixa_credito', 'venda_total', 'vendas_parcelas'];
    $graficosValidos = ['entradas_saidas', 'saldo', 'formas_entrada', 'colaborador_entradas', 'saidas_setor', 'saidas_categoria', 'evolucao_diaria', 'evolucao_mensal'];
    $agrupamentosValidos = ['dia', 'mes', 'ano'];

    $natureza = (string)($input['natureza'] ?? 'todos');
    if (!in_array($natureza, $naturzasValidas, true)) {
        $natureza = 'todos';
    }

    $forma = (string)($input['forma_pagamento'] ?? 'todas');
    if (!in_array($forma, $formasValidas, true)) {
        $forma = 'todas';
    }

    $parcelado = (string)($input['parcelado'] ?? 'todos');
    if (!in_array($parcelado, $parceladoValido, true)) {
        $parcelado = 'todos';
    }

    $exibicaoCredito = (string)($input['exibicao_credito'] ?? 'baixa_credito');
    if (!in_array($exibicaoCredito, $exibicaoCreditoValida, true)) {
        $exibicaoCredito = 'baixa_credito';
    }

    $tipoGrafico = (string)($input['tipo_grafico'] ?? 'entradas_saidas');
    if (!in_array($tipoGrafico, $graficosValidos, true)) {
        $tipoGrafico = 'entradas_saidas';
    }

    $graficoAgrupamento = (string)($input['grafico_agrupamento'] ?? ($input['agrupamento'] ?? 'dia'));
    if (!in_array($graficoAgrupamento, $agrupamentosValidos, true)) {
        $graficoAgrupamento = 'dia';
    }

    if ($tipoGrafico === 'evolucao_diaria') {
        $tipoGrafico = 'entradas_saidas';
        $graficoAgrupamento = 'dia';
    }
    if ($tipoGrafico === 'evolucao_mensal') {
        $tipoGrafico = 'entradas_saidas';
        $graficoAgrupamento = 'mes';
    }

    $pagina = max(1, (int)($input['pagina'] ?? 1));
    $limite = max(10, min(200, (int)($input['limite'] ?? 100)));

    return [
        'data_inicio' => $dtInicio->format('Y-m-d'),
        'data_fim' => $dtFim->format('Y-m-d'),
        'colaborador' => trim((string)($input['colaborador'] ?? '')),
        'natureza' => $natureza,
        'forma_pagamento' => $forma,
        'categoria' => trim((string)($input['categoria'] ?? '')),
        'tipo_item' => trim((string)($input['tipo_item'] ?? '')),
        'setor_id' => max(0, (int)($input['setor_id'] ?? 0)),
        'categoria_saida_id' => max(0, (int)($input['categoria_saida_id'] ?? 0)),
        'valor_min' => max(0, (float)($input['valor_min'] ?? 0)),
        'valor_max' => max(0, (float)($input['valor_max'] ?? 0)),
        'parcelado' => $parcelado,
        'exibicao_credito' => $exibicaoCredito,
        'busca' => trim((string)($input['busca'] ?? '')),
        'tipo_grafico' => $tipoGrafico,
        'grafico_agrupamento' => $graficoAgrupamento,
        'agrupamento' => $graficoAgrupamento,
        'pagina' => $pagina,
        'limite' => $limite,
    ];
}

function relatorioTipoRegistroCredito(array $filtros): array
{
    $modo = (string)($filtros['exibicao_credito'] ?? 'baixa_credito');
    if ($modo === 'venda_total') {
        return ['venda_parcelada', 'venda_credito_avista'];
    }
    if ($modo === 'vendas_parcelas') {
        return [];
    }
    return ['recebimento_parcela', 'recebimento_credito_avista'];
}

function relatorioBuildWhere(array $filtros, string $alias = '', bool $aplicarFiltroCredito = true): array
{
    $prefix = $alias !== '' ? $alias . '.' : '';
    $where = ["{$prefix}data_movimento BETWEEN :data_inicio AND :data_fim"];
    $params = [
        ':data_inicio' => $filtros['data_inicio'],
        ':data_fim' => $filtros['data_fim'],
    ];

    if ($filtros['colaborador'] !== '' && $filtros['colaborador'] !== 'todos') {
        $where[] = "{$prefix}colaborador = :colaborador";
        $params[':colaborador'] = $filtros['colaborador'];
    }

    if ($filtros['natureza'] !== 'todos') {
        $where[] = "{$prefix}natureza = :natureza";
        $params[':natureza'] = $filtros['natureza'];
    }

    if ($filtros['forma_pagamento'] !== 'todas') {
        $where[] = "{$prefix}forma_pagamento = :forma_pagamento";
        $params[':forma_pagamento'] = $filtros['forma_pagamento'];
    }

    if ($filtros['categoria'] !== '' && $filtros['categoria'] !== 'todas') {
        $where[] = "{$prefix}tipo_categoria = :categoria";
        $params[':categoria'] = $filtros['categoria'];
    }

    if ($filtros['tipo_item'] !== '' && $filtros['tipo_item'] !== 'todos') {
        $where[] = "{$prefix}tipo_item = :tipo_item";
        $params[':tipo_item'] = $filtros['tipo_item'];
    }

    if ((int)($filtros['setor_id'] ?? 0) > 0) {
        $where[] = "{$prefix}setor_id = :setor_id";
        $params[':setor_id'] = (int)$filtros['setor_id'];
    }

    if ((int)($filtros['categoria_saida_id'] ?? 0) > 0) {
        $where[] = "{$prefix}categoria_saida_id = :categoria_saida_id";
        $params[':categoria_saida_id'] = (int)$filtros['categoria_saida_id'];
    }

    if ((float)($filtros['valor_min'] ?? 0) > 0) {
        $where[] = "{$prefix}valor >= :valor_min";
        $params[':valor_min'] = (float)$filtros['valor_min'];
    }

    if ((float)($filtros['valor_max'] ?? 0) > 0) {
        $where[] = "{$prefix}valor <= :valor_max";
        $params[':valor_max'] = (float)$filtros['valor_max'];
    }

    if ($filtros['parcelado'] === 'parcelado') {
        $where[] = "{$prefix}parcelado = 1";
    }
    if ($filtros['parcelado'] === 'avista') {
        $where[] = "{$prefix}parcelado = 0";
    }

    if ($filtros['busca'] !== '') {
        $where[] = "{$prefix}descricao LIKE :busca";
        $params[':busca'] = '%' . $filtros['busca'] . '%';
    }

    $tiposCredito = $aplicarFiltroCredito ? relatorioTipoRegistroCredito($filtros) : [];
    if ($tiposCredito !== []) {
        $tiposSql = [];
        foreach ($tiposCredito as $indice => $tipoRegistro) {
            $chave = ':credito_tipo_' . $indice;
            $tiposSql[] = $chave;
            $params[$chave] = $tipoRegistro;
        }

        $where[] = sprintf(
            "(%sforma_pagamento <> 'Credito' OR %stipo_registro IN (%s))",
            $prefix,
            $prefix,
            implode(', ', $tiposSql)
        );
    }

    return [implode(' AND ', $where), $params];
}

function relatorioOptions(): array
{
    $pdo = db();

    $colaboradores = [];
    $stmtColab = $pdo->query("SELECT nome AS valor FROM usuarios WHERE ativo = 1 UNION SELECT DISTINCT colaborador AS valor FROM caixa_movimento ORDER BY valor");
    foreach ($stmtColab->fetchAll() as $row) {
        $valor = trim((string)$row['valor']);
        if ($valor !== '') {
            $colaboradores[] = $valor;
        }
    }

    $categorias = [];
    $stmtCategoria = $pdo->query("SELECT DISTINCT tipo_categoria FROM caixa_movimento ORDER BY tipo_categoria");
    foreach ($stmtCategoria->fetchAll() as $row) {
        $valor = trim((string)$row['tipo_categoria']);
        if ($valor !== '') {
            $categorias[] = $valor;
        }
    }

    $tipos = [];
    $stmtTipo = $pdo->query("SELECT DISTINCT tipo_item FROM caixa_movimento ORDER BY tipo_item");
    foreach ($stmtTipo->fetchAll() as $row) {
        $valor = trim((string)$row['tipo_item']);
        if ($valor !== '') {
            $tipos[] = $valor;
        }
    }

    return [
        'colaboradores' => $colaboradores,
        'categorias' => $categorias,
        'tipos_item' => $tipos,
        'setores' => array_map(static function (array $row): array {
            return [
                'id' => (int)$row['id'],
                'nome' => (string)$row['nome'],
            ];
        }, $pdo->query("SELECT id, nome FROM setores WHERE ativo = 1 ORDER BY nome ASC")->fetchAll()),
        'categorias_saida' => array_map(static function (array $row): array {
            return [
                'id' => (int)$row['id'],
                'nome' => (string)$row['nome'],
                'setor_id' => (int)$row['setor_id'],
            ];
        }, $pdo->query("SELECT id, nome, setor_id FROM categorias_saida ORDER BY nome ASC")->fetchAll()),
    ];
}

function relatorioResumo(array $filtros): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere($filtros, '', false);
    [$whereAlias, $paramsAlias] = relatorioBuildWhere($filtros, 'm');

    $sql = "SELECT
        COALESCE(SUM(CASE WHEN natureza = 'entrada' THEN valor ELSE 0 END), 0) AS entradas,
        COALESCE(SUM(CASE WHEN natureza = 'saida' THEN valor ELSE 0 END), 0) AS saidas,
        COUNT(*) AS quantidade,
        COALESCE(SUM(CASE WHEN natureza = 'entrada' AND forma_pagamento = 'Pix' THEN valor ELSE 0 END), 0) AS pix,
        COALESCE(SUM(CASE WHEN natureza = 'entrada' AND forma_pagamento = 'Dinheiro' THEN valor ELSE 0 END), 0) AS dinheiro,
        COALESCE(SUM(CASE WHEN natureza = 'entrada' AND forma_pagamento = 'Debito' THEN valor ELSE 0 END), 0) AS debito,
        COALESCE(SUM(CASE
            WHEN natureza = 'entrada'
             AND forma_pagamento = 'Credito'
             AND tipo_registro IN ('venda_parcelada', 'venda_credito_avista', 'padrao')
            THEN valor ELSE 0 END), 0) AS credito,
        COALESCE(SUM(CASE
            WHEN natureza = 'entrada'
             AND forma_pagamento = 'Credito'
             AND tipo_registro IN ('recebimento_parcela', 'recebimento_credito_avista')
            THEN valor ELSE 0 END), 0) AS baixa_credito,
        COALESCE(MAX(CASE WHEN natureza = 'entrada' THEN valor ELSE NULL END), 0) AS maior_entrada,
        COALESCE(MAX(CASE WHEN natureza = 'saida' THEN valor ELSE NULL END), 0) AS maior_saida
        FROM caixa_movimento
        WHERE {$where}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $base = $stmt->fetch() ?: [];

    $stmtDia = $pdo->prepare("SELECT data_movimento, COALESCE(SUM(CASE WHEN natureza='entrada' THEN valor ELSE 0 END), 0) AS total
        FROM caixa_movimento
        WHERE {$where}
        GROUP BY data_movimento
        ORDER BY total DESC, data_movimento DESC
        LIMIT 1");
    $stmtDia->execute($params);
    $diaMaior = $stmtDia->fetch() ?: null;

    $stmtForma = $pdo->prepare("SELECT forma_pagamento, COUNT(*) AS quantidade
        FROM caixa_movimento
        WHERE {$where}
        GROUP BY forma_pagamento
        ORDER BY quantidade DESC, forma_pagamento ASC
        LIMIT 1");
    $stmtForma->execute($params);
    $formaMais = $stmtForma->fetch() ?: null;

    $stmtColab = $pdo->prepare("SELECT colaborador, COUNT(*) AS quantidade
        FROM caixa_movimento
        WHERE {$where}
        GROUP BY colaborador
        ORDER BY quantidade DESC, colaborador ASC
        LIMIT 1");
    $stmtColab->execute($params);
    $colabMais = $stmtColab->fetch() ?: null;

    $stmtMaiorSaida = $pdo->prepare("SELECT
        m.valor,
        m.descricao,
        m.data_movimento,
        s.nome AS setor_nome,
        cs.nome AS categoria_saida_nome
        FROM caixa_movimento m
        LEFT JOIN setores s ON s.id = m.setor_id
        LEFT JOIN categorias_saida cs ON cs.id = m.categoria_saida_id
        WHERE {$whereAlias}
          AND m.natureza = 'saida'
        ORDER BY m.valor DESC, m.data_movimento DESC, m.id DESC
        LIMIT 1");
    $stmtMaiorSaida->execute($paramsAlias);
    $maiorSaidaDetalhe = $stmtMaiorSaida->fetch() ?: null;

    $stmtMaiorSetor = $pdo->prepare("SELECT
        COALESCE(s.nome, 'Sem setor') AS setor_nome,
        COALESCE(SUM(m.valor), 0) AS total
        FROM caixa_movimento m
        LEFT JOIN setores s ON s.id = m.setor_id
        WHERE {$whereAlias}
          AND m.natureza = 'saida'
        GROUP BY COALESCE(s.nome, 'Sem setor')
        ORDER BY total DESC, setor_nome ASC
        LIMIT 1");
    $stmtMaiorSetor->execute($paramsAlias);
    $maiorSetor = $stmtMaiorSetor->fetch() ?: null;

    $entradas = (float)($base['entradas'] ?? 0);
    $saidas = (float)($base['saidas'] ?? 0);

    return [
        'entradas' => round($entradas, 2),
        'saidas' => round($saidas, 2),
        'saldo' => round($entradas - $saidas, 2),
        'quantidade' => (int)($base['quantidade'] ?? 0),
        'formas' => [
            'pix' => round((float)($base['pix'] ?? 0), 2),
            'dinheiro' => round((float)($base['dinheiro'] ?? 0), 2),
            'debito' => round((float)($base['debito'] ?? 0), 2),
            'credito' => round((float)($base['credito'] ?? 0), 2),
            'baixa_credito' => round((float)($base['baixa_credito'] ?? 0), 2),
        ],
        'indicadores' => [
            'maior_entrada' => round((float)($base['maior_entrada'] ?? 0), 2),
            'maior_saida' => round((float)($base['maior_saida'] ?? 0), 2),
            'dia_maior_faturamento' => $diaMaior ? [
                'data' => (string)$diaMaior['data_movimento'],
                'valor' => round((float)$diaMaior['total'], 2),
            ] : null,
            'forma_mais_utilizada' => $formaMais ? [
                'forma' => (string)$formaMais['forma_pagamento'],
                'quantidade' => (int)$formaMais['quantidade'],
            ] : null,
            'colaborador_mais_lancamentos' => $colabMais ? [
                'colaborador' => (string)$colabMais['colaborador'],
                'quantidade' => (int)$colabMais['quantidade'],
            ] : null,
            'maior_setor_saida' => $maiorSetor ? [
                'setor' => (string)$maiorSetor['setor_nome'],
                'total' => round((float)$maiorSetor['total'], 2),
            ] : null,
            'maior_saida_detalhe' => $maiorSaidaDetalhe ? [
                'valor' => round((float)$maiorSaidaDetalhe['valor'], 2),
                'descricao' => (string)$maiorSaidaDetalhe['descricao'],
                'data_movimento' => (string)$maiorSaidaDetalhe['data_movimento'],
                'setor' => (string)($maiorSaidaDetalhe['setor_nome'] ?? ''),
                'categoria' => (string)($maiorSaidaDetalhe['categoria_saida_nome'] ?? ''),
            ] : null,
        ],
    ];
}

function relatorioResumoColaborador(array $filtros): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere($filtros);

    $stmt = $pdo->prepare("SELECT
        colaborador,
        COALESCE(SUM(CASE WHEN natureza='entrada' THEN valor ELSE 0 END), 0) AS entradas,
        COALESCE(SUM(CASE WHEN natureza='saida' THEN valor ELSE 0 END), 0) AS saidas,
        COUNT(*) AS quantidade
        FROM caixa_movimento
        WHERE {$where}
        GROUP BY colaborador
        ORDER BY entradas DESC, colaborador ASC");
    $stmt->execute($params);

    return array_map(static function (array $row): array {
        $entradas = (float)$row['entradas'];
        $saidas = (float)$row['saidas'];
        return [
            'colaborador' => (string)$row['colaborador'],
            'entradas' => round($entradas, 2),
            'saidas' => round($saidas, 2),
            'saldo' => round($entradas - $saidas, 2),
            'quantidade' => (int)$row['quantidade'],
        ];
    }, $stmt->fetchAll());
}

function relatorioResumoForma(array $filtros): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere($filtros, '', false);

    $stmt = $pdo->prepare("SELECT
        forma_pagamento,
        COALESCE(SUM(CASE WHEN natureza='entrada' THEN valor ELSE 0 END), 0) AS entradas,
        COALESCE(SUM(CASE WHEN natureza='saida' THEN valor ELSE 0 END), 0) AS saidas
        FROM caixa_movimento
        WHERE {$where}
        GROUP BY forma_pagamento
        ORDER BY entradas DESC, forma_pagamento ASC");
    $stmt->execute($params);

    return array_map(static function (array $row): array {
        $entradas = (float)$row['entradas'];
        $saidas = (float)$row['saidas'];
        return [
            'forma_pagamento' => (string)$row['forma_pagamento'],
            'entradas' => round($entradas, 2),
            'saidas' => round($saidas, 2),
            'total' => round($entradas - $saidas, 2),
        ];
    }, $stmt->fetchAll());
}

function relatorioResumoCategoria(array $filtros): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere($filtros);

    $stmt = $pdo->prepare("SELECT
        tipo_categoria,
        tipo_item,
        COALESCE(SUM(valor), 0) AS total,
        COUNT(*) AS quantidade
        FROM caixa_movimento
        WHERE {$where}
        GROUP BY tipo_categoria, tipo_item
        ORDER BY total DESC, tipo_categoria ASC, tipo_item ASC");
    $stmt->execute($params);

    return array_map(static function (array $row): array {
        return [
            'tipo_categoria' => (string)$row['tipo_categoria'],
            'tipo_item' => (string)$row['tipo_item'],
            'total' => round((float)$row['total'], 2),
            'quantidade' => (int)$row['quantidade'],
        ];
    }, $stmt->fetchAll());
}

function relatorioSaidasPorSetor(array $filtros): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere(array_merge($filtros, ['natureza' => 'saida']), 'm');

    $stmt = $pdo->prepare("SELECT
        COALESCE(s.nome, 'Sem setor') AS setor,
        COALESCE(SUM(m.valor), 0) AS total,
        COUNT(*) AS quantidade
        FROM caixa_movimento m
        LEFT JOIN setores s ON s.id = m.setor_id
        WHERE {$where}
        GROUP BY COALESCE(s.nome, 'Sem setor')
        ORDER BY total DESC, setor ASC");
    $stmt->execute($params);

    return array_map(static function (array $row): array {
        return [
            'setor' => (string)$row['setor'],
            'total' => round((float)$row['total'], 2),
            'quantidade' => (int)$row['quantidade'],
        ];
    }, $stmt->fetchAll());
}

function relatorioSaidasPorCategoria(array $filtros): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere(array_merge($filtros, ['natureza' => 'saida']), 'm');

    $stmt = $pdo->prepare("SELECT
        COALESCE(cs.nome, m.tipo_item, 'Sem categoria') AS categoria,
        COALESCE(s.nome, 'Sem setor') AS setor,
        COALESCE(SUM(m.valor), 0) AS total,
        COUNT(*) AS quantidade
        FROM caixa_movimento m
        LEFT JOIN categorias_saida cs ON cs.id = m.categoria_saida_id
        LEFT JOIN setores s ON s.id = m.setor_id
        WHERE {$where}
        GROUP BY COALESCE(cs.nome, m.tipo_item, 'Sem categoria'), COALESCE(s.nome, 'Sem setor')
        ORDER BY total DESC, categoria ASC");
    $stmt->execute($params);

    return array_map(static function (array $row): array {
        return [
            'categoria' => (string)$row['categoria'],
            'setor' => (string)$row['setor'],
            'total' => round((float)$row['total'], 2),
            'quantidade' => (int)$row['quantidade'],
        ];
    }, $stmt->fetchAll());
}

function relatorioTopCategoriasSaida(array $filtros, int $limite = 5): array
{
    return array_slice(relatorioSaidasPorCategoria($filtros), 0, max(1, $limite));
}

function relatorioComparativoMensalSaidas(array $filtros): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere(array_merge($filtros, ['natureza' => 'saida']));

    $stmt = $pdo->prepare("SELECT
        DATE_FORMAT(data_movimento, '%Y-%m-01') AS referencia,
        COALESCE(SUM(valor), 0) AS total
        FROM caixa_movimento
        WHERE {$where}
        GROUP BY DATE_FORMAT(data_movimento, '%Y-%m-01')
        ORDER BY referencia ASC");
    $stmt->execute($params);

    return array_map(static function (array $row): array {
        return [
            'referencia' => (string)$row['referencia'],
            'total' => round((float)$row['total'], 2),
        ];
    }, $stmt->fetchAll());
}

function relatorioDetalhes(array $filtros): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere($filtros, 'm');

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM caixa_movimento m WHERE {$where}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $offset = ($filtros['pagina'] - 1) * $filtros['limite'];
    $sql = "SELECT
        m.*,
        s.nome AS setor_nome,
        cs.nome AS categoria_saida_nome
        FROM caixa_movimento m
        LEFT JOIN setores s ON s.id = m.setor_id
        LEFT JOIN categorias_saida cs ON cs.id = m.categoria_saida_id
        WHERE {$where}
        ORDER BY m.data_movimento DESC, m.id DESC
        LIMIT {$filtros['limite']} OFFSET {$offset}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $rows = array_map(static function (array $row): array {
        $tipoExibicao = (string)$row['tipo_item'];
        if (($row['natureza'] ?? '') === 'saida' && !empty($row['setor_nome']) && !empty($row['categoria_saida_nome'])) {
            $tipoExibicao = (string)$row['setor_nome'] . ' (' . (string)$row['categoria_saida_nome'] . ')';
        }
        return [
            'id' => (int)$row['id'],
            'data_movimento' => (string)$row['data_movimento'],
            'natureza' => (string)$row['natureza'],
            'tipo_categoria' => (string)$row['tipo_categoria'],
            'tipo_item' => (string)$row['tipo_item'],
            'tipo_exibicao' => $tipoExibicao,
            'descricao' => (string)$row['descricao'],
            'valor' => round((float)$row['valor'], 2),
            'forma_pagamento' => (string)$row['forma_pagamento'],
            'tipo_registro' => (string)$row['tipo_registro'],
            'parcelado' => (int)$row['parcelado'] === 1,
            'parcela_label' => ((int)$row['parcelado'] === 1 ? ((int)$row['parcela_atual'] . '/' . (int)$row['total_parcelas']) : 'A vista'),
            'parcela_atual' => (int)$row['parcela_atual'],
            'total_parcelas' => (int)$row['total_parcelas'],
            'colaborador' => (string)$row['colaborador'],
            'data_criacao' => (string)$row['data_criacao'],
            'setor_nome' => (string)($row['setor_nome'] ?? ''),
            'categoria_saida_nome' => (string)($row['categoria_saida_nome'] ?? ''),
        ];
    }, $stmt->fetchAll());

    return [
        'registros' => $rows,
        'total' => $total,
        'pagina' => (int)$filtros['pagina'],
        'limite' => (int)$filtros['limite'],
        'total_paginas' => max(1, (int)ceil($total / max(1, (int)$filtros['limite']))),
    ];
}

function relatorioGraficoSeriesPorPeriodo(array $filtros, string $agrupamento): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere($filtros);

    if ($agrupamento === 'ano') {
        $campo = "DATE_FORMAT(data_movimento, '%Y-01-01')";
    } elseif ($agrupamento === 'mes') {
        $campo = "DATE_FORMAT(data_movimento, '%Y-%m-01')";
    } else {
        $campo = "DATE_FORMAT(data_movimento, '%Y-%m-%d')";
    }

    $stmt = $pdo->prepare("SELECT {$campo} AS periodo, natureza, COALESCE(SUM(valor), 0) AS total
        FROM caixa_movimento
        WHERE {$where}
        GROUP BY periodo, natureza
        ORDER BY periodo ASC");
    $stmt->execute($params);

    $mapa = [];
    foreach ($stmt->fetchAll() as $row) {
        $periodo = (string)$row['periodo'];
        if (!isset($mapa[$periodo])) {
            $mapa[$periodo] = ['entrada' => 0.0, 'saida' => 0.0];
        }
        $mapa[$periodo][(string)$row['natureza']] = round((float)$row['total'], 2);
    }

    $labels = [];
    $entradas = [];
    $saidas = [];
    $saldo = [];

    $cursor = new DateTimeImmutable($filtros['data_inicio']);
    $fim = new DateTimeImmutable($filtros['data_fim']);
    if ($agrupamento === 'ano') {
        $cursor = $cursor->setDate((int)$cursor->format('Y'), 1, 1);
        $fim = $fim->setDate((int)$fim->format('Y'), 1, 1);
    } elseif ($agrupamento === 'mes') {
        $cursor = $cursor->modify('first day of this month');
        $fim = $fim->modify('first day of this month');
    }

    while ($cursor <= $fim) {
        if ($agrupamento === 'ano') {
            $chave = $cursor->format('Y-01-01');
            $labels[] = $cursor->format('Y');
        } elseif ($agrupamento === 'mes') {
            $chave = $cursor->format('Y-m-01');
            $labels[] = $cursor->format('m/Y');
        } else {
            $chave = $cursor->format('Y-m-d');
            $labels[] = $cursor->format('d/m');
        }
        $entrada = (float)($mapa[$chave]['entrada'] ?? 0);
        $saida = (float)($mapa[$chave]['saida'] ?? 0);
        $entradas[] = $entrada;
        $saidas[] = $saida;
        $saldo[] = round($entrada - $saida, 2);
        $cursor = $agrupamento === 'ano'
            ? $cursor->modify('+1 year')
            : ($agrupamento === 'mes' ? $cursor->modify('+1 month') : $cursor->modify('+1 day'));
    }

    return compact('labels', 'entradas', 'saidas', 'saldo');
}

function relatorioGrafico(array $filtros): array
{
    $pdo = db();
    $tipo = $filtros['tipo_grafico'];
    $agrupamento = (string)($filtros['grafico_agrupamento'] ?? ($filtros['agrupamento'] ?? 'dia'));

    if ($tipo === 'formas_entrada') {
        [$where, $params] = relatorioBuildWhere(array_merge($filtros, ['natureza' => 'entrada']));
        $stmt = $pdo->prepare("SELECT forma_pagamento, COALESCE(SUM(valor), 0) AS total
            FROM caixa_movimento
            WHERE {$where}
            GROUP BY forma_pagamento
            ORDER BY total DESC, forma_pagamento ASC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        return [
            'chart_type' => 'pie',
            'labels' => array_map(static fn(array $r): string => (string)$r['forma_pagamento'], $rows),
            'series' => [
                'label' => 'Entradas por forma',
                'data' => array_map(static fn(array $r): float => round((float)$r['total'], 2), $rows),
            ],
        ];
    }

    if ($tipo === 'colaborador_entradas') {
        [$where, $params] = relatorioBuildWhere(array_merge($filtros, ['natureza' => 'entrada']));
        $stmt = $pdo->prepare("SELECT colaborador, COALESCE(SUM(valor), 0) AS total
            FROM caixa_movimento
            WHERE {$where}
            GROUP BY colaborador
            ORDER BY total DESC, colaborador ASC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        return [
            'chart_type' => 'bar',
            'labels' => array_map(static fn(array $r): string => (string)$r['colaborador'], $rows),
            'series' => [
                'label' => 'Entradas por colaborador',
                'data' => array_map(static fn(array $r): float => round((float)$r['total'], 2), $rows),
            ],
        ];
    }

    if ($tipo === 'saidas_setor') {
        [$where, $params] = relatorioBuildWhere(array_merge($filtros, ['natureza' => 'saida']), 'm');
        $stmt = $pdo->prepare("SELECT
            COALESCE(s.nome, 'Sem setor') AS label,
            COALESCE(SUM(m.valor), 0) AS total
            FROM caixa_movimento m
            LEFT JOIN setores s ON s.id = m.setor_id
            WHERE {$where}
            GROUP BY COALESCE(s.nome, 'Sem setor')
            ORDER BY total DESC, label ASC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        return [
            'chart_type' => 'bar',
            'labels' => array_map(static fn(array $r): string => (string)$r['label'], $rows),
            'series' => [
                'label' => 'Saidas por setor',
                'data' => array_map(static fn(array $r): float => round((float)$r['total'], 2), $rows),
            ],
        ];
    }

    if ($tipo === 'saidas_categoria') {
        [$where, $params] = relatorioBuildWhere(array_merge($filtros, ['natureza' => 'saida']), 'm');
        $stmt = $pdo->prepare("SELECT
            COALESCE(cs.nome, m.tipo_item, 'Sem categoria') AS label,
            COALESCE(SUM(m.valor), 0) AS total
            FROM caixa_movimento m
            LEFT JOIN categorias_saida cs ON cs.id = m.categoria_saida_id
            WHERE {$where}
            GROUP BY COALESCE(cs.nome, m.tipo_item, 'Sem categoria')
            ORDER BY total DESC, label ASC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        return [
            'chart_type' => 'bar',
            'labels' => array_map(static fn(array $r): string => (string)$r['label'], $rows),
            'series' => [
                'label' => 'Saidas por categoria',
                'data' => array_map(static fn(array $r): float => round((float)$r['total'], 2), $rows),
            ],
        ];
    }

    $series = relatorioGraficoSeriesPorPeriodo($filtros, $agrupamento);

    return [
        'chart_type' => $tipo === 'saldo' ? 'line' : 'bar',
        'labels' => $series['labels'],
        'entradas' => $series['entradas'],
        'saidas' => $series['saidas'],
        'saldo' => $series['saldo'],
    ];
}

function relatorioFinanceiroCompleto(array $input): array
{
    $filtros = relatorioNormalizarFiltros($input);
    return [
        'filtros' => $filtros,
        'opcoes' => relatorioOptions(),
        'resumo' => relatorioResumo($filtros),
        'grafico' => relatorioGrafico($filtros),
        'resumo_colaborador' => relatorioResumoColaborador($filtros),
        'resumo_forma' => relatorioResumoForma($filtros),
        'resumo_categoria' => relatorioResumoCategoria($filtros),
        'saidas_por_setor' => relatorioSaidasPorSetor($filtros),
        'saidas_por_categoria' => relatorioSaidasPorCategoria($filtros),
        'top_categorias_saida' => relatorioTopCategoriasSaida($filtros),
        'comparativo_mensal_saidas' => relatorioComparativoMensalSaidas($filtros),
        'detalhes' => relatorioDetalhes($filtros),
    ];
}
