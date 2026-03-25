<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

adminUserOrFail();

$pdo = db();
$stmt = $pdo->query("SELECT id, nome, email, perfil, ativo, forcar_troca_senha, criado_em FROM usuarios ORDER BY nome");
$usuarios = array_map(static function (array $item): array {
    $item['usuario'] = (string)($item['email'] ?? '');
    return $item;
}, $stmt->fetchAll());

jsonResponse(['ok' => true, 'usuarios' => $usuarios]);
