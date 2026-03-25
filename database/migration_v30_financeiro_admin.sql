CREATE TABLE IF NOT EXISTS subcategorias_financeiras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_saida_id INT NOT NULL,
    nome VARCHAR(100) NOT NULL,
    INDEX idx_subcategorias_financeiras_categoria_nome (categoria_saida_id, nome),
    CONSTRAINT fk_subcategorias_financeiras_categoria FOREIGN KEY (categoria_saida_id) REFERENCES categorias_saida(id)
);

ALTER TABLE caixa_movimento
    ADD COLUMN IF NOT EXISTS subcategoria_financeira_id INT NULL AFTER categoria_saida_id,
    ADD COLUMN IF NOT EXISTS observacao VARCHAR(255) NULL AFTER descricao,
    ADD INDEX IF NOT EXISTS idx_caixa_movimento_subcategoria_financeira_id (subcategoria_financeira_id);

SET @fk_subcategoria_financeira_exists := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'caixa_movimento'
      AND CONSTRAINT_NAME = 'fk_caixa_movimento_subcategoria_financeira'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql_fk_subcategoria_financeira := IF(
    @fk_subcategoria_financeira_exists = 0,
    'ALTER TABLE caixa_movimento ADD CONSTRAINT fk_caixa_movimento_subcategoria_financeira FOREIGN KEY (subcategoria_financeira_id) REFERENCES subcategorias_financeiras(id)',
    'SELECT 1'
);
PREPARE stmt_fk_subcategoria_financeira FROM @sql_fk_subcategoria_financeira;
EXECUTE stmt_fk_subcategoria_financeira;
DEALLOCATE PREPARE stmt_fk_subcategoria_financeira;
