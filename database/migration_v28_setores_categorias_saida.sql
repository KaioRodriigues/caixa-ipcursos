CREATE TABLE IF NOT EXISTS setores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uniq_setores_nome (nome),
    INDEX idx_setores_ativo_nome (ativo, nome)
);

CREATE TABLE IF NOT EXISTS categorias_saida (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    setor_id INT NOT NULL,
    INDEX idx_categorias_saida_setor_nome (setor_id, nome),
    CONSTRAINT fk_categorias_saida_setor FOREIGN KEY (setor_id) REFERENCES setores(id)
);

ALTER TABLE caixa_movimento
    ADD COLUMN IF NOT EXISTS setor_id INT NULL AFTER data_venda_origem,
    ADD COLUMN IF NOT EXISTS categoria_saida_id INT NULL AFTER setor_id,
    ADD INDEX IF NOT EXISTS idx_caixa_movimento_setor_id (setor_id),
    ADD INDEX IF NOT EXISTS idx_caixa_movimento_categoria_saida_id (categoria_saida_id);

SET @fk_setor_exists := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'caixa_movimento'
      AND CONSTRAINT_NAME = 'fk_caixa_movimento_setor'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql_fk_setor := IF(
    @fk_setor_exists = 0,
    'ALTER TABLE caixa_movimento ADD CONSTRAINT fk_caixa_movimento_setor FOREIGN KEY (setor_id) REFERENCES setores(id)',
    'SELECT 1'
);
PREPARE stmt_fk_setor FROM @sql_fk_setor;
EXECUTE stmt_fk_setor;
DEALLOCATE PREPARE stmt_fk_setor;

SET @fk_categoria_exists := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'caixa_movimento'
      AND CONSTRAINT_NAME = 'fk_caixa_movimento_categoria_saida'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql_fk_categoria := IF(
    @fk_categoria_exists = 0,
    'ALTER TABLE caixa_movimento ADD CONSTRAINT fk_caixa_movimento_categoria_saida FOREIGN KEY (categoria_saida_id) REFERENCES categorias_saida(id)',
    'SELECT 1'
);
PREPARE stmt_fk_categoria FROM @sql_fk_categoria;
EXECUTE stmt_fk_categoria;
DEALLOCATE PREPARE stmt_fk_categoria;
