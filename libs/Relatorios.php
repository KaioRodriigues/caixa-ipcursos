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
    $graficosValidos = ['entradas_saidas', 'saldo', 'formas_entrada', 'colaborador_entradas', 'evolucao_diaria', 'evolucao_mensal'];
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
        'parcelado' => $parcelado,
        'busca' => trim((string)($input['busca'] ?? '')),
        'tipo_grafico' => $tipoGrafico,
        'grafico_agrupamento' => $graficoAgrupamento,
        'agrupamento' => $graficoAgrupamento,
        'pagina' => $pagina,
        'limite' => $limite,
    ];
}

function relatorioBuildWhere(array $filtros, string $alias = ''): array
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
    ];
}

function relatorioResumo(array $filtros): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere($filtros);

    $sql = "SELECT
        COALESCE(SUM(CASE WHEN natureza = 'entrada' THEN valor ELSE 0 END), 0) AS entradas,
        COALESCE(SUM(CASE WHEN natureza = 'saida' THEN valor ELSE 0 END), 0) AS saidas,
        COUNT(*) AS quantidade,
        COALESCE(SUM(CASE WHEN natureza = 'entrada' AND forma_pagamento = 'Pix' THEN valor ELSE 0 END), 0) AS pix,
        COALESCE(SUM(CASE WHEN natureza = 'entrada' AND forma_pagamento = 'Dinheiro' THEN valor ELSE 0 END), 0) AS dinheiro,
        COALESCE(SUM(CASE WHEN natureza = 'entrada' AND forma_pagamento = 'Debito' THEN valor ELSE 0 END), 0) AS debito,
        COALESCE(SUM(CASE WHEN natureza = 'entrada' AND forma_pagamento = 'Credito' THEN valor ELSE 0 END), 0) AS credito,
        COALESCE(SUM(CASE WHEN natureza = 'entrada' AND forma_pagamento = 'Deposito' THEN valor ELSE 0 END), 0) AS deposito,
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
            'deposito' => round((float)($base['deposito'] ?? 0), 2),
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
    [$where, $params] = relatorioBuildWhere($filtros);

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

function relatorioDetalhes(array $filtros): array
{
    $pdo = db();
    [$where, $params] = relatorioBuildWhere($filtros);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM caixa_movimento WHERE {$where}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $offset = ($filtros['pagina'] - 1) * $filtros['limite'];
    $sql = "SELECT * FROM caixa_movimento
        WHERE {$where}
        ORDER BY data_movimento DESC, id DESC
        LIMIT {$filtros['limite']} OFFSET {$offset}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $rows = array_map(static function (array $row): array {
        return [
            'id' => (int)$row['id'],
            'data_movimento' => (string)$row['data_movimento'],
            'natureza' => (string)$row['natureza'],
            'tipo_categoria' => (string)$row['tipo_categoria'],
            'tipo_item' => (string)$row['tipo_item'],
            'descricao' => (string)$row['descricao'],
            'valor' => round((float)$row['valor'], 2),
            'forma_pagamento' => (string)$row['forma_pagamento'],
            'parcelado' => (int)$row['parcelado'] === 1,
            'parcela_label' => ((int)$row['parcelado'] === 1 ? ((int)$row['parcela_atual'] . '/' . (int)$row['total_parcelas']) : 'A vista'),
            'parcela_atual' => (int)$row['parcela_atual'],
            'total_parcelas' => (int)$row['total_parcelas'],
            'colaborador' => (string)$row['colaborador'],
            'data_criacao' => (string)$row['data_criacao'],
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
        'detalhes' => relatorioDetalhes($filtros),
    ];
}
