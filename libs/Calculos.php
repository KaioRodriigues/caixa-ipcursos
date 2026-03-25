<?php
declare(strict_types=1);

/**
 * Classe com regras de calculo financeiro.
 */
class Calculos
{
    /**
     * Divide o valor total em parcelas mensais,
     * mantendo ajuste de centavos na ultima parcela.
     */
    public static function gerarParcelas(
        string $dataBase,
        float $valorTotal,
        int $totalParcelas,
        int $mesesCarencia = 0
    ): array {
        $parcelas = [];
        $valorBase = round($valorTotal / $totalParcelas, 2);
        $acumulado = 0.0;

        for ($i = 1; $i <= $totalParcelas; $i++) {
            $data = (new DateTimeImmutable($dataBase))
                ->modify('+' . ($mesesCarencia + $i - 1) . ' month')
                ->format('Y-m-d');

            $valorParcela = ($i === $totalParcelas)
                ? round($valorTotal - $acumulado, 2)
                : $valorBase;

            $acumulado += $valorParcela;

            $parcelas[] = [
                'parcela_atual' => $i,
                'total_parcelas' => $totalParcelas,
                'data_movimento' => $data,
                'valor' => $valorParcela,
            ];
        }

        return $parcelas;
    }

    /**
     * Calcula a data de recebimento do credito a vista no mesmo dia do mes seguinte.
     */
    public static function dataRecebimentoCreditoAvista(string $dataBase): string
    {
        return (new DateTimeImmutable($dataBase))
            ->modify('+1 month')
            ->format('Y-m-d');
    }

    /**
     * Normaliza forma de pagamento para o ENUM do banco.
     */
    public static function normalizarFormaPagamento(string $forma): string
    {
        $forma = strtolower(trim($forma));

        return match ($forma) {
            'pix' => 'Pix',
            'dinheiro' => 'Dinheiro',
            'deposito', 'depósito' => 'Deposito',
            'debito', 'débito', 'cartao debito', 'cartao débito' => 'Debito',
            'credito', 'crédito', 'cartao credito', 'cartao crédito' => 'Credito',
            default => 'Pix',
        };
    }

    /**
     * Formata valor em moeda para texto de descricao consolidada.
     */
    public static function moeda(float $valor): string
    {
        return ' ' . number_format($valor, 2, ',', '.');
    }
}
