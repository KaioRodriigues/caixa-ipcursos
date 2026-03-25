<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

final class Caixa
{
    private const SETOR_PADRAO = 'geral';

    public static function turnoAtual(?DateTimeImmutable $agora = null): ?array
    {
        $agora = $agora ?? new DateTimeImmutable('now');
        $horaAtual = $agora->format('H:i:s');

        foreach (self::turnos() as $turno) {
            if ($horaAtual >= $turno['inicio'] && $horaAtual <= $turno['fim']) {
                return [
                    'codigo' => $turno['codigo'],
                    'nome' => $turno['nome'],
                    'inicio' => $turno['inicio'],
                    'fim' => $turno['fim'],
                    'data_caixa' => $agora->format('Y-m-d'),
                ];
            }
        }

        return null;
    }

    public static function obterStatusAtual(array $usuario, string $setor = self::SETOR_PADRAO): array
    {
        $turnoAtual = self::turnoAtual();
        if ($turnoAtual) {
            return self::obterStatus($usuario, (string)$turnoAtual['data_caixa'], (int)$turnoAtual['codigo'], $setor);
        }

        $sessaoAberta = self::buscarSessaoAbertaGlobal($setor);
        if ($sessaoAberta) {
            return self::obterStatus($usuario, (string)$sessaoAberta['data_caixa'], (int)$sessaoAberta['turno_codigo'], $setor);
        }

        if (self::usuarioEhAdmin($usuario)) {
            $turnoSugerido = self::turnoSugerido();
            return self::obterStatus($usuario, (string)$turnoSugerido['data_caixa'], (int)$turnoSugerido['codigo'], $setor);
        }

        return self::obterStatus($usuario, null, null, $setor);
    }

    public static function obterStatus(array $usuario, ?string $dataCaixa = null, ?int $turnoCodigo = null, string $setor = self::SETOR_PADRAO): array
    {
        $turno = self::resolverTurnoReferencia($dataCaixa, $turnoCodigo);
        $sessao = $turno ? self::buscarSessaoPorTurnoData((string)$turno['data_caixa'], (int)$turno['codigo'], $setor) : null;
        if (!$sessao) {
            $sessaoAberta = self::buscarSessaoAbertaGlobal($setor);
            if ($sessaoAberta) {
                $sessao = $sessaoAberta;
                if (!$turno) {
                    $turno = [
                        'codigo' => (int)$sessaoAberta['turno_codigo'],
                        'nome' => (string)$sessaoAberta['turno_nome'],
                        'inicio' => self::horarioTurnoPorCodigo((int)$sessaoAberta['turno_codigo'], 'inicio'),
                        'fim' => self::horarioTurnoPorCodigo((int)$sessaoAberta['turno_codigo'], 'fim'),
                        'data_caixa' => (string)$sessaoAberta['data_caixa'],
                    ];
                }
            }
        }
        $resumo = $sessao
            ? self::resumoSessao($sessao)
            : self::resumoVazio($turno ? self::saldoAnteriorParaAbertura((string)$turno['data_caixa'], (int)$turno['codigo'], $setor) : 0.0);
        $ehAdmin = self::usuarioEhAdmin($usuario);

        return [
            'setor' => $setor,
            'turno_atual' => $turno,
            'turno_sugerido' => self::turnoSugerido($dataCaixa),
            'caixa_aberto' => $sessao !== null && ($sessao['status'] ?? '') === 'aberto',
            'status' => $sessao['status'] ?? 'fechado',
            'pode_lancar_dinheiro' => $ehAdmin || ($sessao !== null && ($sessao['status'] ?? '') === 'aberto'),
            'sugerir_abertura' => $turno !== null && $sessao === null,
            'admin_pode_reabrir' => $ehAdmin && $sessao !== null && ($sessao['status'] ?? '') === 'fechado',
            'sessao' => $sessao ? self::normalizarSessao($sessao, $resumo) : null,
            'resumo' => $resumo,
        ];
    }

    public static function turnosDisponiveis(): array
    {
        return self::turnos();
    }

    public static function validarLancamentoDinheiro(array $usuario, array $input): void
    {
        $forma = Calculos::normalizarFormaPagamento((string)($input['forma_pagamento'] ?? ''));
        if ($forma !== 'Dinheiro') {
            return;
        }

        if (self::usuarioEhAdmin($usuario)) {
            return;
        }

        $turno = self::turnoAtual();
        if (!$turno) {
            throw new RuntimeException('Lancamentos em dinheiro exigem turno ativo e caixa aberto.');
        }

        $sessao = self::buscarSessaoPorTurnoData((string)$turno['data_caixa'], (int)$turno['codigo'], self::SETOR_PADRAO);
        if (!$sessao || ($sessao['status'] ?? '') !== 'aberto') {
            throw new RuntimeException('Nao existe caixa aberto para o turno atual. Lancamentos em dinheiro estao bloqueados.');
        }

        $dataMovimento = (string)($input['data_movimento'] ?? '');
        if ($dataMovimento === '' || $dataMovimento !== (string)$turno['data_caixa']) {
            throw new RuntimeException('Colaboradores so podem lancar dinheiro na data do caixa aberto atual.');
        }
    }

    public static function validarAlteracaoMovimentoDinheiro(array $usuario, array $movimento, string $acao = 'alterar'): void
    {
        $forma = Calculos::normalizarFormaPagamento((string)($movimento['forma_pagamento'] ?? ''));
        if ($forma !== 'Dinheiro') {
            return;
        }

        if (self::usuarioEhAdmin($usuario)) {
            return;
        }

        $turno = self::turnoAtual();
        if (!$turno) {
            throw new RuntimeException(sprintf('Somente administrador pode %s lancamentos em dinheiro fora do turno ativo.', $acao));
        }

        $dataMovimento = (string)($movimento['data_movimento'] ?? '');
        if ($dataMovimento !== (string)$turno['data_caixa']) {
            throw new RuntimeException(sprintf('Somente administrador pode %s lancamentos em dinheiro retroativos ou futuros.', $acao));
        }

        $sessao = self::buscarSessaoPorTurnoData((string)$turno['data_caixa'], (int)$turno['codigo'], self::SETOR_PADRAO);
        if (!$sessao || ($sessao['status'] ?? '') !== 'aberto') {
            throw new RuntimeException(sprintf('Somente administrador pode %s lancamentos em dinheiro com o caixa fechado.', $acao));
        }
    }

    public static function abrirCaixa(
        array $usuario,
        ?float $valorAberturaInformado = null,
        bool $aberturaDivergente = false,
        string $setor = self::SETOR_PADRAO,
        ?string $observacao = null,
        ?string $dataCaixa = null,
        ?int $turnoCodigo = null
    ): array
    {
        $turno = self::resolverTurnoReferencia($dataCaixa, $turnoCodigo);
        if (!$turno && self::usuarioEhAdmin($usuario)) {
            $turno = self::turnoSugerido($dataCaixa);
        }
        if (!$turno) {
            throw new RuntimeException('Informe um turno valido para abrir o caixa.');
        }

        $existente = self::buscarSessaoPorTurnoData((string)$turno['data_caixa'], (int)$turno['codigo'], $setor);
        if ($existente) {
            if (($existente['status'] ?? '') === 'aberto') {
                throw new RuntimeException('Ja existe um caixa aberto para o turno atual.');
            }

            throw new RuntimeException('Este turno ja possui um fechamento de caixa registrado.');
        }

        $sessaoAberta = self::buscarSessaoAbertaGlobal($setor);
        if ($sessaoAberta) {
            throw new RuntimeException(sprintf(
                'Ja existe um caixa aberto em %s - %s. Feche esse caixa antes de abrir outro turno.',
                (string)$sessaoAberta['turno_nome'],
                (string)$sessaoAberta['data_caixa']
            ));
        }

        $saldoAnterior = self::saldoAnteriorParaAbertura((string)$turno['data_caixa'], (int)$turno['codigo'], $setor);
        $valorAbertura = $aberturaDivergente
            ? round((float)($valorAberturaInformado ?? -1), 2)
            : round($saldoAnterior, 2);

        if ($valorAbertura < 0) {
            throw new RuntimeException('O valor fisico de abertura nao pode ser negativo.');
        }

        if ($aberturaDivergente && self::limparObservacao($observacao) === null) {
            throw new RuntimeException('Informe a observacao da divergencia na abertura do caixa.');
        }

        $agora = new DateTimeImmutable('now');
        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO caixa_sessoes
            (data_caixa, turno_codigo, turno_nome, setor, status, saldo_anterior_fechamento, valor_abertura, abertura_divergente, observacao_abertura, aberto_em, aberto_por_usuario_id, observacao)
            VALUES
            (:data_caixa, :turno_codigo, :turno_nome, :setor, :status, :saldo_anterior_fechamento, :valor_abertura, :abertura_divergente, :observacao_abertura, :aberto_em, :aberto_por_usuario_id, :observacao)');
        $observacaoLimpa = self::limparObservacao($observacao);
        $stmt->execute([
            ':data_caixa' => $turno['data_caixa'],
            ':turno_codigo' => $turno['codigo'],
            ':turno_nome' => $turno['nome'],
            ':setor' => $setor,
            ':status' => 'aberto',
            ':saldo_anterior_fechamento' => round($saldoAnterior, 2),
            ':valor_abertura' => round($valorAbertura, 2),
            ':abertura_divergente' => $aberturaDivergente ? 1 : 0,
            ':observacao_abertura' => $aberturaDivergente ? $observacaoLimpa : null,
            ':aberto_em' => $agora->format('Y-m-d H:i:s'),
            ':aberto_por_usuario_id' => (int)$usuario['id'],
            ':observacao' => null,
        ]);

        $sessao = self::buscarSessaoPorId((int)$pdo->lastInsertId());
        if (!$sessao) {
            throw new RuntimeException('Falha ao recuperar o caixa aberto.');
        }

        return self::normalizarSessao($sessao, self::resumoSessao($sessao));
    }

    public static function registrarDeposito(
        array $usuario,
        float $valor,
        ?string $descricao = null,
        ?string $responsavelNome = null,
        string $setor = self::SETOR_PADRAO,
        ?string $dataCaixa = null,
        ?int $turnoCodigo = null
    ): array
    {
        if ($valor <= 0) {
            throw new RuntimeException('O valor do deposito deve ser maior que zero.');
        }

        $sessao = self::buscarSessaoAberta($dataCaixa, $turnoCodigo, $setor);
        if (!$sessao) {
            throw new RuntimeException('Nao existe caixa aberto para registrar deposito no turno selecionado.');
        }

        $resumoAntes = self::resumoSessao($sessao);
        $saldoDisponivel = (float)$resumoAntes['saldo_esperado'];
        if ($valor > $saldoDisponivel) {
            throw new RuntimeException('O deposito nao pode ser maior que o saldo disponivel em caixa.');
        }

        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO caixa_depositos
            (caixa_sessao_id, data_deposito, valor, descricao, usuario_id, responsavel_nome)
            VALUES
            (:caixa_sessao_id, :data_deposito, :valor, :descricao, :usuario_id, :responsavel_nome)');
        $dataDeposito = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $stmt->execute([
            ':caixa_sessao_id' => (int)$sessao['id'],
            ':data_deposito' => $dataDeposito,
            ':valor' => round($valor, 2),
            ':descricao' => self::limparDescricaoDeposito($descricao),
            ':usuario_id' => (int)$usuario['id'],
            ':responsavel_nome' => self::limparResponsavelDeposito($responsavelNome),
        ]);
        $depositoId = (int)$pdo->lastInsertId();

        $sessaoAtualizada = self::buscarSessaoPorId((int)$sessao['id']);
        if (!$sessaoAtualizada) {
            throw new RuntimeException('Falha ao recuperar os dados do caixa apos o deposito.');
        }

        $deposito = self::buscarDepositoPorId($depositoId);

        return [
            'sessao' => self::normalizarSessao($sessaoAtualizada, self::resumoSessao($sessaoAtualizada)),
            'saldo_anterior' => round($saldoDisponivel, 2),
            'valor_deposito' => round($valor, 2),
            'deposito' => $deposito,
        ];
    }

    public static function listarColaboradoresDeposito(): array
    {
        $pdo = db();
        $nomes = [];

        $stmtUsuarios = $pdo->query("SELECT nome FROM usuarios WHERE ativo = 1 ORDER BY nome");
        foreach ($stmtUsuarios->fetchAll() as $row) {
            $nome = trim((string)($row['nome'] ?? ''));
            if ($nome !== '') {
                $nomes[$nome] = true;
            }
        }

        $stmtMovimentos = $pdo->query("SELECT DISTINCT colaborador FROM caixa_movimento WHERE colaborador <> '' ORDER BY colaborador");
        foreach ($stmtMovimentos->fetchAll() as $row) {
            $nome = trim((string)($row['colaborador'] ?? ''));
            if ($nome !== '') {
                $nomes[$nome] = true;
            }
        }

        return array_keys($nomes);
    }

    public static function historicoDepositos(array $filtros = [], string $setor = self::SETOR_PADRAO): array
    {
        $pdo = db();
        $where = ['s.setor = :setor'];
        $params = [':setor' => $setor];

        if (!empty($filtros['data_inicio'])) {
            $where[] = 'DATE(d.data_deposito) >= :data_inicio';
            $params[':data_inicio'] = (string)$filtros['data_inicio'];
        }

        if (!empty($filtros['data_fim'])) {
            $where[] = 'DATE(d.data_deposito) <= :data_fim';
            $params[':data_fim'] = (string)$filtros['data_fim'];
        }

        if (!empty($filtros['responsavel_nome'])) {
            $where[] = 'd.responsavel_nome = :responsavel_nome';
            $params[':responsavel_nome'] = trim((string)$filtros['responsavel_nome']);
        }

        $sql = 'SELECT
                d.*,
                s.data_caixa,
                s.turno_codigo,
                s.turno_nome,
                u.nome AS registrado_por_nome
            FROM caixa_depositos d
            INNER JOIN caixa_sessoes s ON s.id = d.caixa_sessao_id
            INNER JOIN usuarios u ON u.id = d.usuario_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY d.data_deposito DESC, d.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([self::class, 'normalizarDeposito'], $stmt->fetchAll());
    }

    public static function fecharCaixa(
        array $usuario,
        ?float $valorContadoInformado = null,
        bool $fechamentoDivergente = false,
        ?string $observacao = null,
        string $setor = self::SETOR_PADRAO,
        ?string $dataCaixa = null,
        ?int $turnoCodigo = null
    ): array
    {
        $sessao = self::buscarSessaoAberta($dataCaixa, $turnoCodigo, $setor);
        if (!$sessao) {
            throw new RuntimeException('Nao existe caixa aberto para fechar no turno selecionado.');
        }

        if (self::sessaoFoiReabertaParaCorrecao($sessao) && !self::usuarioEhAdmin($usuario)) {
            throw new RuntimeException('Este caixa foi reaberto para correcao. Somente administradores podem fechar novamente.');
        }

        $resumo = self::resumoSessao($sessao);
        $saldoEsperado = (float)$resumo['saldo_esperado'];
        $valorContado = $fechamentoDivergente
            ? round((float)($valorContadoInformado ?? -1), 2)
            : round($saldoEsperado, 2);

        if ($valorContado < 0) {
            throw new RuntimeException('O valor contado nao pode ser negativo.');
        }

        if ($fechamentoDivergente && self::limparObservacao($observacao) === null) {
            throw new RuntimeException('Informe a observacao da divergencia no fechamento do caixa.');
        }

        $diferenca = round($valorContado - $saldoEsperado, 2);

        $pdo = db();
        $stmt = $pdo->prepare('UPDATE caixa_sessoes
            SET status = :status,
                fechado_em = :fechado_em,
                fechado_por_usuario_id = :fechado_por_usuario_id,
                valor_contado = :valor_contado,
                saldo_esperado = :saldo_esperado,
                diferenca = :diferenca,
                fechamento_divergente = :fechamento_divergente,
                observacao_fechamento = :observacao_fechamento,
                observacao = :observacao
            WHERE id = :id');
        $observacaoLimpa = self::limparObservacao($observacao);
        $stmt->execute([
            ':status' => 'fechado',
            ':fechado_em' => (new DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
            ':fechado_por_usuario_id' => (int)$usuario['id'],
            ':valor_contado' => round($valorContado, 2),
            ':saldo_esperado' => round($saldoEsperado, 2),
            ':diferenca' => $diferenca,
            ':fechamento_divergente' => $fechamentoDivergente ? 1 : 0,
            ':observacao_fechamento' => $fechamentoDivergente ? $observacaoLimpa : null,
            ':observacao' => null,
            ':id' => (int)$sessao['id'],
        ]);

        $sessaoFechada = self::buscarSessaoPorId((int)$sessao['id']);
        if (!$sessaoFechada) {
            throw new RuntimeException('Falha ao recuperar os dados do fechamento do caixa.');
        }

        return self::normalizarSessao($sessaoFechada, self::resumoSessao($sessaoFechada));
    }

    public static function reabrirCaixa(
        array $usuario,
        string $setor = self::SETOR_PADRAO,
        ?string $dataCaixa = null,
        ?int $turnoCodigo = null
    ): array
    {
        $turno = self::resolverTurnoReferencia($dataCaixa, $turnoCodigo);
        if (!$turno) {
            throw new RuntimeException('Informe um turno valido para reabrir o caixa.');
        }

        $sessao = self::buscarSessaoPorTurnoData((string)$turno['data_caixa'], (int)$turno['codigo'], $setor);
        if (!$sessao) {
            throw new RuntimeException('Nao existe caixa registrado para o turno selecionado.');
        }

        if (($sessao['status'] ?? '') === 'aberto') {
            throw new RuntimeException('Este caixa ja esta aberto.');
        }

        $sessaoAberta = self::buscarSessaoAbertaGlobal($setor);
        if ($sessaoAberta && (int)$sessaoAberta['id'] !== (int)$sessao['id']) {
            throw new RuntimeException(sprintf(
                'Ja existe um caixa aberto em %s - %s. Feche esse caixa antes de reabrir outro turno.',
                (string)$sessaoAberta['turno_nome'],
                (string)$sessaoAberta['data_caixa']
            ));
        }

        $pdo = db();
        $stmt = $pdo->prepare('UPDATE caixa_sessoes
            SET status = :status,
                fechado_em = NULL,
                fechado_por_usuario_id = NULL,
                valor_contado = NULL,
                saldo_esperado = NULL,
                diferenca = NULL,
                fechamento_divergente = 0,
                observacao_fechamento = NULL,
                observacao = :observacao
            WHERE id = :id');
        $stmt->execute([
            ':status' => 'aberto',
            ':observacao' => self::limparObservacao(sprintf(
                'Caixa reaberto por %s em %s',
                (string)$usuario['nome'],
                (new DateTimeImmutable('now'))->format('d/m/Y H:i')
            )),
            ':id' => (int)$sessao['id'],
        ]);

        $sessaoReaberta = self::buscarSessaoPorId((int)$sessao['id']);
        if (!$sessaoReaberta) {
            throw new RuntimeException('Falha ao recuperar os dados do caixa reaberto.');
        }

        return self::normalizarSessao($sessaoReaberta, self::resumoSessao($sessaoReaberta));
    }

    public static function historicoFechamentos(array $filtros = [], string $setor = self::SETOR_PADRAO): array
    {
        $pdo = db();
        $where = ['s.setor = :setor'];
        $params = [':setor' => $setor];

        if (!empty($filtros['data_inicio'])) {
            $where[] = 's.data_caixa >= :data_inicio';
            $params[':data_inicio'] = (string)$filtros['data_inicio'];
        }

        if (!empty($filtros['data_fim'])) {
            $where[] = 's.data_caixa <= :data_fim';
            $params[':data_fim'] = (string)$filtros['data_fim'];
        }

        if (!empty($filtros['status']) && in_array($filtros['status'], ['aberto', 'fechado'], true)) {
            $where[] = 's.status = :status';
            $params[':status'] = (string)$filtros['status'];
        }

        $sql = 'SELECT
                s.*,
                ua.nome AS usuario_abertura_nome,
                uf.nome AS usuario_fechamento_nome
            FROM caixa_sessoes s
            INNER JOIN usuarios ua ON ua.id = s.aberto_por_usuario_id
            LEFT JOIN usuarios uf ON uf.id = s.fechado_por_usuario_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY s.data_caixa DESC, s.turno_codigo DESC, s.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(function (array $row): array {
            return self::normalizarSessao($row, self::resumoSessao($row));
        }, $rows);
    }

    public static function buscarSessaoAbertaAtual(string $setor = self::SETOR_PADRAO): ?array
    {
        return self::buscarSessaoAberta(null, null, $setor);
    }

    public static function buscarSessaoAberta(?string $dataCaixa = null, ?int $turnoCodigo = null, string $setor = self::SETOR_PADRAO): ?array
    {
        $turno = self::resolverTurnoReferencia($dataCaixa, $turnoCodigo);
        if (!$turno) {
            return self::buscarSessaoAbertaGlobal($setor);
        }

        $sessao = self::buscarSessaoPorTurnoData((string)$turno['data_caixa'], (int)$turno['codigo'], $setor);
        if (!$sessao || ($sessao['status'] ?? '') !== 'aberto') {
            $sessaoAberta = self::buscarSessaoAbertaGlobal($setor);
            if ($sessaoAberta && ($sessaoAberta['status'] ?? '') === 'aberto') {
                return $sessaoAberta;
            }
            return null;
        }

        return $sessao;
    }

    public static function buscarSessaoPorTurnoData(string $dataCaixa, int $turnoCodigo, string $setor = self::SETOR_PADRAO): ?array
    {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT
                s.*,
                ua.nome AS usuario_abertura_nome,
                uf.nome AS usuario_fechamento_nome
            FROM caixa_sessoes s
            INNER JOIN usuarios ua ON ua.id = s.aberto_por_usuario_id
            LEFT JOIN usuarios uf ON uf.id = s.fechado_por_usuario_id
            WHERE s.data_caixa = :data_caixa
              AND s.turno_codigo = :turno_codigo
              AND s.setor = :setor
            LIMIT 1');
        $stmt->execute([
            ':data_caixa' => $dataCaixa,
            ':turno_codigo' => $turnoCodigo,
            ':setor' => $setor,
        ]);

        $sessao = $stmt->fetch();
        return $sessao ?: null;
    }

    public static function buscarSessaoPorId(int $id): ?array
    {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT
                s.*,
                ua.nome AS usuario_abertura_nome,
                uf.nome AS usuario_fechamento_nome
            FROM caixa_sessoes s
            INNER JOIN usuarios ua ON ua.id = s.aberto_por_usuario_id
            LEFT JOIN usuarios uf ON uf.id = s.fechado_por_usuario_id
            WHERE s.id = :id
            LIMIT 1');
        $stmt->execute([':id' => $id]);

        $sessao = $stmt->fetch();
        return $sessao ?: null;
    }

    public static function buscarSessaoAbertaGlobal(string $setor = self::SETOR_PADRAO): ?array
    {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT
                s.*,
                ua.nome AS usuario_abertura_nome,
                uf.nome AS usuario_fechamento_nome
            FROM caixa_sessoes s
            INNER JOIN usuarios ua ON ua.id = s.aberto_por_usuario_id
            LEFT JOIN usuarios uf ON uf.id = s.fechado_por_usuario_id
            WHERE s.setor = :setor
              AND s.status = :status
            ORDER BY s.aberto_em ASC, s.id ASC
            LIMIT 1');
        $stmt->execute([
            ':setor' => $setor,
            ':status' => 'aberto',
        ]);

        $sessao = $stmt->fetch();
        return $sessao ?: null;
    }

    public static function resumoSessao(array $sessao): array
    {
        $pdo = db();
        $fim = !empty($sessao['fechado_em']) ? (string)$sessao['fechado_em'] : (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

        $stmtMovimentos = $pdo->prepare("SELECT
                natureza,
                COALESCE(SUM(valor), 0) AS total
            FROM caixa_movimento
            WHERE data_movimento = :data_caixa
              AND forma_pagamento = 'Dinheiro'
              AND data_criacao >= :aberto_em
              AND data_criacao <= :fim_referencia
            GROUP BY natureza");
        $stmtMovimentos->execute([
            ':data_caixa' => (string)$sessao['data_caixa'],
            ':aberto_em' => (string)$sessao['aberto_em'],
            ':fim_referencia' => $fim,
        ]);

        $entradas = 0.0;
        $saidas = 0.0;
        foreach ($stmtMovimentos->fetchAll() as $row) {
            if (($row['natureza'] ?? '') === 'entrada') {
                $entradas = (float)$row['total'];
            } elseif (($row['natureza'] ?? '') === 'saida') {
                $saidas = (float)$row['total'];
            }
        }

        $stmtDepositos = $pdo->prepare('SELECT COALESCE(SUM(valor), 0) AS total
            FROM caixa_depositos
            WHERE caixa_sessao_id = :caixa_sessao_id');
        $stmtDepositos->execute([':caixa_sessao_id' => (int)$sessao['id']]);
        $depositos = (float)$stmtDepositos->fetchColumn();

        $stmtUltimoDeposito = $pdo->prepare('SELECT valor, responsavel_nome, data_deposito
            FROM caixa_depositos
            WHERE caixa_sessao_id = :caixa_sessao_id
            ORDER BY data_deposito DESC, id DESC
            LIMIT 1');
        $stmtUltimoDeposito->execute([':caixa_sessao_id' => (int)$sessao['id']]);
        $ultimoDeposito = $stmtUltimoDeposito->fetch() ?: null;

        $saldoEsperado = round((float)$sessao['valor_abertura'] + $entradas - $saidas - $depositos, 2);
        $valorContado = isset($sessao['valor_contado']) ? (float)$sessao['valor_contado'] : null;
        $diferenca = $valorContado === null ? null : round($valorContado - $saldoEsperado, 2);

        return [
            'saldo_anterior_fechamento' => round((float)($sessao['saldo_anterior_fechamento'] ?? 0), 2),
            'valor_abertura' => round((float)$sessao['valor_abertura'], 2),
            'entradas_dinheiro' => round($entradas, 2),
            'saidas_dinheiro' => round($saidas, 2),
            'depositos' => round($depositos, 2),
            'ultimo_deposito' => $ultimoDeposito ? [
                'valor' => round((float)($ultimoDeposito['valor'] ?? 0), 2),
                'responsavel_nome' => (string)($ultimoDeposito['responsavel_nome'] ?? ''),
                'data_deposito' => (string)($ultimoDeposito['data_deposito'] ?? ''),
            ] : null,
            'saldo_esperado' => $saldoEsperado,
            'valor_contado' => $valorContado === null ? null : round($valorContado, 2),
            'diferenca' => $diferenca,
            'abertura_divergente' => !empty($sessao['abertura_divergente']),
            'observacao_abertura' => $sessao['observacao_abertura'] !== null ? (string)$sessao['observacao_abertura'] : null,
            'fechamento_divergente' => !empty($sessao['fechamento_divergente']),
            'observacao_fechamento' => $sessao['observacao_fechamento'] !== null ? (string)$sessao['observacao_fechamento'] : null,
        ];
    }

    private static function resumoVazio(float $saldoAnterior = 0.0): array
    {
        return [
            'saldo_anterior_fechamento' => round($saldoAnterior, 2),
            'valor_abertura' => round($saldoAnterior, 2),
            'entradas_dinheiro' => 0.0,
            'saidas_dinheiro' => 0.0,
            'depositos' => 0.0,
            'ultimo_deposito' => null,
            'saldo_esperado' => round($saldoAnterior, 2),
            'valor_contado' => null,
            'diferenca' => null,
            'abertura_divergente' => false,
            'observacao_abertura' => null,
            'fechamento_divergente' => false,
            'observacao_fechamento' => null,
        ];
    }

    private static function normalizarSessao(array $sessao, array $resumo): array
    {
        return [
            'id' => (int)$sessao['id'],
            'data_caixa' => (string)$sessao['data_caixa'],
            'turno_codigo' => (int)$sessao['turno_codigo'],
            'turno_nome' => (string)$sessao['turno_nome'],
            'setor' => (string)$sessao['setor'],
            'status' => (string)$sessao['status'],
            'aberto_em' => (string)$sessao['aberto_em'],
            'aberto_por_usuario_id' => (int)$sessao['aberto_por_usuario_id'],
            'aberto_por_nome' => (string)($sessao['usuario_abertura_nome'] ?? ''),
            'fechado_em' => $sessao['fechado_em'] !== null ? (string)$sessao['fechado_em'] : null,
            'fechado_por_usuario_id' => $sessao['fechado_por_usuario_id'] !== null ? (int)$sessao['fechado_por_usuario_id'] : null,
            'fechado_por_nome' => (string)($sessao['usuario_fechamento_nome'] ?? ''),
            'saldo_anterior_fechamento' => $resumo['saldo_anterior_fechamento'],
            'valor_abertura' => $resumo['valor_abertura'],
            'entradas_dinheiro' => $resumo['entradas_dinheiro'],
            'saidas_dinheiro' => $resumo['saidas_dinheiro'],
            'depositos' => $resumo['depositos'],
            'ultimo_deposito' => $resumo['ultimo_deposito'],
            'saldo_esperado' => $resumo['saldo_esperado'],
            'valor_contado' => $resumo['valor_contado'],
            'diferenca' => $resumo['diferenca'],
            'abertura_divergente' => $resumo['abertura_divergente'],
            'observacao_abertura' => $resumo['observacao_abertura'],
            'fechamento_divergente' => $resumo['fechamento_divergente'],
            'observacao_fechamento' => $resumo['observacao_fechamento'],
            'observacao' => $sessao['observacao'] !== null ? (string)$sessao['observacao'] : null,
            'reaberto_para_correcao' => self::sessaoFoiReabertaParaCorrecao($sessao),
        ];
    }

    private static function saldoAnteriorParaAbertura(string $dataCaixa, int $turnoCodigo, string $setor): float
    {
        $sessoes = self::listarSessoesFechadasAnteriores($dataCaixa, $turnoCodigo, $setor);
        if (!$sessoes) {
            return 0.0;
        }

        $saldoCorrente = 0.0;
        foreach ($sessoes as $sessao) {
            $aberturaEfetiva = !empty($sessao['abertura_divergente'])
                ? (float)$sessao['valor_abertura']
                : $saldoCorrente;

            $saldoEsperado = self::saldoEsperadoSessaoComAbertura($sessao, $aberturaEfetiva);
            $saldoCorrente = !empty($sessao['fechamento_divergente'])
                ? (float)($sessao['valor_contado'] ?? $saldoEsperado)
                : $saldoEsperado;

            $saldoCorrente += self::ajustesDinheiroPosFechamento($sessao);
        }

        return round($saldoCorrente, 2);
    }

    private static function listarSessoesFechadasAnteriores(string $dataCaixa, int $turnoCodigo, string $setor): array
    {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT s.*
            FROM caixa_sessoes s
            WHERE s.setor = :setor
              AND s.status = :status
              AND (
                s.data_caixa < :data_caixa_limite
                OR (s.data_caixa = :data_caixa_igual AND s.turno_codigo < :turno_codigo)
              )
            ORDER BY s.data_caixa ASC, s.turno_codigo ASC, s.id ASC');
        $stmt->execute([
            ':setor' => $setor,
            ':status' => 'fechado',
            ':data_caixa_limite' => $dataCaixa,
            ':data_caixa_igual' => $dataCaixa,
            ':turno_codigo' => $turnoCodigo,
        ]);
        return $stmt->fetchAll() ?: [];
    }

    private static function saldoEsperadoSessaoComAbertura(array $sessao, float $aberturaEfetiva): float
    {
        $pdo = db();
        $fim = !empty($sessao['fechado_em']) ? (string)$sessao['fechado_em'] : (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

        $stmtMovimentos = $pdo->prepare("SELECT
                natureza,
                COALESCE(SUM(valor), 0) AS total
            FROM caixa_movimento
            WHERE data_movimento = :data_caixa
              AND forma_pagamento = 'Dinheiro'
              AND data_criacao >= :aberto_em
              AND data_criacao <= :fim_referencia
            GROUP BY natureza");
        $stmtMovimentos->execute([
            ':data_caixa' => (string)$sessao['data_caixa'],
            ':aberto_em' => (string)$sessao['aberto_em'],
            ':fim_referencia' => $fim,
        ]);

        $entradas = 0.0;
        $saidas = 0.0;
        foreach ($stmtMovimentos->fetchAll() as $row) {
            if (($row['natureza'] ?? '') === 'entrada') {
                $entradas = (float)$row['total'];
            } elseif (($row['natureza'] ?? '') === 'saida') {
                $saidas = (float)$row['total'];
            }
        }

        $stmtDepositos = $pdo->prepare('SELECT COALESCE(SUM(valor), 0) AS total
            FROM caixa_depositos
            WHERE caixa_sessao_id = :caixa_sessao_id');
        $stmtDepositos->execute([':caixa_sessao_id' => (int)$sessao['id']]);
        $depositos = (float)$stmtDepositos->fetchColumn();

        return round($aberturaEfetiva + $entradas - $saidas - $depositos, 2);
    }

    private static function ajustesDinheiroPosFechamento(array $sessao): float
    {
        if (empty($sessao['fechado_em']) || empty($sessao['data_caixa'])) {
            return 0.0;
        }

        $pdo = db();
        $fechadoEm = (string)$sessao['fechado_em'];
        $proximaSessao = self::buscarProximaSessao($sessao);
        $limiteSuperior = $proximaSessao ? (string)$proximaSessao['aberto_em'] : null;
        $filtroLimiteMovimento = $limiteSuperior !== null ? ' AND data_criacao < :limite_superior' : '';
        $stmt = $pdo->prepare("SELECT
                natureza,
                COALESCE(SUM(valor), 0) AS total
            FROM caixa_movimento
            WHERE data_movimento = :data_caixa
              AND forma_pagamento = 'Dinheiro'
              AND data_criacao > :fechado_em
              {$filtroLimiteMovimento}
            GROUP BY natureza");
        $paramsMovimentos = [
            ':data_caixa' => (string)$sessao['data_caixa'],
            ':fechado_em' => $fechadoEm,
        ];
        if ($limiteSuperior !== null) {
            $paramsMovimentos[':limite_superior'] = $limiteSuperior;
        }
        $stmt->execute($paramsMovimentos);

        $ajuste = 0.0;
        foreach ($stmt->fetchAll() as $row) {
            $valor = (float)($row['total'] ?? 0);
            if (($row['natureza'] ?? '') === 'entrada') {
                $ajuste += $valor;
            } elseif (($row['natureza'] ?? '') === 'saida') {
                $ajuste -= $valor;
            }
        }

        $filtroLimiteAuditoria = $limiteSuperior !== null ? ' AND created_at < :limite_superior' : '';
        $stmtAuditoria = $pdo->prepare("SELECT antes_json, depois_json
            FROM caixa_movimento_auditoria
            WHERE data_movimento = :data_caixa
              AND created_at > :fechado_em
              {$filtroLimiteAuditoria}
            ORDER BY created_at ASC, id ASC");
        $paramsAuditoria = [
            ':data_caixa' => (string)$sessao['data_caixa'],
            ':fechado_em' => $fechadoEm,
        ];
        if ($limiteSuperior !== null) {
            $paramsAuditoria[':limite_superior'] = $limiteSuperior;
        }
        $stmtAuditoria->execute($paramsAuditoria);

        foreach ($stmtAuditoria->fetchAll() as $auditoria) {
            $movimentosAntes = self::extrairMovimentosAuditoria((string)($auditoria['antes_json'] ?? ''));
            if (!self::auditoriaReferenciaMovimentoAnterior($movimentosAntes, $fechadoEm)) {
                continue;
            }

            $movimentosDepois = self::extrairMovimentosAuditoria((string)($auditoria['depois_json'] ?? ''));
            $ajuste += self::saldoLiquidoDinheiroMovimentos($movimentosDepois)
                - self::saldoLiquidoDinheiroMovimentos($movimentosAntes);
        }

        return round($ajuste, 2);
    }

    private static function buscarProximaSessao(array $sessao): ?array
    {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, aberto_em
            FROM caixa_sessoes
            WHERE setor = :setor
              AND (
                data_caixa > :data_caixa_maior
                OR (data_caixa = :data_caixa_igual AND turno_codigo > :turno_codigo)
              )
            ORDER BY data_caixa ASC, turno_codigo ASC, id ASC
            LIMIT 1');
        $stmt->execute([
            ':setor' => (string)$sessao['setor'],
            ':data_caixa_maior' => (string)$sessao['data_caixa'],
            ':data_caixa_igual' => (string)$sessao['data_caixa'],
            ':turno_codigo' => (int)$sessao['turno_codigo'],
        ]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    private static function extrairMovimentosAuditoria(string $json): array
    {
        if (trim($json) === '') {
            return [];
        }

        $dados = json_decode($json, true);
        if (!is_array($dados)) {
            return [];
        }

        return self::normalizarMovimentosAuditoria($dados);
    }

    private static function normalizarMovimentosAuditoria(array $dados): array
    {
        if (isset($dados['natureza'], $dados['forma_pagamento'])) {
            return [$dados];
        }

        $movimentos = [];
        foreach ($dados as $valor) {
            if (!is_array($valor)) {
                continue;
            }

            foreach (self::normalizarMovimentosAuditoria($valor) as $movimento) {
                $movimentos[] = $movimento;
            }
        }

        return $movimentos;
    }

    private static function auditoriaReferenciaMovimentoAnterior(array $movimentosAntes, string $fechadoEm): bool
    {
        foreach ($movimentosAntes as $movimento) {
            $dataCriacao = (string)($movimento['data_criacao'] ?? '');
            if ($dataCriacao !== '' && $dataCriacao <= $fechadoEm) {
                return true;
            }
        }

        return false;
    }

    private static function saldoLiquidoDinheiroMovimentos(array $movimentos): float
    {
        $saldo = 0.0;

        foreach ($movimentos as $movimento) {
            if (Calculos::normalizarFormaPagamento((string)($movimento['forma_pagamento'] ?? '')) !== 'Dinheiro') {
                continue;
            }

            $valor = (float)($movimento['valor'] ?? 0);
            if (($movimento['natureza'] ?? '') === 'entrada') {
                $saldo += $valor;
            } elseif (($movimento['natureza'] ?? '') === 'saida') {
                $saldo -= $valor;
            }
        }

        return round($saldo, 2);
    }

    private static function limparObservacao(?string $valor): ?string
    {
        $texto = trim((string)$valor);
        return $texto !== '' ? mb_substr($texto, 0, 255) : null;
    }

    private static function limparDescricaoDeposito(?string $valor): string
    {
        $texto = trim((string)$valor);
        if ($texto === '') {
            return 'Transferencia de numerario';
        }

        return mb_substr($texto, 0, 255);
    }

    private static function limparResponsavelDeposito(?string $valor): string
    {
        $texto = trim((string)$valor);
        if ($texto === '') {
            throw new RuntimeException('Selecione quem foi fazer o deposito na loteria.');
        }

        return mb_substr($texto, 0, 100);
    }

    private static function buscarDepositoPorId(int $id): ?array
    {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT
                d.*,
                s.data_caixa,
                s.turno_codigo,
                s.turno_nome,
                u.nome AS registrado_por_nome
            FROM caixa_depositos d
            INNER JOIN caixa_sessoes s ON s.id = d.caixa_sessao_id
            INNER JOIN usuarios u ON u.id = d.usuario_id
            WHERE d.id = :id
            LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::normalizarDeposito($row) : null;
    }

    private static function normalizarDeposito(array $row): array
    {
        return [
            'id' => (int)$row['id'],
            'caixa_sessao_id' => (int)$row['caixa_sessao_id'],
            'data_deposito' => (string)$row['data_deposito'],
            'data_caixa' => (string)$row['data_caixa'],
            'turno_codigo' => (int)$row['turno_codigo'],
            'turno_nome' => (string)$row['turno_nome'],
            'valor' => round((float)$row['valor'], 2),
            'descricao' => (string)$row['descricao'],
            'responsavel_nome' => (string)($row['responsavel_nome'] ?? ''),
            'usuario_id' => (int)$row['usuario_id'],
            'registrado_por_nome' => (string)($row['registrado_por_nome'] ?? ''),
        ];
    }

    private static function usuarioEhAdmin(array $usuario): bool
    {
        return (($usuario['perfil'] ?? '') === 'admin');
    }

    private static function sessaoFoiReabertaParaCorrecao(array $sessao): bool
    {
        $observacao = trim((string)($sessao['observacao'] ?? ''));
        if ($observacao === '') {
            return false;
        }

        return mb_stripos($observacao, 'Caixa reaberto por ') === 0;
    }

    private static function turnos(): array
    {
        return [
            ['codigo' => 1, 'nome' => 'Turno 1', 'inicio' => '08:00:00', 'fim' => '12:00:00'],
            ['codigo' => 2, 'nome' => 'Turno 2', 'inicio' => '14:00:00', 'fim' => '18:00:00'],
            ['codigo' => 3, 'nome' => 'Turno 3', 'inicio' => '18:00:01', 'fim' => '21:00:00'],
        ];
    }

    private static function turnoSugerido(?string $dataCaixa = null): array
    {
        $agora = new DateTimeImmutable('now');
        $horaAtual = $agora->format('H:i:s');
        $turnoAtual = self::turnoAtual($agora);
        if ($turnoAtual) {
            return $turnoAtual;
        }

        if ($horaAtual < '08:00:00') {
            $codigo = 1;
        } elseif ($horaAtual < '14:00:00') {
            $codigo = 2;
        } elseif ($horaAtual <= '21:00:00') {
            $codigo = 3;
        } else {
            $codigo = 3;
        }

        foreach (self::turnos() as $turno) {
            if ((int)$turno['codigo'] === $codigo) {
                return [
                    'codigo' => $turno['codigo'],
                    'nome' => $turno['nome'],
                    'inicio' => $turno['inicio'],
                    'fim' => $turno['fim'],
                    'data_caixa' => $dataCaixa ?: $agora->format('Y-m-d'),
                ];
            }
        }

        return [
            'codigo' => 1,
            'nome' => 'Turno 1',
            'inicio' => '08:00:00',
            'fim' => '12:00:00',
            'data_caixa' => $dataCaixa ?: $agora->format('Y-m-d'),
        ];
    }

    private static function resolverTurnoReferencia(?string $dataCaixa = null, ?int $turnoCodigo = null): ?array
    {
        if ($turnoCodigo === null || $turnoCodigo <= 0) {
            return self::turnoAtual();
        }

        foreach (self::turnos() as $turno) {
            if ((int)$turno['codigo'] === $turnoCodigo) {
                return [
                    'codigo' => $turno['codigo'],
                    'nome' => $turno['nome'],
                    'inicio' => $turno['inicio'],
                    'fim' => $turno['fim'],
                    'data_caixa' => $dataCaixa ?: date('Y-m-d'),
                ];
            }
        }

        return null;
    }

    private static function horarioTurnoPorCodigo(int $turnoCodigo, string $campo): string
    {
        foreach (self::turnos() as $turno) {
            if ((int)$turno['codigo'] === $turnoCodigo) {
                return (string)($turno[$campo] ?? '');
            }
        }

        return '';
    }
}
