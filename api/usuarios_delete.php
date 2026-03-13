<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$admin = adminUserOrFail();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

$input = getJsonInput();
$id = (int)($input['id'] ?? 0);
if ($id <= 0) {
    jsonResponse(['ok' => false, 'erro' => 'ID invalido.'], 422);
}

if ($id === (int)$admin['id']) {
    jsonResponse(['ok' => false, 'erro' => 'Voce nao pode excluir seu proprio usuario.'], 422);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT perfil FROM usuarios WHERE id=:id');
$stmt->execute([':id' => $id]);
$target = $stmt->fetch();
if (!$target) {
    jsonResponse(['ok' => false, 'erro' => 'Usuario nao encontrado.'], 404);
}

if ($target['perfil'] === 'admin') {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE perfil='admin'")->fetchColumn();
    if ($count <= 1) {
        jsonResponse(['ok' => false, 'erro' => 'Nao e permitido excluir o unico admin.'], 422);
    }
}

$stmt = $pdo->prepare('DELETE FROM usuarios WHERE id=:id');
$stmt->execute([':id' => $id]);

jsonResponse(['ok' => true]);
