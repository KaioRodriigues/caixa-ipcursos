ALTER TABLE caixa_sessoes
    ADD COLUMN saldo_anterior_fechamento DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER status,
    ADD COLUMN abertura_divergente TINYINT(1) NOT NULL DEFAULT 0 AFTER valor_abertura,
    ADD COLUMN observacao_abertura VARCHAR(255) NULL AFTER abertura_divergente,
    ADD COLUMN fechamento_divergente TINYINT(1) NOT NULL DEFAULT 0 AFTER diferenca,
    ADD COLUMN observacao_fechamento VARCHAR(255) NULL AFTER fechamento_divergente;

UPDATE caixa_sessoes
SET saldo_anterior_fechamento = valor_abertura
WHERE saldo_anterior_fechamento IS NULL OR saldo_anterior_fechamento = 0;
