CREATE TABLE IF NOT EXISTS caixa_movimento_auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    movimento_id INT NULL,
    grupo_parcelado_id VARCHAR(40) NULL,
    data_movimento DATE NULL,
    acao ENUM('edicao','exclusao') NOT NULL,
    antes_json LONGTEXT NULL,
    depois_json LONGTEXT NULL,
    motivo VARCHAR(255) NULL,
    usuario_id INT NOT NULL,
    usuario_nome VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_auditoria_movimento (movimento_id),
    INDEX idx_auditoria_data (data_movimento, created_at),
    INDEX idx_auditoria_usuario (usuario_id)
);
