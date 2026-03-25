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

    $valor = isset($input['valor']) ? (float)$input['valor'] : 0.0;
    $descricao = isset($input['descricao']) ? (string)$input['descricao'] : null;
    $responsavelNome = isset($input['responsavel_nome']) ? (string)$input['responsavel_nome'] : null;
    $dataCaixa = isset($input['data_caixa']) ? (string)$input['data_caixa'] : null;
    $turnoCodigo = isset($input['turno_codigo']) ? (int)$input['turno_codigo'] : null;

    $deposito = Caixa::registrarDeposito($user, $valor, $descricao, $responsavelNome, 'geral', $dataCaixa, $turnoCodigo);
    $excel = new ExcelIntegration();
    $syncExcel = $excel->marcarDiaComDeposito((string)($deposito['deposito']['data_caixa'] ?? ($dataCaixa ?: (string)date('Y-m-d'))));

    jsonResponse([
        'ok' => true,
        'mensagem' => 'Deposito registrado com sucesso.',
        'deposito' => $deposito,
        'excel' => $syncExcel,
        'caixa_status' => Caixa::obterStatus($user, $dataCaixa, $turnoCodigo),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 422);
}
