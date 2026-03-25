ALTER TABLE caixa_depositos
    ADD COLUMN responsavel_nome VARCHAR(100) NOT NULL DEFAULT '' AFTER usuario_id,
    ADD INDEX idx_caixa_depositos_responsavel (responsavel_nome);
