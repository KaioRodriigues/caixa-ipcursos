<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$admin = adminUserOrFail();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

$input = getJsonInput();
$id = (int)($input['id'] ?? 0);
$ativo = !empty($input['ativo']) ? 1 : 0;

if ($id <= 0) {
    jsonResponse(['ok' => false, 'erro' => 'ID invalido.'], 422);
}

$pdo = db();

$stmt = $pdo->prepare('SELECT id, perfil FROM usuarios WHERE id=:id');
$stmt->execute([':id' => $id]);
$target = $stmt->fetch();
if (!$target) {
    jsonResponse(['ok' => false, 'erro' => 'Usuario nao encontrado.'], 404);
}

if ((int)$admin['id'] === $id && $ativo === 0) {
    jsonResponse(['ok' => false, 'erro' => 'Voce nao pode desativar seu proprio usuario.'], 422);
}

if ($target['perfil'] === 'admin' && $ativo === 0) {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE perfil='admin' AND ativo=1")->fetchColumn();
    if ($count <= 1) {
        jsonResponse(['ok' => false, 'erro' => 'Nao e permitido desativar o unico admin ativo.'], 422);
    }
}

$stmt = $pdo->prepare('UPDATE usuarios SET ativo=:ativo WHERE id=:id');
$stmt->execute([':ativo' => $ativo, ':id' => $id]);

jsonResponse(['ok' => true]);
