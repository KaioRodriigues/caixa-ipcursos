<?php
declare(strict_types=1);

/**
 * Configuracoes centrais do sistema.
 */
date_default_timezone_set('America/Sao_Paulo');

$localConfig = [];
$localPath = __DIR__ . '/local.php';
if (is_file($localPath)) {
    $loaded = require $localPath;
    if (is_array($loaded)) {
        $localConfig = $loaded;
    }
}

function cfg(string $key, string $default, array $localConfig): string
{
    $env = getenv($key);
    if ($env !== false && $env !== '') {
        return (string)$env;
    }

    if (array_key_exists($key, $localConfig) && $localConfig[$key] !== '') {
        return (string)$localConfig[$key];
    }

    return $default;
}

define('APP_NAME', 'Sistema de Gestao Financeira - IP Cursos');

// Banco de dados
define('DB_HOST', cfg('DB_HOST', 'localhost', $localConfig));
define('DB_NAME', cfg('DB_NAME', 'ip_cursos_financeiro', $localConfig));
define('DB_USER', cfg('DB_USER', 'root', $localConfig));
define('DB_PASS', cfg('DB_PASS', '', $localConfig));
define('DB_CHARSET', 'utf8mb4');

// Integracao Microsoft Graph / OneDrive (legado/desativado nesta arquitetura)
define('GRAPH_ENABLED', cfg('GRAPH_ENABLED', '0', $localConfig) === '1');
define('GRAPH_TENANT_ID', cfg('GRAPH_TENANT_ID', '', $localConfig));
define('GRAPH_CLIENT_ID', cfg('GRAPH_CLIENT_ID', '', $localConfig));
define('GRAPH_CLIENT_SECRET', cfg('GRAPH_CLIENT_SECRET', '', $localConfig));
define('GRAPH_SHARE_LINK', cfg('GRAPH_SHARE_LINK', '', $localConfig));
define('GRAPH_FILE_PREFIX', cfg('GRAPH_FILE_PREFIX', 'Caixa_', $localConfig));
define('GRAPH_FILE_EXTENSION', cfg('GRAPH_FILE_EXTENSION', '.xlsx', $localConfig));
define('GRAPH_DRIVE_ID', cfg('GRAPH_DRIVE_ID', '', $localConfig));
define('GRAPH_FILE_ITEM_ID', cfg('GRAPH_FILE_ITEM_ID', '', $localConfig));

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '-03:00'");

    return $pdo;
}

