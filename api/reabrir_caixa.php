<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

$user = adminUserOrFail();

try {
    $input = getJsonInput();
    if (!$input) {
        $input = $_POST;
    }

    $dataCaixa = isset($input['data_caixa']) ? (string)$input['data_caixa'] : null;
    $turnoCodigo = isset($input['turno_codigo']) ? (int)$input['turno_codigo'] : null;

    jsonResponse([
        'ok' => true,
        'mensagem' => 'Caixa reaberto com sucesso. Agora voce pode corrigir e fechar novamente.',
        'sessao' => Caixa::reabrirCaixa($user, 'geral', $dataCaixa, $turnoCodigo),
        'caixa_status' => Caixa::obterStatus($user, $dataCaixa, $turnoCodigo),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 422);
}
