<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

adminUserOrFail();

try {
    $dataInicio = trim((string)($_GET['data_inicio'] ?? ''));
    $dataFim = trim((string)($_GET['data_fim'] ?? ''));

    if ($dataInicio !== '') {
        $dtInicio = DateTimeImmutable::createFromFormat('Y-m-d', $dataInicio);
        if (!$dtInicio || $dtInicio->format('Y-m-d') !== $dataInicio) {
            jsonResponse(['ok' => false, 'erro' => 'Data inicial invalida.'], 422);
        }
    } else {
        $dataInicio = null;
    }

    if ($dataFim !== '') {
        $dtFim = DateTimeImmutable::createFromFormat('Y-m-d', $dataFim);
        if (!$dtFim || $dtFim->format('Y-m-d') !== $dataFim) {
            jsonResponse(['ok' => false, 'erro' => 'Data final invalida.'], 422);
        }
    } else {
        $dataFim = null;
    }

    if ($dataInicio && $dataFim && $dataInicio > $dataFim) {
        jsonResponse(['ok' => false, 'erro' => 'A data inicial nao pode ser maior que a data final.'], 422);
    }

    $datas = listarDatasSincronizacaoExcel($dataInicio, $dataFim);

    jsonResponse([
        'ok' => true,
        'datas' => $datas,
        'total' => count($datas),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
