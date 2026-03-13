<?php
declare(strict_types=1);

require_once __DIR__ . '/../libs/Funcoes.php';
require_once __DIR__ . '/../libs/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

Auth::logout();
jsonResponse(['ok' => true]);
