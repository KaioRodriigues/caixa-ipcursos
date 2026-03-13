<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

currentUserOrFail();

try {
    $data = $_GET['data'] ?? date('Y-m-d');
    $visao = $_GET['visao'] ?? 'mes';
    $visao = in_array($visao, ['mes', 'ano'], true) ? $visao : 'mes';

    $resumoMes = [
        'entradas' => 0.0,
        'saidas' => 0.0,
    ];

    $pdo = db();
    $ref = new DateTimeImmutable($data);
    $stmt = $pdo->prepare("SELECT natureza, COALESCE(SUM(valor),0) AS total
        FROM caixa_movimento
        WHERE YEAR(data_movimento)=:ano AND MONTH(data_movimento)=:mes
        GROUP BY natureza");
    $stmt->execute([
        ':ano' => (int)$ref->format('Y'),
        ':mes' => (int)$ref->format('m'),
    ]);

    foreach ($stmt->fetchAll() as $row) {
        if ($row['natureza'] === 'entrada') {
            $resumoMes['entradas'] = round((float)$row['total'], 2);
        }
        if ($row['natureza'] === 'saida') {
            $resumoMes['saidas'] = round((float)$row['total'], 2);
        }
    }

    jsonResponse([
        'ok' => true,
        'visao' => $visao,
        'resumo_mes' => $resumoMes,
        'grafico' => dadosGrafico($data, $visao),
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'erro' => $e->getMessage()], 500);
}
