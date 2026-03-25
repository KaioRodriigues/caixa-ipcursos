ALTER TABLE caixa_movimento
    MODIFY tipo_registro ENUM(
        'padrao',
        'venda_parcelada',
        'recebimento_parcela',
        'venda_credito_avista',
        'recebimento_credito_avista'
    ) NOT NULL DEFAULT 'padrao';
