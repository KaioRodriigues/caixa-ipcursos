<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Calculos.php';
require_once __DIR__ . '/ExcelIntegration.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Caixa.php';

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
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
    }

    if (!$erros) {
        try {
            $usuario = Auth::user();
            if ($usuario) {
                Caixa::validarLancamentoDinheiro($usuario, $input);
            }
        } catch (Throwable $e) {
            $erros[] = $e->getMessage();
        }
    }

    return $erros;
}

function normalizarIdOpcional(mixed $valor): ?int
{
    if ($valor === null || $valor === '') {
        return null;
    }

    $id = (int)$valor;
    return $id > 0 ? $id : null;
}

function normalizarTextoComparacao(string $valor): string
{
    $valor = trim(mb_strtolower($valor, 'UTF-8'));
    if ($valor === '') {
        return '';
    }

    $mapa = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c',
    ];

    return strtr($valor, $mapa);
}

function nomeEhAdministracao(string $valor): bool
{
    $valor = trim(mb_strtolower($valor, 'UTF-8'));
    if ($valor === '') {
        return false;
    }

    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $valor);
    if (is_string($ascii) && $ascii !== '') {
        $valor = $ascii;
    }

    $valor = preg_replace('/[^a-z0-9]+/', '', strtolower($valor)) ?: '';
    return $valor === 'administracao';
}

function listarSetoresAtivos(): array
{
    $pdo = db();
    $stmt = $pdo->query('SELECT id, nome, ativo FROM setores WHERE ativo = 1 ORDER BY nome ASC');

    return array_map(static function (array $row): array {
        return [
            'id' => (int)$row['id'],
            'nome' => (string)$row['nome'],
            'ativo' => (int)$row['ativo'] === 1,
        ];
    }, $stmt->fetchAll());
}

function listarCategoriasSaida(?int $setorId = null): array
{
    $pdo = db();
    $sql = 'SELECT c.id, c.nome, c.setor_id
        FROM categorias_saida c
        INNER JOIN setores s ON s.id = c.setor_id
        WHERE s.ativo = 1';
    $params = [];

    if ($setorId !== null && $setorId > 0) {
        $sql .= ' AND c.setor_id = :setor_id';
        $params[':setor_id'] = $setorId;
    }

    $sql .= ' ORDER BY c.nome ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return array_map(static function (array $row): array {
        return [
            'id' => (int)$row['id'],
            'nome' => (string)$row['nome'],
            'setor_id' => (int)$row['setor_id'],
        ];
    }, $stmt->fetchAll());
}

function listarSubcategoriasFinanceiras(?int $categoriaSaidaId = null): array
{
    $pdo = db();
    $sql = 'SELECT sf.id, sf.nome, sf.categoria_saida_id
        FROM subcategorias_financeiras sf
        INNER JOIN categorias_saida c ON c.id = sf.categoria_saida_id
        INNER JOIN setores s ON s.id = c.setor_id
        WHERE s.ativo = 1';
    $params = [];

    if ($categoriaSaidaId !== null && $categoriaSaidaId > 0) {
        $sql .= ' AND sf.categoria_saida_id = :categoria_saida_id';
        $params[':categoria_saida_id'] = $categoriaSaidaId;
    }

    $sql .= ' ORDER BY sf.nome ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return array_map(static function (array $row): array {
        return [
            'id' => (int)$row['id'],
            'nome' => (string)$row['nome'],
            'categoria_saida_id' => (int)$row['categoria_saida_id'],
        ];
    }, $stmt->fetchAll());
}

function buscarSubcategoriaFinanceiraPorId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, nome, categoria_saida_id FROM subcategorias_financeiras WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function buscarSetorAdministracaoAtivo(): ?array
{
    foreach (listarSetoresAtivos() as $setor) {
        if (nomeEhAdministracao((string)$setor['nome'])) {
            return $setor;
        }
    }

    return null;
}

function garantirSetorAdministracaoAtivo(): array
{
    $setor = buscarSetorAdministracaoAtivo();
    if ($setor) {
        return $setor;
    }

    return criarSetor('Administracao');
}

function listarTiposEntradaAtivos(): array
{
    $pdo = db();
    $stmt = $pdo->query('SELECT id, nome, ativo FROM tipos_entrada WHERE ativo = 1 ORDER BY nome ASC');

    return array_map(static function (array $row): array {
        return [
            'id' => (int)$row['id'],
            'nome' => (string)$row['nome'],
            'ativo' => (int)$row['ativo'] === 1,
        ];
    }, $stmt->fetchAll());
}

function buscarTipoEntradaPorId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, nome, ativo FROM tipos_entrada WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function buscarSetorPorId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, nome, ativo FROM setores WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function buscarCategoriaSaidaPorId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, nome, setor_id FROM categorias_saida WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function movimentoApontaParaAdministracao(PDO $pdo, array $input): bool
{
    $setorId = normalizarIdOpcional($input['setor_id'] ?? null);
    if ($setorId !== null) {
        $setor = buscarSetorPorId($pdo, $setorId);
        if ($setor && nomeEhAdministracao((string)$setor['nome'])) {
            return true;
        }
    }

    $categoriaId = normalizarIdOpcional($input['categoria_saida_id'] ?? null);
    if ($categoriaId !== null) {
        $categoria = buscarCategoriaSaidaPorId($pdo, $categoriaId);
        if ($categoria) {
            $setor = buscarSetorPorId($pdo, (int)$categoria['setor_id']);
            if ($setor && nomeEhAdministracao((string)$setor['nome'])) {
                return true;
            }
        }
    }

    return false;
}

function validarAcessoMovimentoAdministrativo(array $input, array $user): void
{
    if (($input['natureza'] ?? '') !== 'saida') {
        return;
    }

    $pdo = db();
    if (movimentoApontaParaAdministracao($pdo, $input) && (($user['perfil'] ?? '') !== 'admin')) {
        throw new InvalidArgumentException('Somente administrador pode lancar ou alterar saidas da Administracao.');
    }
}

function validarAcessoExclusaoMovimentoAdministrativo(array $movimento, array $user): void
{
    if (($movimento['natureza'] ?? '') !== 'saida') {
        return;
    }

    $setorNome = trim((string)($movimento['setor_nome'] ?? ''));
    if ($setorNome === '' && !empty($movimento['setor_id'])) {
        $setor = buscarSetorPorId(db(), (int)$movimento['setor_id']);
        $setorNome = (string)($setor['nome'] ?? '');
    }

    if ($setorNome !== '' && nomeEhAdministracao($setorNome) && (($user['perfil'] ?? '') !== 'admin')) {
        throw new InvalidArgumentException('Somente administrador pode excluir saidas da Administracao.');
    }
}

function resolverDadosSaida(PDO $pdo, array $input): array
{
    if (($input['natureza'] ?? '') !== 'saida') {
        return [
            'setor_id' => null,
            'setor_nome' => '',
            'categoria_saida_id' => null,
            'categoria_saida_nome' => '',
            'subcategoria_financeira_id' => null,
            'subcategoria_financeira_nome' => '',
        ];
    }

    $setorId = normalizarIdOpcional($input['setor_id'] ?? null);
    $categoriaSaidaId = normalizarIdOpcional($input['categoria_saida_id'] ?? null);
    $subcategoriaFinanceiraId = normalizarIdOpcional($input['subcategoria_financeira_id'] ?? null);
    $setorNome = '';
    $categoriaSaidaNome = '';
    $subcategoriaFinanceiraNome = '';

    if ($setorId !== null) {
        $setor = buscarSetorPorId($pdo, $setorId);
        if (!$setor || (int)$setor['ativo'] !== 1) {
            throw new InvalidArgumentException('Setor informado para a saida e invalido.');
        }
        $setorNome = (string)$setor['nome'];
    }

    if ($categoriaSaidaId !== null) {
        $categoria = buscarCategoriaSaidaPorId($pdo, $categoriaSaidaId);
        if (!$categoria) {
            throw new InvalidArgumentException('Categoria informada para a saida e invalida.');
        }

        $categoriaSaidaNome = (string)$categoria['nome'];
        $setorDaCategoriaId = (int)$categoria['setor_id'];

        if ($setorId !== null && $setorId !== $setorDaCategoriaId) {
            throw new InvalidArgumentException('A categoria selecionada nao pertence ao setor informado.');
        }

        if ($setorId === null) {
            $setorId = $setorDaCategoriaId;
            $setor = buscarSetorPorId($pdo, $setorId);
            if (!$setor || (int)$setor['ativo'] !== 1) {
                throw new InvalidArgumentException('Setor da categoria selecionada e invalido.');
            }
            $setorNome = (string)$setor['nome'];
        }
    }

    $ehAdministracao = $setorNome !== '' && nomeEhAdministracao($setorNome);
    if ($ehAdministracao) {
        if ($categoriaSaidaId === null) {
            throw new InvalidArgumentException('Categoria obrigatoria para saidas da Administracao.');
        }
        if ($subcategoriaFinanceiraId === null) {
            throw new InvalidArgumentException('Subcategoria obrigatoria para saidas da Administracao.');
        }
    }

    if ($subcategoriaFinanceiraId !== null) {
        $subcategoria = buscarSubcategoriaFinanceiraPorId($pdo, $subcategoriaFinanceiraId);
        if (!$subcategoria) {
            throw new InvalidArgumentException('Subcategoria informada para a saida e invalida.');
        }

        if ($categoriaSaidaId !== null && (int)$subcategoria['categoria_saida_id'] !== $categoriaSaidaId) {
            throw new InvalidArgumentException('A subcategoria selecionada nao pertence a categoria informada.');
        }

        if ($categoriaSaidaId === null) {
            $categoriaSaidaId = (int)$subcategoria['categoria_saida_id'];
            $categoria = buscarCategoriaSaidaPorId($pdo, $categoriaSaidaId);
            if (!$categoria) {
                throw new InvalidArgumentException('Categoria da subcategoria informada e invalida.');
            }
            $categoriaSaidaNome = (string)$categoria['nome'];
            $setorId = (int)$categoria['setor_id'];
            $setor = buscarSetorPorId($pdo, $setorId);
            $setorNome = (string)($setor['nome'] ?? '');
        }

        $subcategoriaFinanceiraNome = (string)$subcategoria['nome'];
    }

    return [
        'setor_id' => $setorId,
        'setor_nome' => $setorNome,
        'categoria_saida_id' => $categoriaSaidaId,
        'categoria_saida_nome' => $categoriaSaidaNome,
        'subcategoria_financeira_id' => $subcategoriaFinanceiraId,
        'subcategoria_financeira_nome' => $subcategoriaFinanceiraNome,
    ];
}

function criarCategoriaSaida(string $nome, int $setorId): array
{
    $nome = trim($nome);
    if ($nome === '') {
        throw new InvalidArgumentException('Informe o nome da categoria.');
    }

    $pdo = db();
    $setor = buscarSetorPorId($pdo, $setorId);
    if (!$setor || (int)$setor['ativo'] !== 1) {
        throw new InvalidArgumentException('Setor invalido para criar a categoria.');
    }

    $stmtExiste = $pdo->prepare('SELECT id, nome, setor_id FROM categorias_saida WHERE setor_id = :setor_id AND nome = :nome LIMIT 1');
    $stmtExiste->execute([
        ':setor_id' => $setorId,
        ':nome' => $nome,
    ]);
    $existente = $stmtExiste->fetch();
    if ($existente) {
        return [
            'id' => (int)$existente['id'],
            'nome' => (string)$existente['nome'],
            'setor_id' => (int)$existente['setor_id'],
        ];
    }

    $nome = mb_substr($nome, 0, 100);
    $stmt = $pdo->prepare('INSERT INTO categorias_saida (nome, setor_id) VALUES (:nome, :setor_id)');
    $stmt->execute([
        ':nome' => $nome,
        ':setor_id' => $setorId,
    ]);

    return [
        'id' => (int)$pdo->lastInsertId(),
        'nome' => $nome,
        'setor_id' => $setorId,
    ];
}

function criarSubcategoriaFinanceira(string $nome, int $categoriaSaidaId): array
{
    $nome = trim($nome);
    if ($nome === '') {
        throw new InvalidArgumentException('Informe o nome da subcategoria.');
    }

    $pdo = db();
    $categoria = buscarCategoriaSaidaPorId($pdo, $categoriaSaidaId);
    if (!$categoria) {
        throw new InvalidArgumentException('Categoria invalida para criar a subcategoria.');
    }

    $stmtExiste = $pdo->prepare('SELECT id, nome, categoria_saida_id FROM subcategorias_financeiras WHERE categoria_saida_id = :categoria_saida_id AND nome = :nome LIMIT 1');
    $stmtExiste->execute([
        ':categoria_saida_id' => $categoriaSaidaId,
        ':nome' => $nome,
    ]);
    $existente = $stmtExiste->fetch();
    if ($existente) {
        return [
            'id' => (int)$existente['id'],
            'nome' => (string)$existente['nome'],
            'categoria_saida_id' => (int)$existente['categoria_saida_id'],
        ];
    }

    $nome = mb_substr($nome, 0, 100);
    $stmt = $pdo->prepare('INSERT INTO subcategorias_financeiras (nome, categoria_saida_id) VALUES (:nome, :categoria_saida_id)');
    $stmt->execute([
        ':nome' => $nome,
        ':categoria_saida_id' => $categoriaSaidaId,
    ]);

    return [
        'id' => (int)$pdo->lastInsertId(),
        'nome' => $nome,
        'categoria_saida_id' => $categoriaSaidaId,
    ];
}

function atualizarCategoriaSaida(int $id, string $nome, int $setorId): array
{
    $nome = trim($nome);
    if ($id <= 0) {
        throw new InvalidArgumentException('Categoria invalida.');
    }
    if ($nome === '') {
        throw new InvalidArgumentException('Informe o nome da categoria.');
    }

    $pdo = db();
    $categoria = buscarCategoriaSaidaPorId($pdo, $id);
    if (!$categoria) {
        throw new InvalidArgumentException('Categoria nao encontrada.');
    }

    $setor = buscarSetorPorId($pdo, $setorId);
    if (!$setor || (int)$setor['ativo'] !== 1) {
        throw new InvalidArgumentException('Setor invalido para a categoria.');
    }

    $stmtDuplicado = $pdo->prepare('SELECT id FROM categorias_saida WHERE setor_id = :setor_id AND nome = :nome AND id <> :id LIMIT 1');
    $stmtDuplicado->execute([
        ':setor_id' => $setorId,
        ':nome' => $nome,
        ':id' => $id,
    ]);
    if ($stmtDuplicado->fetch()) {
        throw new InvalidArgumentException('Ja existe uma categoria com esse nome neste setor.');
    }

    $nome = mb_substr($nome, 0, 100);
    $stmt = $pdo->prepare('UPDATE categorias_saida SET nome = :nome, setor_id = :setor_id WHERE id = :id');
    $stmt->execute([
        ':nome' => $nome,
        ':setor_id' => $setorId,
        ':id' => $id,
    ]);

    return [
        'id' => $id,
        'nome' => $nome,
        'setor_id' => $setorId,
    ];
}

function excluirCategoriaSaida(int $id): void
{
    if ($id <= 0) {
        throw new InvalidArgumentException('Categoria invalida.');
    }

    $pdo = db();
    $categoria = buscarCategoriaSaidaPorId($pdo, $id);
    if (!$categoria) {
        throw new InvalidArgumentException('Categoria nao encontrada.');
    }

    $stmtSubcategorias = $pdo->prepare('SELECT COUNT(*) FROM subcategorias_financeiras WHERE categoria_saida_id = :id');
    $stmtSubcategorias->execute([':id' => $id]);
    if ((int)$stmtSubcategorias->fetchColumn() > 0) {
        throw new InvalidArgumentException('Exclua primeiro as subcategorias vinculadas a esta categoria.');
    }

    $stmtUso = $pdo->prepare('SELECT COUNT(*) FROM caixa_movimento WHERE categoria_saida_id = :id');
    $stmtUso->execute([':id' => $id]);
    if ((int)$stmtUso->fetchColumn() > 0) {
        throw new InvalidArgumentException('Nao e possivel excluir uma categoria que ja possui lancamentos.');
    }

    $stmt = $pdo->prepare('DELETE FROM categorias_saida WHERE id = :id');
    $stmt->execute([':id' => $id]);
}

function atualizarSubcategoriaFinanceira(int $id, string $nome, int $categoriaSaidaId): array
{
    $nome = trim($nome);
    if ($id <= 0) {
        throw new InvalidArgumentException('Subcategoria invalida.');
    }
    if ($nome === '') {
        throw new InvalidArgumentException('Informe o nome da subcategoria.');
    }

    $pdo = db();
    $subcategoria = buscarSubcategoriaFinanceiraPorId($pdo, $id);
    if (!$subcategoria) {
        throw new InvalidArgumentException('Subcategoria nao encontrada.');
    }

    $categoria = buscarCategoriaSaidaPorId($pdo, $categoriaSaidaId);
    if (!$categoria) {
        throw new InvalidArgumentException('Categoria invalida para a subcategoria.');
    }

    $stmtDuplicado = $pdo->prepare('SELECT id FROM subcategorias_financeiras WHERE categoria_saida_id = :categoria_saida_id AND nome = :nome AND id <> :id LIMIT 1');
    $stmtDuplicado->execute([
        ':categoria_saida_id' => $categoriaSaidaId,
        ':nome' => $nome,
        ':id' => $id,
    ]);
    if ($stmtDuplicado->fetch()) {
        throw new InvalidArgumentException('Ja existe uma subcategoria com esse nome nesta categoria.');
    }

    $nome = mb_substr($nome, 0, 100);
    $stmt = $pdo->prepare('UPDATE subcategorias_financeiras SET nome = :nome, categoria_saida_id = :categoria_saida_id WHERE id = :id');
    $stmt->execute([
        ':nome' => $nome,
        ':categoria_saida_id' => $categoriaSaidaId,
        ':id' => $id,
    ]);

    return [
        'id' => $id,
        'nome' => $nome,
        'categoria_saida_id' => $categoriaSaidaId,
    ];
}

function excluirSubcategoriaFinanceira(int $id): void
{
    if ($id <= 0) {
        throw new InvalidArgumentException('Subcategoria invalida.');
    }

    $pdo = db();
    $subcategoria = buscarSubcategoriaFinanceiraPorId($pdo, $id);
    if (!$subcategoria) {
        throw new InvalidArgumentException('Subcategoria nao encontrada.');
    }

    $stmtUso = $pdo->prepare('SELECT COUNT(*) FROM caixa_movimento WHERE subcategoria_financeira_id = :id');
    $stmtUso->execute([':id' => $id]);
    if ((int)$stmtUso->fetchColumn() > 0) {
        throw new InvalidArgumentException('Nao e possivel excluir uma subcategoria que ja possui lancamentos.');
    }

    $stmt = $pdo->prepare('DELETE FROM subcategorias_financeiras WHERE id = :id');
    $stmt->execute([':id' => $id]);
}

function criarSetor(string $nome): array
{
    $nome = trim($nome);
    if ($nome === '') {
        throw new InvalidArgumentException('Informe o nome do setor.');
    }

    $pdo = db();
    $stmtExiste = $pdo->prepare('SELECT id, nome, ativo FROM setores WHERE nome = :nome LIMIT 1');
    $stmtExiste->execute([':nome' => $nome]);
    $existente = $stmtExiste->fetch();

    if ($existente) {
        if ((int)$existente['ativo'] !== 1) {
            $stmtReativar = $pdo->prepare('UPDATE setores SET ativo = 1 WHERE id = :id');
            $stmtReativar->execute([':id' => (int)$existente['id']]);
        }

        return [
            'id' => (int)$existente['id'],
            'nome' => (string)$existente['nome'],
            'ativo' => true,
        ];
    }

    $nome = mb_substr($nome, 0, 100);
    $stmt = $pdo->prepare('INSERT INTO setores (nome, ativo) VALUES (:nome, 1)');
    $stmt->execute([':nome' => $nome]);

    return [
        'id' => (int)$pdo->lastInsertId(),
        'nome' => $nome,
        'ativo' => true,
    ];
}

function atualizarSetor(int $id, string $nome): array
{
    $nome = trim($nome);
    if ($id <= 0) {
        throw new InvalidArgumentException('Setor invalido.');
    }
    if ($nome === '') {
        throw new InvalidArgumentException('Informe o nome do setor.');
    }

    $pdo = db();
    $setor = buscarSetorPorId($pdo, $id);
    if (!$setor) {
        throw new InvalidArgumentException('Setor nao encontrado.');
    }

    $stmtDuplicado = $pdo->prepare('SELECT id FROM setores WHERE nome = :nome AND id <> :id LIMIT 1');
    $stmtDuplicado->execute([
        ':nome' => $nome,
        ':id' => $id,
    ]);
    if ($stmtDuplicado->fetch()) {
        throw new InvalidArgumentException('Ja existe um setor com esse nome.');
    }

    $nome = mb_substr($nome, 0, 100);
    $stmt = $pdo->prepare('UPDATE setores SET nome = :nome WHERE id = :id');
    $stmt->execute([
        ':nome' => $nome,
        ':id' => $id,
    ]);

    return [
        'id' => $id,
        'nome' => $nome,
        'ativo' => (int)$setor['ativo'] === 1,
    ];
}

function excluirSetor(int $id): void
{
    if ($id <= 0) {
        throw new InvalidArgumentException('Setor invalido.');
    }

    $pdo = db();
    $setor = buscarSetorPorId($pdo, $id);
    if (!$setor) {
        throw new InvalidArgumentException('Setor nao encontrado.');
    }

    $stmtCategorias = $pdo->prepare('SELECT COUNT(*) FROM categorias_saida WHERE setor_id = :setor_id');
    $stmtCategorias->execute([':setor_id' => $id]);
    if ((int)$stmtCategorias->fetchColumn() > 0) {
        throw new InvalidArgumentException('Nao e possivel excluir um setor que possui categorias cadastradas.');
    }

    $stmtMovimentos = $pdo->prepare('SELECT COUNT(*) FROM caixa_movimento WHERE setor_id = :setor_id');
    $stmtMovimentos->execute([':setor_id' => $id]);
    if ((int)$stmtMovimentos->fetchColumn() > 0) {
        throw new InvalidArgumentException('Nao e possivel excluir um setor que ja foi usado em saidas.');
    }

    $stmt = $pdo->prepare('DELETE FROM setores WHERE id = :id');
    $stmt->execute([':id' => $id]);
}

function criarTipoEntrada(string $nome): array
{
    $nome = trim($nome);
    if ($nome === '') {
        throw new InvalidArgumentException('Informe o nome do tipo.');
    }

    $pdo = db();
    $stmtExiste = $pdo->prepare('SELECT id, nome, ativo FROM tipos_entrada WHERE nome = :nome LIMIT 1');
    $stmtExiste->execute([':nome' => $nome]);
    $existente = $stmtExiste->fetch();

    if ($existente) {
        if ((int)$existente['ativo'] !== 1) {
            $stmtReativar = $pdo->prepare('UPDATE tipos_entrada SET ativo = 1 WHERE id = :id');
            $stmtReativar->execute([':id' => (int)$existente['id']]);
        }

        return [
            'id' => (int)$existente['id'],
            'nome' => (string)$existente['nome'],
            'ativo' => true,
        ];
    }

    $nome = mb_substr($nome, 0, 100);
    $stmt = $pdo->prepare('INSERT INTO tipos_entrada (nome, ativo) VALUES (:nome, 1)');
    $stmt->execute([':nome' => $nome]);

    return [
        'id' => (int)$pdo->lastInsertId(),
        'nome' => $nome,
        'ativo' => true,
    ];
}

function atualizarTipoEntrada(int $id, string $nome): array
{
    $nome = trim($nome);
    if ($id <= 0) {
        throw new InvalidArgumentException('Tipo invalido.');
    }
    if ($nome === '') {
        throw new InvalidArgumentException('Informe o nome do tipo.');
    }

    $pdo = db();
    $tipo = buscarTipoEntradaPorId($pdo, $id);
    if (!$tipo) {
        throw new InvalidArgumentException('Tipo nao encontrado.');
    }

    $stmtDuplicado = $pdo->prepare('SELECT id FROM tipos_entrada WHERE nome = :nome AND id <> :id LIMIT 1');
    $stmtDuplicado->execute([
        ':nome' => $nome,
        ':id' => $id,
    ]);
    if ($stmtDuplicado->fetch()) {
        throw new InvalidArgumentException('Ja existe um tipo com esse nome.');
    }

    $nome = mb_substr($nome, 0, 100);
    $stmt = $pdo->prepare('UPDATE tipos_entrada SET nome = :nome WHERE id = :id');
    $stmt->execute([
        ':nome' => $nome,
        ':id' => $id,
    ]);

    return [
        'id' => $id,
        'nome' => $nome,
        'ativo' => (int)$tipo['ativo'] === 1,
    ];
}

function excluirTipoEntrada(int $id): void
{
    if ($id <= 0) {
        throw new InvalidArgumentException('Tipo invalido.');
    }

    $pdo = db();
    $tipo = buscarTipoEntradaPorId($pdo, $id);
    if (!$tipo) {
        throw new InvalidArgumentException('Tipo nao encontrado.');
    }

    $stmtMovimentos = $pdo->prepare("SELECT COUNT(*) FROM caixa_movimento WHERE natureza = 'entrada' AND tipo_categoria = :nome");
    $stmtMovimentos->execute([':nome' => (string)$tipo['nome']]);
    if ((int)$stmtMovimentos->fetchColumn() > 0) {
        throw new InvalidArgumentException('Nao e possivel excluir um tipo que ja foi usado em entradas.');
    }

    $stmt = $pdo->prepare('DELETE FROM tipos_entrada WHERE id = :id');
    $stmt->execute([':id' => $id]);
}

function movimentoUsaDinheiro(array $movimento): bool
{
    return Calculos::normalizarFormaPagamento((string)($movimento['forma_pagamento'] ?? '')) === 'Dinheiro';
}

function registrarAuditoriaMovimentoDinheiro(PDO $pdo, array $usuario, string $acao, ?array $antes, ?array $depois, ?string $motivo = null): void
{
    $referencia = $depois ?: $antes ?: [];
    $stmt = $pdo->prepare('INSERT INTO caixa_movimento_auditoria
        (movimento_id, grupo_parcelado_id, data_movimento, acao, antes_json, depois_json, motivo, usuario_id, usuario_nome)
        VALUES
        (:movimento_id, :grupo_parcelado_id, :data_movimento, :acao, :antes_json, :depois_json, :motivo, :usuario_id, :usuario_nome)');
    $stmt->execute([
        ':movimento_id' => isset($referencia['id']) ? (int)$referencia['id'] : null,
        ':grupo_parcelado_id' => ($referencia['grupo_parcelado_id'] ?? null) ?: null,
        ':data_movimento' => ($referencia['data_movimento'] ?? null) ?: null,
        ':acao' => $acao,
        ':antes_json' => $antes ? json_encode($antes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ':depois_json' => $depois ? json_encode($depois, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ':motivo' => $motivo ? mb_substr(trim($motivo), 0, 255) : null,
        ':usuario_id' => (int)($usuario['id'] ?? 0),
        ':usuario_nome' => mb_substr((string)($usuario['nome'] ?? ''), 0, 100),
    ]);
}

function resolverTipoItem(array $input): array
{
    $tipoCategoria = trim((string)($input['tipo_categoria'] ?? 'Outros'));

    if (($input['natureza'] ?? '') === 'saida') {
        $categoriaSaidaNome = trim((string)($input['categoria_saida_nome'] ?? ''));
        $setorNome = trim((string)($input['setor_nome'] ?? ''));
        if ($setorNome !== '' && nomeEhAdministracao($setorNome)) {
            $subcategoriaFinanceiraNome = trim((string)($input['subcategoria_financeira_nome'] ?? ''));
            return [
                $categoriaSaidaNome !== '' ? $categoriaSaidaNome : 'Administracao',
                $subcategoriaFinanceiraNome !== '' ? $subcategoriaFinanceiraNome : ($categoriaSaidaNome !== '' ? $categoriaSaidaNome : 'Saida')
            ];
        }
        return ['Saida', $categoriaSaidaNome !== '' ? $categoriaSaidaNome : 'Saida'];
    }

    return [$tipoCategoria !== '' ? $tipoCategoria : 'Outros', $tipoCategoria !== '' ? $tipoCategoria : 'Outros'];
}

function gerarGrupoParceladoId(): string
{
    try {
        return bin2hex(random_bytes(16));
    } catch (Throwable $_e) {
        return sha1(uniqid('parcelado_', true));
    }
}

function movimentoEhCreditoEntrada(array $movimento): bool
{
    return ($movimento['natureza'] ?? '') === 'entrada'
        && Calculos::normalizarFormaPagamento((string)($movimento['forma_pagamento'] ?? '')) === 'Credito';
}

function inputEhCreditoParcelado(array $input, string $forma, int $totalParcelas): bool
{
    return ($input['natureza'] ?? 'entrada') === 'entrada'
        && $forma === 'Credito'
        && !empty($input['parcelado'])
        && $totalParcelas > 1;
}

function inputEhCreditoAvistaDiferido(array $input, string $forma, int $totalParcelas): bool
{
    return ($input['natureza'] ?? 'entrada') === 'entrada'
        && $forma === 'Credito'
        && empty($input['parcelado'])
        && $totalParcelas <= 1;
}

function persistirMovimento(PDO $pdo, array $input, string $colaboradorNome): array
{
    $parcelado = !empty($input['parcelado']) ? 1 : 0;
    $totalParcelas = max(1, (int)($input['total_parcelas'] ?? 1));
    $forma = Calculos::normalizarFormaPagamento((string)($input['forma_pagamento'] ?? 'Pix'));
    $dadosSaida = resolverDadosSaida($pdo, $input);
    $input = array_merge($input, [
        'setor_id' => $dadosSaida['setor_id'],
        'setor_nome' => $dadosSaida['setor_nome'],
        'categoria_saida_id' => $dadosSaida['categoria_saida_id'],
        'categoria_saida_nome' => $dadosSaida['categoria_saida_nome'],
        'subcategoria_financeira_id' => $dadosSaida['subcategoria_financeira_id'],
        'subcategoria_financeira_nome' => $dadosSaida['subcategoria_financeira_nome'],
    ]);
    [$tipoCategoria, $tipoItem] = resolverTipoItem($input);

    $sql = 'INSERT INTO caixa_movimento
        (data_movimento, natureza, tipo_categoria, tipo_item, descricao, observacao, valor, forma_pagamento, parcelado, parcela_atual, total_parcelas, grupo_parcelado_id, tipo_registro, impacta_resumo, data_venda_origem, setor_id, categoria_saida_id, subcategoria_financeira_id, colaborador)
        VALUES
        (:data_movimento, :natureza, :tipo_categoria, :tipo_item, :descricao, :observacao, :valor, :forma_pagamento, :parcelado, :parcela_atual, :total_parcelas, :grupo_parcelado_id, :tipo_registro, :impacta_resumo, :data_venda_origem, :setor_id, :categoria_saida_id, :subcategoria_financeira_id, :colaborador)';

    $stmt = $pdo->prepare($sql);
    $datasSincronizadas = [];
    $dataVenda = (string)$input['data_movimento'];

    if (inputEhCreditoParcelado($input, $forma, $totalParcelas)) {
        $grupoParceladoId = gerarGrupoParceladoId();

        $stmt->execute([
            ':data_movimento' => $dataVenda,
            ':natureza' => $input['natureza'],
            ':tipo_categoria' => $tipoCategoria,
            ':tipo_item' => $tipoItem,
            ':descricao' => $input['descricao'] ?: 'Sem descricao',
            ':observacao' => trim((string)($input['observacao'] ?? '')) ?: null,
            ':valor' => (float)$input['valor'],
            ':forma_pagamento' => $forma,
            ':parcelado' => 1,
            ':parcela_atual' => 0,
            ':total_parcelas' => $totalParcelas,
            ':grupo_parcelado_id' => $grupoParceladoId,
            ':tipo_registro' => 'venda_parcelada',
            ':impacta_resumo' => 0,
            ':data_venda_origem' => $dataVenda,
            ':setor_id' => $input['natureza'] === 'saida' ? $input['setor_id'] : null,
            ':categoria_saida_id' => $input['natureza'] === 'saida' ? $input['categoria_saida_id'] : null,
            ':subcategoria_financeira_id' => $input['natureza'] === 'saida' ? $input['subcategoria_financeira_id'] : null,
            ':colaborador' => $colaboradorNome,
        ]);
        $datasSincronizadas[$dataVenda] = true;

        $parcelas = Calculos::gerarParcelas($dataVenda, (float)$input['valor'], $totalParcelas, 1);
        foreach ($parcelas as $parcela) {
            $stmt->execute([
                ':data_movimento' => $parcela['data_movimento'],
                ':natureza' => $input['natureza'],
                ':tipo_categoria' => $tipoCategoria,
                ':tipo_item' => $tipoItem,
                ':descricao' => $input['descricao'] ?: 'Sem descricao',
                ':observacao' => trim((string)($input['observacao'] ?? '')) ?: null,
                ':valor' => $parcela['valor'],
                ':forma_pagamento' => $forma,
                ':parcelado' => 1,
                ':parcela_atual' => $parcela['parcela_atual'],
                ':total_parcelas' => $parcela['total_parcelas'],
                ':grupo_parcelado_id' => $grupoParceladoId,
                ':tipo_registro' => 'recebimento_parcela',
                ':impacta_resumo' => 1,
                ':data_venda_origem' => $dataVenda,
                ':setor_id' => $input['natureza'] === 'saida' ? $input['setor_id'] : null,
                ':categoria_saida_id' => $input['natureza'] === 'saida' ? $input['categoria_saida_id'] : null,
                ':subcategoria_financeira_id' => $input['natureza'] === 'saida' ? $input['subcategoria_financeira_id'] : null,
                ':colaborador' => $colaboradorNome,
            ]);
            $datasSincronizadas[$parcela['data_movimento']] = true;
        }
    } elseif (inputEhCreditoAvistaDiferido($input, $forma, $totalParcelas)) {
        $grupoParceladoId = gerarGrupoParceladoId();
        $dataRecebimento = Calculos::dataRecebimentoCreditoAvista($dataVenda);

        $stmt->execute([
            ':data_movimento' => $dataVenda,
            ':natureza' => $input['natureza'],
            ':tipo_categoria' => $tipoCategoria,
            ':tipo_item' => $tipoItem,
            ':descricao' => $input['descricao'] ?: 'Sem descricao',
            ':observacao' => trim((string)($input['observacao'] ?? '')) ?: null,
            ':valor' => (float)$input['valor'],
            ':forma_pagamento' => $forma,
            ':parcelado' => 0,
            ':parcela_atual' => 0,
            ':total_parcelas' => 1,
            ':grupo_parcelado_id' => $grupoParceladoId,
            ':tipo_registro' => 'venda_credito_avista',
            ':impacta_resumo' => 0,
            ':data_venda_origem' => $dataVenda,
            ':setor_id' => $input['natureza'] === 'saida' ? $input['setor_id'] : null,
            ':categoria_saida_id' => $input['natureza'] === 'saida' ? $input['categoria_saida_id'] : null,
            ':subcategoria_financeira_id' => $input['natureza'] === 'saida' ? $input['subcategoria_financeira_id'] : null,
            ':colaborador' => $colaboradorNome,
        ]);
        $datasSincronizadas[$dataVenda] = true;

        $stmt->execute([
            ':data_movimento' => $dataRecebimento,
            ':natureza' => $input['natureza'],
            ':tipo_categoria' => $tipoCategoria,
            ':tipo_item' => $tipoItem,
            ':descricao' => $input['descricao'] ?: 'Sem descricao',
            ':observacao' => trim((string)($input['observacao'] ?? '')) ?: null,
            ':valor' => (float)$input['valor'],
            ':forma_pagamento' => $forma,
            ':parcelado' => 0,
            ':parcela_atual' => 1,
            ':total_parcelas' => 1,
            ':grupo_parcelado_id' => $grupoParceladoId,
            ':tipo_registro' => 'recebimento_credito_avista',
            ':impacta_resumo' => 1,
            ':data_venda_origem' => $dataVenda,
            ':setor_id' => $input['natureza'] === 'saida' ? $input['setor_id'] : null,
            ':categoria_saida_id' => $input['natureza'] === 'saida' ? $input['categoria_saida_id'] : null,
            ':subcategoria_financeira_id' => $input['natureza'] === 'saida' ? $input['subcategoria_financeira_id'] : null,
            ':colaborador' => $colaboradorNome,
        ]);
        $datasSincronizadas[$dataRecebimento] = true;
    } else {
        $stmt->execute([
            ':data_movimento' => $input['data_movimento'],
            ':natureza' => $input['natureza'],
            ':tipo_categoria' => $tipoCategoria,
            ':tipo_item' => $tipoItem,
            ':descricao' => $input['descricao'] ?: 'Sem descricao',
            ':observacao' => trim((string)($input['observacao'] ?? '')) ?: null,
            ':valor' => (float)$input['valor'],
            ':forma_pagamento' => $forma,
            ':parcelado' => 0,
            ':parcela_atual' => 1,
            ':total_parcelas' => 1,
            ':grupo_parcelado_id' => null,
            ':tipo_registro' => 'padrao',
            ':impacta_resumo' => 1,
            ':data_venda_origem' => null,
            ':setor_id' => $input['natureza'] === 'saida' ? $input['setor_id'] : null,
            ':categoria_saida_id' => $input['natureza'] === 'saida' ? $input['categoria_saida_id'] : null,
            ':subcategoria_financeira_id' => $input['natureza'] === 'saida' ? $input['subcategoria_financeira_id'] : null,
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
    return movimentoEhCreditoEntrada($movimento)
        && (int)($movimento['parcelado'] ?? 0) === 1
        && (int)($movimento['total_parcelas'] ?? 1) > 1;
}

function movimentoEhCreditoAvistaDiferido(array $movimento): bool
{
    $tipoRegistro = (string)($movimento['tipo_registro'] ?? 'padrao');

    return movimentoEhCreditoEntrada($movimento)
        && in_array($tipoRegistro, ['venda_credito_avista', 'recebimento_credito_avista'], true);
}

function movimentoEhGrupoCartaoComRecebimentoFuturo(array $movimento): bool
{
    return movimentoEhGrupoParcelado($movimento) || movimentoEhCreditoAvistaDiferido($movimento);
}

function listarMovimentosRelacionados(array $movimento): array
{
    $pdo = db();

    if (!movimentoEhGrupoCartaoComRecebimentoFuturo($movimento)) {
        return [$movimento];
    }

    $grupoParceladoId = trim((string)($movimento['grupo_parcelado_id'] ?? ''));

    if ($grupoParceladoId !== '') {
        $stmt = $pdo->prepare('SELECT * FROM caixa_movimento
            WHERE grupo_parcelado_id = :grupo_parcelado_id
            ORDER BY data_movimento ASC, parcela_atual ASC, id ASC');
        $stmt->execute([':grupo_parcelado_id' => $grupoParceladoId]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM caixa_movimento
            WHERE parcelado = 1
              AND natureza = :natureza
              AND forma_pagamento = :forma_pagamento
              AND descricao = :descricao
              AND colaborador = :colaborador
              AND total_parcelas = :total_parcelas
              AND tipo_item = :tipo_item
              AND data_criacao = :data_criacao
            ORDER BY data_movimento ASC, parcela_atual ASC, id ASC');
        $stmt->execute([
            ':natureza' => $movimento['natureza'],
            ':forma_pagamento' => $movimento['forma_pagamento'],
            ':descricao' => $movimento['descricao'],
            ':colaborador' => $movimento['colaborador'],
            ':total_parcelas' => (int)$movimento['total_parcelas'],
            ':tipo_item' => $movimento['tipo_item'],
            ':data_criacao' => $movimento['data_criacao'],
        ]);
    }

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
        'data_movimento' => (string)($input['data_movimento'] ?? ($movimentoOriginal['data_venda_origem'] ?: $movimentoOriginal['data_movimento'])),
        'natureza' => (string)($input['natureza'] ?? $movimentoOriginal['natureza']),
        'tipo_categoria' => $tipoCategoria !== '' ? $tipoCategoria : (string)$movimentoOriginal['tipo_categoria'],
        'tipo_personalizado' => $tipoPersonalizado !== '' ? $tipoPersonalizado : ((string)($movimentoOriginal['tipo_categoria'] ?? '') === 'Outros' ? (string)$movimentoOriginal['tipo_item'] : ''),
        'descricao' => trim((string)($input['descricao'] ?? $movimentoOriginal['descricao'])),
        'observacao' => trim((string)($input['observacao'] ?? ($movimentoOriginal['observacao'] ?? ''))),
        'valor' => isset($input['valor']) ? (float)$input['valor'] : (float)$movimentoOriginal['valor'],
        'forma_pagamento' => (string)($input['forma_pagamento'] ?? $movimentoOriginal['forma_pagamento']),
        'parcelado' => isset($input['parcelado']) ? (bool)$input['parcelado'] : ((int)$movimentoOriginal['parcelado'] === 1),
        'total_parcelas' => isset($input['total_parcelas']) ? (int)$input['total_parcelas'] : (int)$movimentoOriginal['total_parcelas'],
        'setor_id' => array_key_exists('setor_id', $input) ? normalizarIdOpcional($input['setor_id']) : normalizarIdOpcional($movimentoOriginal['setor_id'] ?? null),
        'categoria_saida_id' => array_key_exists('categoria_saida_id', $input) ? normalizarIdOpcional($input['categoria_saida_id']) : normalizarIdOpcional($movimentoOriginal['categoria_saida_id'] ?? null),
        'subcategoria_financeira_id' => array_key_exists('subcategoria_financeira_id', $input) ? normalizarIdOpcional($input['subcategoria_financeira_id']) : normalizarIdOpcional($movimentoOriginal['subcategoria_financeira_id'] ?? null),
    ];
}

function atualizarMovimentoPorId(int $id, array $input, array $usuario): array
{
    $movimento = buscarMovimentoPorId($id);
    if (!$movimento) {
        throw new RuntimeException('Movimento nao encontrado.');
    }

    $relacionados = listarMovimentosRelacionados($movimento);
    $datasAntigas = datasDosMovimentos($relacionados);
    $payload = montarPayloadMovimentoAtualizado($movimento, $input);

    if (movimentoUsaDinheiro($movimento) || movimentoUsaDinheiro($payload)) {
        Caixa::validarAlteracaoMovimentoDinheiro($usuario, $movimento, 'editar');
    }

    $erros = validarMovimento($payload);
    if ($erros) {
        throw new InvalidArgumentException(implode(' | ', $erros));
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $deveRecriar = count($relacionados) > 1
            || inputEhCreditoParcelado(
                $payload,
                Calculos::normalizarFormaPagamento((string)($payload['forma_pagamento'] ?? '')),
                (int)($payload['total_parcelas'] ?? 1)
            )
            || inputEhCreditoAvistaDiferido(
                $payload,
                Calculos::normalizarFormaPagamento((string)($payload['forma_pagamento'] ?? '')),
                (int)($payload['total_parcelas'] ?? 1)
            );

        if ($deveRecriar) {
            $ids = array_map(static fn(array $row): int => (int)$row['id'], $relacionados);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmtDelete = $pdo->prepare("DELETE FROM caixa_movimento WHERE id IN ({$placeholders})");
            $stmtDelete->execute($ids);
            $datasNovas = persistirMovimento($pdo, $payload, (string)$movimento['colaborador']);
            if (movimentoUsaDinheiro($movimento) || movimentoUsaDinheiro($payload)) {
                registrarAuditoriaMovimentoDinheiro(
                    $pdo,
                    $usuario,
                    'edicao',
                    ['origem' => $relacionados],
                    ['resultado' => listarMovimentosRelacionados(buscarMovimentoPorId((int)$pdo->lastInsertId()) ?: [])],
                    'Edicao de lancamento em dinheiro'
                );
            }
        } else {
            $dadosSaida = resolverDadosSaida($pdo, $payload);
            $payload = array_merge($payload, [
                'setor_id' => $dadosSaida['setor_id'],
                'categoria_saida_id' => $dadosSaida['categoria_saida_id'],
                'categoria_saida_nome' => $dadosSaida['categoria_saida_nome'],
                'subcategoria_financeira_id' => $dadosSaida['subcategoria_financeira_id'],
                'subcategoria_financeira_nome' => $dadosSaida['subcategoria_financeira_nome'],
            ]);
            [$tipoCategoria, $tipoItem] = resolverTipoItem($payload);
            $stmtUpdate = $pdo->prepare('UPDATE caixa_movimento
                SET data_movimento = :data_movimento,
                    natureza = :natureza,
                    tipo_categoria = :tipo_categoria,
                    tipo_item = :tipo_item,
                    descricao = :descricao,
                    observacao = :observacao,
                    valor = :valor,
                    forma_pagamento = :forma_pagamento,
                    parcelado = :parcelado,
                    parcela_atual = :parcela_atual,
                    total_parcelas = :total_parcelas,
                    grupo_parcelado_id = :grupo_parcelado_id,
                    tipo_registro = :tipo_registro,
                    impacta_resumo = :impacta_resumo,
                    data_venda_origem = :data_venda_origem,
                    setor_id = :setor_id,
                    categoria_saida_id = :categoria_saida_id,
                    subcategoria_financeira_id = :subcategoria_financeira_id
                WHERE id = :id');
            $stmtUpdate->execute([
                ':data_movimento' => $payload['data_movimento'],
                ':natureza' => $payload['natureza'],
                ':tipo_categoria' => $tipoCategoria,
                ':tipo_item' => $tipoItem,
                ':descricao' => $payload['descricao'],
                ':observacao' => trim((string)($payload['observacao'] ?? '')) ?: null,
                ':valor' => (float)$payload['valor'],
                ':forma_pagamento' => Calculos::normalizarFormaPagamento((string)$payload['forma_pagamento']),
                ':parcelado' => 0,
                ':parcela_atual' => 1,
                ':total_parcelas' => 1,
                ':grupo_parcelado_id' => null,
                ':tipo_registro' => 'padrao',
                ':impacta_resumo' => 1,
                ':data_venda_origem' => null,
                ':setor_id' => $payload['natureza'] === 'saida' ? $payload['setor_id'] : null,
                ':categoria_saida_id' => $payload['natureza'] === 'saida' ? $payload['categoria_saida_id'] : null,
                ':subcategoria_financeira_id' => $payload['natureza'] === 'saida' ? $payload['subcategoria_financeira_id'] : null,
                ':id' => $id,
            ]);
            $datasNovas = [(string)$payload['data_movimento']];
            if (movimentoUsaDinheiro($movimento) || movimentoUsaDinheiro($payload)) {
                $atualizado = buscarMovimentoPorId($id);
                registrarAuditoriaMovimentoDinheiro($pdo, $usuario, 'edicao', $movimento, $atualizado, 'Edicao de lancamento em dinheiro');
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return array_values(array_unique(array_merge($datasAntigas, $datasNovas)));
}

function excluirMovimentoPorId(int $id, array $usuario): array
{
    $movimento = buscarMovimentoPorId($id);
    if (!$movimento) {
        throw new RuntimeException('Movimento nao encontrado.');
    }

    $relacionados = listarMovimentosRelacionados($movimento);
    foreach ($relacionados as $relacionado) {
        if (movimentoUsaDinheiro($relacionado)) {
            Caixa::validarAlteracaoMovimentoDinheiro($usuario, $relacionado, 'excluir');
            break;
        }
    }
    $datas = datasDosMovimentos($relacionados);
    $ids = array_map(static fn(array $row): int => (int)$row['id'], $relacionados);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $haDinheiro = false;
        foreach ($relacionados as $relacionado) {
            if (movimentoUsaDinheiro($relacionado)) {
                $haDinheiro = true;
                break;
            }
        }
        if ($haDinheiro) {
            registrarAuditoriaMovimentoDinheiro($pdo, $usuario, 'exclusao', ['origem' => $relacionados], null, 'Exclusao de lancamento em dinheiro');
        }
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
    $setorAdministracao = buscarSetorAdministracaoAtivo();
    $setorAdministracaoId = (int)($setorAdministracao['id'] ?? 0);
    $sql = 'SELECT
            m.*,
            s.nome AS setor_nome,
            cs.nome AS categoria_saida_nome,
            sf.nome AS subcategoria_financeira_nome
        FROM caixa_movimento m
        LEFT JOIN setores s ON s.id = m.setor_id
        LEFT JOIN categorias_saida cs ON cs.id = m.categoria_saida_id
        LEFT JOIN subcategorias_financeiras sf ON sf.id = m.subcategoria_financeira_id
        WHERE (m.natureza <> :natureza_saida OR m.setor_id IS NULL OR m.setor_id <> :setor_administracao_id)';

    if (!empty($dataFiltro)) {
        $stmt = $pdo->prepare($sql . ' AND m.data_movimento = :data ORDER BY m.id DESC');
        $stmt->execute([
            ':natureza_saida' => 'saida',
            ':setor_administracao_id' => $setorAdministracaoId,
            ':data' => $dataFiltro,
        ]);
        return $stmt->fetchAll();
    }

    $stmt = $pdo->prepare($sql . ' ORDER BY m.data_movimento DESC, m.id DESC LIMIT 300');
    $stmt->execute([
        ':natureza_saida' => 'saida',
        ':setor_administracao_id' => $setorAdministracaoId,
    ]);
    return $stmt->fetchAll();
}

function listarMovimentosAdministrativos(string $dataInicio, string $dataFim): array
{
    $pdo = db();
    $setor = buscarSetorAdministracaoAtivo();
    if (!$setor) {
        return [];
    }

    $stmt = $pdo->prepare('SELECT
            m.*,
            s.nome AS setor_nome,
            cs.nome AS categoria_saida_nome,
            sf.nome AS subcategoria_financeira_nome
        FROM caixa_movimento m
        INNER JOIN setores s ON s.id = m.setor_id
        LEFT JOIN categorias_saida cs ON cs.id = m.categoria_saida_id
        LEFT JOIN subcategorias_financeiras sf ON sf.id = m.subcategoria_financeira_id
        WHERE m.natureza = :natureza
          AND m.setor_id = :setor_id
          AND m.data_movimento BETWEEN :data_inicio AND :data_fim
        ORDER BY m.data_movimento DESC, m.id DESC');
    $stmt->execute([
        ':natureza' => 'saida',
        ':setor_id' => (int)$setor['id'],
        ':data_inicio' => $dataInicio,
        ':data_fim' => $dataFim,
    ]);

    return $stmt->fetchAll();
}

function resumoMovimentosAdministrativos(string $dataInicio, string $dataFim): array
{
    $movimentos = listarMovimentosAdministrativos($dataInicio, $dataFim);
    $total = 0.0;
    $porCategoria = [];

    foreach ($movimentos as $movimento) {
        $valor = (float)($movimento['valor'] ?? 0);
        $total += $valor;
        $categoria = trim((string)($movimento['categoria_saida_nome'] ?? '')) ?: 'Sem categoria';

        if (!isset($porCategoria[$categoria])) {
            $porCategoria[$categoria] = 0.0;
        }
        $porCategoria[$categoria] += $valor;
    }

    arsort($porCategoria);
    $topCategorias = [];
    foreach ($porCategoria as $categoria => $valor) {
        $topCategorias[] = [
            'categoria' => $categoria,
            'valor' => round($valor, 2),
        ];
    }

    return [
        'quantidade' => count($movimentos),
        'total' => round($total, 2),
        'ticket_medio' => count($movimentos) > 0 ? round($total / count($movimentos), 2) : 0.0,
        'top_categorias' => array_slice($topCategorias, 0, 5),
    ];
}

function consultarMovimentosFinanceirosFiltrados(array $filtros): array
{
    $pdo = db();
        $sql = 'SELECT
            m.id,
            m.data_movimento,
            m.natureza,
            m.tipo_categoria,
            m.tipo_item,
            m.tipo_registro,
            m.descricao,
            m.observacao,
            m.valor,
            m.forma_pagamento,
            m.colaborador,
            m.setor_id,
            m.categoria_saida_id,
            m.subcategoria_financeira_id,
            s.nome AS setor_nome,
            cs.nome AS categoria_saida_nome,
            sf.nome AS subcategoria_financeira_nome
        FROM caixa_movimento m
        LEFT JOIN setores s ON s.id = m.setor_id
        LEFT JOIN categorias_saida cs ON cs.id = m.categoria_saida_id
        LEFT JOIN subcategorias_financeiras sf ON sf.id = m.subcategoria_financeira_id
        WHERE m.data_movimento BETWEEN :data_inicio AND :data_fim';

    $params = [
        ':data_inicio' => (string)$filtros['data_inicio'],
        ':data_fim' => (string)$filtros['data_fim'],
    ];

    $natureza = (string)($filtros['natureza'] ?? 'todos');
    if ($natureza === 'entrada' || $natureza === 'saida') {
        $sql .= ' AND m.natureza = :natureza';
        $params[':natureza'] = $natureza;
    }

    $setorId = isset($filtros['setor_id']) ? (int)$filtros['setor_id'] : 0;
    if ($setorId > 0) {
        $sql .= ' AND m.setor_id = :setor_id';
        $params[':setor_id'] = $setorId;
    }

    $categoriaSaidaId = isset($filtros['categoria_saida_id']) ? (int)$filtros['categoria_saida_id'] : 0;
    if ($categoriaSaidaId > 0) {
        $sql .= ' AND m.categoria_saida_id = :categoria_saida_id';
        $params[':categoria_saida_id'] = $categoriaSaidaId;
    }

    $subcategoriaId = isset($filtros['subcategoria_financeira_id']) ? (int)$filtros['subcategoria_financeira_id'] : 0;
    if ($subcategoriaId > 0) {
        $sql .= ' AND m.subcategoria_financeira_id = :subcategoria_financeira_id';
        $params[':subcategoria_financeira_id'] = $subcategoriaId;
    }

    $formaPagamento = trim((string)($filtros['forma_pagamento'] ?? 'todas'));
    if ($formaPagamento !== '' && $formaPagamento !== 'todas') {
        $sql .= ' AND m.forma_pagamento = :forma_pagamento';
        $params[':forma_pagamento'] = $formaPagamento;
    }

    $busca = trim((string)($filtros['busca'] ?? ''));
    if ($busca !== '') {
        $sql .= ' AND (m.descricao LIKE :busca OR m.observacao LIKE :busca OR m.colaborador LIKE :busca)';
        $params[':busca'] = '%' . $busca . '%';
    }

    $sql .= ' ORDER BY m.data_movimento DESC, m.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return array_map(static function (array $row): array {
        $natureza = (string)($row['natureza'] ?? '');
        $categoriaNome = $natureza === 'saida'
            ? ((string)($row['categoria_saida_nome'] ?? '') ?: '-')
            : ((string)($row['tipo_categoria'] ?? '') ?: '-');

        return [
            'id' => (int)$row['id'],
            'data_movimento' => (string)($row['data_movimento'] ?? ''),
            'natureza' => $natureza,
            'tipo_registro' => (string)($row['tipo_registro'] ?? ''),
            'setor_nome' => (string)($row['setor_nome'] ?? '') ?: '-',
            'categoria_nome' => $categoriaNome,
            'subcategoria_nome' => (string)($row['subcategoria_financeira_nome'] ?? '') ?: '-',
            'descricao' => (string)($row['descricao'] ?? ''),
            'observacao' => (string)($row['observacao'] ?? ''),
            'valor' => round((float)($row['valor'] ?? 0), 2),
            'forma_pagamento' => (string)($row['forma_pagamento'] ?? ''),
            'colaborador' => (string)($row['colaborador'] ?? '') ?: '-',
            'setor_id' => $row['setor_id'] !== null ? (int)$row['setor_id'] : null,
            'categoria_saida_id' => $row['categoria_saida_id'] !== null ? (int)$row['categoria_saida_id'] : null,
            'subcategoria_financeira_id' => $row['subcategoria_financeira_id'] !== null ? (int)$row['subcategoria_financeira_id'] : null,
        ];
    }, $stmt->fetchAll());
}

function resumirMovimentosFinanceiros(array $movimentos): array
{
    $entradas = 0.0;
    $saidas = 0.0;
    $formas = [
        'dinheiro' => ['label' => 'Dinheiro', 'entradas' => 0.0, 'saidas' => 0.0, 'total' => 0.0],
        'pix' => ['label' => 'Pix', 'entradas' => 0.0, 'saidas' => 0.0, 'total' => 0.0],
        'debito' => ['label' => 'Debito', 'entradas' => 0.0, 'saidas' => 0.0, 'total' => 0.0],
        'credito' => ['label' => 'Credito', 'entradas' => 0.0, 'saidas' => 0.0, 'total' => 0.0],
        'baixa_credito' => ['label' => 'Baixa Credito', 'entradas' => 0.0, 'saidas' => 0.0, 'total' => 0.0],
        'deposito' => ['label' => 'Deposito', 'entradas' => 0.0, 'saidas' => 0.0, 'total' => 0.0],
    ];

    foreach ($movimentos as $movimento) {
        $valor = (float)($movimento['valor'] ?? 0);
        $forma = normalizarFormaResumoFinanceiro($movimento);
        if (($movimento['natureza'] ?? '') === 'entrada') {
            $entradas += $valor;
            if (isset($formas[$forma])) {
                $formas[$forma]['entradas'] += $valor;
                $formas[$forma]['total'] += $valor;
            }
            continue;
        }

        if (($movimento['natureza'] ?? '') === 'saida') {
            $saidas += $valor;
            if (isset($formas[$forma])) {
                $formas[$forma]['saidas'] += $valor;
                $formas[$forma]['total'] -= $valor;
            }
        }
    }

    foreach ($formas as $chave => $item) {
        $formas[$chave]['entradas'] = round((float)$item['entradas'], 2);
        $formas[$chave]['saidas'] = round((float)$item['saidas'], 2);
        $formas[$chave]['total'] = round((float)$item['total'], 2);
    }

    return [
        'entradas' => round($entradas, 2),
        'saidas' => round($saidas, 2),
        'saldo' => round($entradas - $saidas, 2),
        'quantidade' => count($movimentos),
        'formas' => $formas,
    ];
}

function filtrarSaidasAdministrativas(array $movimentos): array
{
    return array_values(array_filter($movimentos, static function (array $movimento): bool {
        return ($movimento['natureza'] ?? '') === 'saida'
            && nomeEhAdministracao((string)($movimento['setor_nome'] ?? ''));
    }));
}

function normalizarFormaResumoFinanceiro(array $movimento): string
{
    $forma = normalizarTextoComparacao($movimento['forma_pagamento'] ?? '');
    $tipoRegistro = normalizarTextoComparacao($movimento['tipo_registro'] ?? '');

    if (in_array($tipoRegistro, ['recebimento_parcela', 'recebimento_credito_avista'], true)) {
        return 'baixa_credito';
    }

    return match ($forma) {
        'dinheiro' => 'dinheiro',
        'pix' => 'pix',
        'debito' => 'debito',
        'credito' => 'credito',
        'deposito' => 'deposito',
        default => 'pix',
    };
}

function versaoMovimentosDia(string $data, ?int $turnoCodigo = null, string $setor = 'geral'): string
{
    $pdo = db();

    $stmtMovimentos = $pdo->prepare('SELECT
            m.id,
            m.data_movimento,
            m.natureza,
            m.tipo_categoria,
            m.tipo_item,
            m.descricao,
            m.observacao,
            m.valor,
            m.forma_pagamento,
            m.parcelado,
            m.parcela_atual,
            m.total_parcelas,
            m.grupo_parcelado_id,
            m.tipo_registro,
            m.impacta_resumo,
            m.data_venda_origem,
            m.setor_id,
            m.categoria_saida_id,
            m.subcategoria_financeira_id,
            s.nome AS setor_nome,
            cs.nome AS categoria_saida_nome,
            sf.nome AS subcategoria_financeira_nome,
            m.colaborador,
            m.data_criacao
        FROM caixa_movimento m
        LEFT JOIN setores s ON s.id = m.setor_id
        LEFT JOIN categorias_saida cs ON cs.id = m.categoria_saida_id
        LEFT JOIN subcategorias_financeiras sf ON sf.id = m.subcategoria_financeira_id
        WHERE m.data_movimento = :data
        ORDER BY m.id DESC');
    $stmtMovimentos->execute([':data' => $data]);
    $movimentos = $stmtMovimentos->fetchAll();

    $sqlSessoes = 'SELECT
            id,
            data_caixa,
            turno_codigo,
            turno_nome,
            setor,
            status,
            saldo_anterior_fechamento,
            valor_abertura,
            abertura_divergente,
            observacao_abertura,
            aberto_em,
            aberto_por_usuario_id,
            fechado_em,
            fechado_por_usuario_id,
            valor_contado,
            saldo_esperado,
            diferenca,
            fechamento_divergente,
            observacao_fechamento,
            observacao,
            created_at,
            updated_at
        FROM caixa_sessoes
        WHERE data_caixa = :data
          AND setor = :setor';
    $paramsSessoes = [
        ':data' => $data,
        ':setor' => $setor,
    ];
    if ($turnoCodigo !== null && $turnoCodigo > 0) {
        $sqlSessoes .= ' AND turno_codigo = :turno_codigo';
        $paramsSessoes[':turno_codigo'] = $turnoCodigo;
    }
    $sqlSessoes .= ' ORDER BY id DESC';

    $stmtSessoes = $pdo->prepare($sqlSessoes);
    $stmtSessoes->execute($paramsSessoes);
    $sessoes = $stmtSessoes->fetchAll();

    $sqlDepositos = 'SELECT
            d.id,
            d.caixa_sessao_id,
            d.data_deposito,
            d.valor,
            d.descricao,
            d.usuario_id,
            d.responsavel_nome,
            d.created_at
        FROM caixa_depositos d
        INNER JOIN caixa_sessoes s ON s.id = d.caixa_sessao_id
        WHERE s.data_caixa = :data
          AND s.setor = :setor';
    $paramsDepositos = [
        ':data' => $data,
        ':setor' => $setor,
    ];
    if ($turnoCodigo !== null && $turnoCodigo > 0) {
        $sqlDepositos .= ' AND s.turno_codigo = :turno_codigo';
        $paramsDepositos[':turno_codigo'] = $turnoCodigo;
    }
    $sqlDepositos .= ' ORDER BY d.id DESC';

    $stmtDepositos = $pdo->prepare($sqlDepositos);
    $stmtDepositos->execute($paramsDepositos);
    $depositos = $stmtDepositos->fetchAll();

    return sha1(json_encode([
        'data' => $data,
        'turno_codigo' => $turnoCodigo,
        'movimentos' => $movimentos,
        'sessoes' => $sessoes,
        'depositos' => $depositos,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function resumoDia(string $data): array
{
    $pdo = db();
    $setorAdministracao = buscarSetorAdministracaoAtivo();
    $setorAdministracaoId = (int)($setorAdministracao['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT natureza, forma_pagamento, valor, impacta_resumo, tipo_registro
        FROM caixa_movimento
        WHERE data_movimento = :data
          AND (natureza <> :natureza_saida OR setor_id IS NULL OR setor_id <> :setor_administracao_id)');
    $stmt->execute([
        ':data' => $data,
        ':natureza_saida' => 'saida',
        ':setor_administracao_id' => $setorAdministracaoId,
    ]);
    $rows = $stmt->fetchAll();

    $entradas = 0.0;
    $entradasBase = 0.0;
    $saidas = 0.0;
    $detalhado = [
        'dinheiro' => 0.0,
        'pix' => 0.0,
        'debito' => 0.0,
        'credito' => 0.0,
        'baixa_credito' => 0.0,
        'deposito' => 0.0,
    ];

    foreach ($rows as $r) {
        $valor = (float)$r['valor'];
        if ($r['natureza'] === 'entrada') {
            $key = strtolower($r['forma_pagamento']);
            $tipoRegistro = (string)($r['tipo_registro'] ?? 'padrao');
            $impactaResumo = (int)($r['impacta_resumo'] ?? 1) === 1;

            if ($impactaResumo) {
                $entradas += $valor;
            }

            if ($key === 'dinheiro') {
                if ($impactaResumo) {
                    $entradasBase += $valor;
                    $detalhado['dinheiro'] += $valor;
                }
            } elseif ($key === 'pix') {
                if ($impactaResumo) {
                    $entradasBase += $valor;
                    $detalhado['pix'] += $valor;
                }
            } elseif ($key === 'debito') {
                if ($impactaResumo) {
                    $entradasBase += $valor;
                    $detalhado['debito'] += $valor;
                }
            } elseif ($key === 'deposito') {
                if ($impactaResumo) {
                    $entradasBase += $valor;
                    $detalhado['deposito'] += $valor;
                }
            } elseif ($key === 'credito') {
                if (in_array($tipoRegistro, ['venda_parcelada', 'venda_credito_avista'], true)) {
                    $detalhado['credito'] += $valor;
                } elseif (in_array($tipoRegistro, ['recebimento_parcela', 'recebimento_credito_avista'], true)) {
                    $detalhado['baixa_credito'] += $valor;
                } elseif ($impactaResumo) {
                    $detalhado['credito'] += $valor;
                }
            }
        } else {
            $saidas += $valor;
        }
    }

    return [
        'entradas' => round($entradas, 2),
        'entradas_base' => round($entradasBase, 2),
        'saidas' => round($saidas, 2),
        'saldo' => round($entradas - $saidas, 2),
        'saldo_base' => round($entradasBase - $saidas, 2),
        'detalhado' => array_map(static fn($v) => round((float)$v, 2), $detalhado),
    ];
}

function resumoCartoes(string $dataReferencia): array
{
    $pdo = db();

    $inicioMes = (new DateTimeImmutable($dataReferencia))->modify('first day of this month')->format('Y-m-d');
    $fimMes = (new DateTimeImmutable($dataReferencia))->modify('last day of this month')->format('Y-m-d');

    $stmtMes = $pdo->prepare("SELECT COALESCE(SUM(valor), 0) AS total FROM caixa_movimento
        WHERE natureza='entrada' AND forma_pagamento='Credito' AND impacta_resumo = 1 AND data_movimento BETWEEN :ini AND :fim");
    $stmtMes->execute([':ini' => $inicioMes, ':fim' => $fimMes]);
    $mes = (float)$stmtMes->fetchColumn();

    $stmtTotal = $pdo->prepare("SELECT COALESCE(SUM(valor), 0) AS total FROM caixa_movimento
        WHERE natureza='entrada' AND forma_pagamento='Credito' AND impacta_resumo = 1 AND data_movimento >= :hoje");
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
              AND (natureza = 'saida' OR impacta_resumo = 1)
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
          AND (natureza = 'saida' OR impacta_resumo = 1)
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

function numeroPtBr(float $valor): string
{
    return number_format($valor, 2, ',', '.');
}

function descricaoExibicaoMovimento(array $movimento): string
{
    $descricao = trim((string)($movimento['descricao'] ?? ''));
    $descricao = $descricao !== '' ? $descricao : 'Sem descricao';
    $valor = numeroPtBr((float)($movimento['valor'] ?? 0));
    $forma = Calculos::normalizarFormaPagamento((string)($movimento['forma_pagamento'] ?? 'Pix'));
    $tipoRegistro = (string)($movimento['tipo_registro'] ?? 'padrao');
    $parcelaAtual = max(1, (int)($movimento['parcela_atual'] ?? 1));
    $totalParcelas = max(1, (int)($movimento['total_parcelas'] ?? 1));
    $dataVendaOrigem = trim((string)($movimento['data_venda_origem'] ?? ''));
    $dataVendaFormatada = '';
    if ($dataVendaOrigem !== '') {
        $dtVenda = DateTimeImmutable::createFromFormat('Y-m-d', substr($dataVendaOrigem, 0, 10));
        $dataVendaFormatada = $dtVenda ? $dtVenda->format('d/m') : '';
    }

    if (($movimento['natureza'] ?? '') === 'saida') {
        return sprintf('Saida para %s %s (%s)', $descricao, $valor, $forma);
    }

    if ($forma === 'Credito' && $tipoRegistro === 'venda_parcelada') {
        return sprintf('%s - %s (Credito parcelado %dx)', $descricao, $valor, $totalParcelas);
    }

    if ($forma === 'Credito' && $tipoRegistro === 'recebimento_parcela') {
        return sprintf('%s %s (Parcela %d/%d - Credito)', $descricao, $valor, $parcelaAtual, $totalParcelas);
    }

    if ($forma === 'Credito' && $tipoRegistro === 'venda_credito_avista') {
        return sprintf('%s - %s (Credito a vista)', $descricao, $valor);
    }

    if ($forma === 'Credito' && $tipoRegistro === 'recebimento_credito_avista') {
        return sprintf(
            '%s - %s (Créd. à vista %s)',
            $descricao,
            $valor,
            $dataVendaFormatada !== '' ? $dataVendaFormatada : '--/--'
        );
    }

    if ($forma === 'Credito') {
        return sprintf('%s - %s (Credito)', $descricao, $valor);
    }

    return sprintf('%s %s (%s)', $descricao, $valor, $forma);
}

function movimentoEntraDescricaoExcel(array $movimento): bool
{
    if (($movimento['natureza'] ?? '') === 'saida') {
        return true;
    }

    if ((int)($movimento['impacta_resumo'] ?? 1) === 1) {
        return true;
    }

    $forma = Calculos::normalizarFormaPagamento((string)($movimento['forma_pagamento'] ?? ''));
    $tipoRegistro = (string)($movimento['tipo_registro'] ?? 'padrao');

    return $forma === 'Credito'
        && in_array($tipoRegistro, ['venda_parcelada', 'venda_credito_avista'], true);
}

function consolidadoDiaExcel(string $data): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT natureza, forma_pagamento, valor, descricao, impacta_resumo, tipo_registro, parcela_atual, total_parcelas, data_venda_origem FROM caixa_movimento WHERE data_movimento = :data ORDER BY id ASC');
    $stmt->execute([':data' => $data]);
    $rows = $stmt->fetchAll();

    $resumo = [
        'dinheiro' => 0.0,
        'deposito' => 0.0,
        'pix' => 0.0,
        'debito' => 0.0,
        'cartao_credito' => 0.0,
        'baixa_credito' => 0.0,
        'saida' => 0.0,
    ];

    $componentes = [
        'dinheiro' => [],
        'deposito' => [],
        'pix' => [],
        'debito' => [],
        'cartao_credito' => [],
        'baixa_credito' => [],
        'saida' => [],
    ];

    $descricaoPartes = [];
    $descricaoItens = [];

    foreach ($rows as $r) {
        $valor = (float)$r['valor'];

        if ($r['natureza'] === 'saida') {
            $resumo['saida'] += $valor;
            $componentes['saida'][] = $valor;
        } elseif ($r['natureza'] === 'entrada') {
            $forma = strtolower($r['forma_pagamento']);
            $tipoRegistro = (string)($r['tipo_registro'] ?? 'padrao');

            if ($forma === 'credito' && in_array($tipoRegistro, ['venda_parcelada', 'venda_credito_avista'], true)) {
                $resumo['cartao_credito'] += $valor;
                $componentes['cartao_credito'][] = $valor;
            } elseif ((int)($r['impacta_resumo'] ?? 1) === 1) {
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
                    $resumo['baixa_credito'] += $valor;
                    $componentes['baixa_credito'][] = $valor;
                }
            }
        }

        if (!movimentoEntraDescricaoExcel($r)) {
            continue;
        }

        $textoDescricao = descricaoExibicaoMovimento($r);

        $descricaoPartes[] = $textoDescricao;
        $descricaoItens[] = [
            'texto' => $textoDescricao,
            'cor' => $r['natureza'] === 'saida' ? 'FF0000' : '000000',
        ];
    }

    $totalEntradas = $resumo['dinheiro']
        + $resumo['deposito']
        + $resumo['pix']
        + $resumo['debito']
        + $resumo['cartao_credito']
        + $resumo['baixa_credito'];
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
        'cartao_credito' => round($resumo['cartao_credito'], 2),
        'baixa_credito' => round($resumo['baixa_credito'], 2),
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
            'cartao_credito' => formulaExpressao($componentes['cartao_credito']),
            'baixa_credito' => formulaExpressao($componentes['baixa_credito']),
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

function listarDatasSincronizacaoExcel(?string $dataInicio = null, ?string $dataFim = null): array
{
    $pdo = db();
    $sql = 'SELECT DISTINCT data_movimento
        FROM caixa_movimento
        WHERE 1=1';
    $params = [];

    if ($dataInicio) {
        $sql .= ' AND data_movimento >= :data_inicio';
        $params[':data_inicio'] = $dataInicio;
    }

    if ($dataFim) {
        $sql .= ' AND data_movimento <= :data_fim';
        $params[':data_fim'] = $dataFim;
    }

    $sql .= ' ORDER BY data_movimento ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return array_values(array_map(
        static fn(array $row): string => (string)$row['data_movimento'],
        $stmt->fetchAll()
    ));
}

function historicoVendasCartao(string $dataReferencia): array
{
    $pdo = db();

    $sql = "SELECT
            MIN(COALESCE(data_venda_origem, data_movimento)) AS data_venda,
            MAX(CASE WHEN impacta_resumo = 1 THEN data_movimento ELSE NULL END) AS data_termino,
            MAX(total_parcelas) AS total_parcelas,
            ROUND(SUM(CASE WHEN impacta_resumo = 1 THEN valor ELSE 0 END), 2) AS valor_total,
            ROUND(SUM(CASE WHEN impacta_resumo = 1 THEN valor ELSE 0 END) / NULLIF(MAX(total_parcelas), 0), 2) AS valor_parcela,
            ROUND(SUM(CASE WHEN impacta_resumo = 1 AND data_movimento > :data_ref_falta THEN valor ELSE 0 END), 2) AS valor_falta,
            ROUND(SUM(CASE WHEN impacta_resumo = 1 AND data_movimento <= :data_ref_recebido THEN valor ELSE 0 END), 2) AS valor_recebido,
            MAX(descricao) AS descricao,
            MAX(colaborador) AS colaborador,
            MAX(tipo_item) AS tipo_item,
            MAX(parcelado) AS parcelado
        FROM caixa_movimento
        WHERE natureza = 'entrada'
          AND forma_pagamento = 'Credito'
        GROUP BY
            CASE
                WHEN grupo_parcelado_id IS NOT NULL AND grupo_parcelado_id <> '' THEN grupo_parcelado_id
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
            'data_termino' => (string)($r['data_termino'] ?: $r['data_venda']),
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
