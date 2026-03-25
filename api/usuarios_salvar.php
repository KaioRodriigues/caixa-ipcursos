<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

adminUserOrFail();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

$input = getJsonInput();
$pdo = db();

$id = (int)($input['id'] ?? 0);
$nome = trim((string)($input['nome'] ?? ''));
$usuario = mb_strtolower(trim((string)($input['usuario'] ?? $input['email'] ?? '')));
$perfil = (string)($input['perfil'] ?? 'colaborador');
$ativo = !empty($input['ativo']) ? 1 : 0;
$senha = (string)($input['senha'] ?? '');
$forcarTroca = !empty($input['forcar_troca_senha']) ? 1 : 0;

if ($nome === '' || $usuario === '') {
    jsonResponse(['ok' => false, 'erro' => 'Nome e usuario sao obrigatorios.'], 422);
}
if (!in_array($perfil, ['admin', 'colaborador'], true)) {
    jsonResponse(['ok' => false, 'erro' => 'Perfil invalido.'], 422);
}

try {
    if ($id > 0) {
        $params = [
            ':id' => $id,
            ':nome' => $nome,
            ':email' => $usuario,
            ':perfil' => $perfil,
            ':ativo' => $ativo,
            ':forcar' => $forcarTroca,
        ];

        $sql = 'UPDATE usuarios SET nome=:nome, email=:email, perfil=:perfil, ativo=:ativo, forcar_troca_senha=:forcar';
        if ($senha !== '') {
            if (mb_strlen($senha) < 6) {
                jsonResponse(['ok' => false, 'erro' => 'Senha deve ter minimo 6 caracteres.'], 422);
            }
            $sql .= ', senha_hash=:senha_hash';
            $params[':senha_hash'] = password_hash($senha, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id=:id';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } else {
        if ($senha === '' || mb_strlen($senha) < 6) {
            jsonResponse(['ok' => false, 'erro' => 'Senha inicial obrigatoria com minimo 6 caracteres.'], 422);
        }

        $stmt = $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo, forcar_troca_senha)
            VALUES (:nome, :email, :senha_hash, :perfil, :ativo, :forcar)');
        $stmt->execute([
            ':nome' => $nome,
            ':email' => $usuario,
            ':senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
            ':perfil' => $perfil,
            ':ativo' => $ativo,
            ':forcar' => $forcarTroca,
        ]);
    }

    jsonResponse(['ok' => true]);
} catch (Throwable $e) {
    $msg = str_contains(mb_strtolower($e->getMessage()), 'duplicate') ? 'Usuario ja cadastrado.' : $e->getMessage();
    jsonResponse(['ok' => false, 'erro' => $msg], 500);
}
