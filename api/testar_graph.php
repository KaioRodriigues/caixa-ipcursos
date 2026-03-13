<?php
declare(strict_types=1);

require_once __DIR__ . '/../libs/Funcoes.php';

try {
    $data = $_GET['data'] ?? date('Y-m-d');
    $excel = new ExcelIntegration();
    $diag = $excel->diagnostico($data);

    $diag['debug'] = [
        'api_file' => __FILE__,
        'config_file' => realpath(__DIR__ . '/../config/config.php'),
        'local_file_exists' => is_file(__DIR__ . '/../config/local.php'),
        'graph_enabled' => GRAPH_ENABLED,
        'tenant_set' => GRAPH_TENANT_ID !== '',
        'client_set' => GRAPH_CLIENT_ID !== '',
        'secret_set' => GRAPH_CLIENT_SECRET !== '',
        'share_link_set' => GRAPH_SHARE_LINK !== '',
        'tenant_preview' => GRAPH_TENANT_ID !== '' ? substr(GRAPH_TENANT_ID, 0, 8) . '...' : '',
        'client_preview' => GRAPH_CLIENT_ID !== '' ? substr(GRAPH_CLIENT_ID, 0, 8) . '...' : '',
    ];

    jsonResponse($diag, $diag['ok'] ? 200 : 500);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'message' => $e->getMessage(), 'api_file' => __FILE__], 500);
}
