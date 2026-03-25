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

    $valorContado = isset($input['valor_contado']) && $input['valor_contado'] !== '' ? (float)$input['valor_contado'] : null;
    $fechamentoDivergente = !empty($input['fechamento_divergente']);
    $observacao = isset($input['observacao']) ? (string)$input['observacao'] : null;
    $dataCaixa = isset($input['data_caixa']) ? (string)$input['data_caixa'] : null;
    $turnoCodigo = isset($input['turno_codigo']) ? (int)$input['turno_codigo'] : null;

    jsonResponse([
        'ok' => true,
        'mensagem' => 'Caixa fechado com sucesso.',
        'sessao' => Caixa::fecharCaixa($user, $valorContado, $fechamentoDivergente, $observacao, 'geral', $dataCaixa, $turnoCodigo),
        'caixa_status' => Caixa::obterStatus($user, $dataCaixa, $turnoCodigo),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 422);
}
