<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

$user = currentUserOrFail();

try {
    $input = getJsonInput();
    if (!$input) {
        $input = $_POST;
    }

    $valorAbertura = isset($input['valor_abertura']) && $input['valor_abertura'] !== '' ? (float)$input['valor_abertura'] : null;
    $aberturaDivergente = !empty($input['abertura_divergente']);
    $observacao = isset($input['observacao']) ? (string)$input['observacao'] : null;
    $dataCaixa = isset($input['data_caixa']) ? (string)$input['data_caixa'] : null;
    $turnoCodigo = isset($input['turno_codigo']) ? (int)$input['turno_codigo'] : null;

    $sessao = Caixa::abrirCaixa($user, $valorAbertura, $aberturaDivergente, 'geral', $observacao, $dataCaixa, $turnoCodigo);

    jsonResponse([
        'ok' => true,
        'mensagem' => 'Caixa aberto com sucesso.',
        'sessao' => $sessao,
        'caixa_status' => Caixa::obterStatus($user, (string)$sessao['data_caixa'], (int)$sessao['turno_codigo']),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 422);
}
