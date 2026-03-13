<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

currentUserOrFail();

try {
    $data = $_GET['data'] ?? '';
    if ($data === '') {
        jsonResponse(['ok' => false, 'erro' => 'Parametro data obrigatorio (YYYY-MM-DD).'], 422);
    }

    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $data);
    if (!$dt || $dt->format('Y-m-d') !== $data) {
        jsonResponse(['ok' => false, 'erro' => 'Data invalida.'], 422);
    }

    jsonResponse([
        'ok' => true,
        'consolidado' => consolidadoDiaExcel($data),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
