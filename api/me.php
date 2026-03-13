<?php
declare(strict_types=1);

require_once __DIR__ . '/../libs/Funcoes.php';
require_once __DIR__ . '/../libs/Auth.php';

$user = Auth::user();
if (!$user) {
    jsonResponse(['ok' => false, 'erro' => 'Nao autenticado.'], 401);
}

jsonResponse(['ok' => true, 'usuario' => $user]);
