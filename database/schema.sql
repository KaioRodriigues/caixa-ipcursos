CREATE DATABASE IF NOT EXISTS ip_cursos_financeiro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ip_cursos_financeiro;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    perfil ENUM('admin','colaborador') NOT NULL DEFAULT 'colaborador',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    forcar_troca_senha TINYINT(1) NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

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

CREATE TABLE IF NOT EXISTS subcategorias_financeiras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_saida_id INT NOT NULL,
    nome VARCHAR(100) NOT NULL,
    INDEX idx_subcategorias_financeiras_categoria_nome (categoria_saida_id, nome),
    CONSTRAINT fk_subcategorias_financeiras_categoria FOREIGN KEY (categoria_saida_id) REFERENCES categorias_saida(id)
);

CREATE TABLE IF NOT EXISTS tipos_entrada (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uniq_tipos_entrada_nome (nome),
    INDEX idx_tipos_entrada_ativo_nome (ativo, nome)
);

CREATE TABLE IF NOT EXISTS caixa_movimento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_movimento DATE NOT NULL,
    natureza ENUM('entrada', 'saida') NOT NULL,
    tipo_categoria VARCHAR(50) NOT NULL DEFAULT 'Outros',
    tipo_item VARCHAR(80) NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    observacao VARCHAR(255) NULL,
    valor DECIMAL(10,2) NOT NULL,
    forma_pagamento ENUM('Pix', 'Dinheiro', 'Deposito', 'Debito', 'Credito') NOT NULL,
    parcelado TINYINT(1) NOT NULL DEFAULT 0,
    parcela_atual INT NOT NULL DEFAULT 1,
    total_parcelas INT NOT NULL DEFAULT 1,
    grupo_parcelado_id VARCHAR(40) NULL,
    tipo_registro ENUM('padrao', 'venda_parcelada', 'recebimento_parcela', 'venda_credito_avista', 'recebimento_credito_avista') NOT NULL DEFAULT 'padrao',
    impacta_resumo TINYINT(1) NOT NULL DEFAULT 1,
    data_venda_origem DATE NULL,
    setor_id INT NULL,
    categoria_saida_id INT NULL,
    subcategoria_financeira_id INT NULL,
    colaborador VARCHAR(100) NOT NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_data_movimento (data_movimento),
    INDEX idx_forma_pagamento (forma_pagamento),
    INDEX idx_grupo_parcelado_id (grupo_parcelado_id),
    INDEX idx_tipo_registro_data (tipo_registro, data_movimento),
    INDEX idx_caixa_movimento_setor_id (setor_id),
    INDEX idx_caixa_movimento_categoria_saida_id (categoria_saida_id),
    INDEX idx_caixa_movimento_subcategoria_financeira_id (subcategoria_financeira_id),
    CONSTRAINT fk_caixa_movimento_setor FOREIGN KEY (setor_id) REFERENCES setores(id),
    CONSTRAINT fk_caixa_movimento_categoria_saida FOREIGN KEY (categoria_saida_id) REFERENCES categorias_saida(id),
    CONSTRAINT fk_caixa_movimento_subcategoria_financeira FOREIGN KEY (subcategoria_financeira_id) REFERENCES subcategorias_financeiras(id)
);

CREATE TABLE IF NOT EXISTS caixa_sessoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_caixa DATE NOT NULL,
    turno_codigo TINYINT NOT NULL,
    turno_nome VARCHAR(20) NOT NULL,
    setor VARCHAR(80) NOT NULL DEFAULT 'geral',
    status ENUM('aberto', 'fechado') NOT NULL DEFAULT 'aberto',
    saldo_anterior_fechamento DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    valor_abertura DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    abertura_divergente TINYINT(1) NOT NULL DEFAULT 0,
    observacao_abertura VARCHAR(255) NULL,
    aberto_em DATETIME NOT NULL,
    aberto_por_usuario_id INT NOT NULL,
    fechado_em DATETIME NULL,
    fechado_por_usuario_id INT NULL,
    valor_contado DECIMAL(10,2) NULL,
    saldo_esperado DECIMAL(10,2) NULL,
    diferenca DECIMAL(10,2) NULL,
    fechamento_divergente TINYINT(1) NOT NULL DEFAULT 0,
    observacao_fechamento VARCHAR(255) NULL,
    observacao VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_caixa_turno_setor_data (data_caixa, turno_codigo, setor),
    INDEX idx_caixa_status (status),
    INDEX idx_caixa_aberto_em (aberto_em),
    CONSTRAINT fk_caixa_sessoes_aberto_por FOREIGN KEY (aberto_por_usuario_id) REFERENCES usuarios(id),
    CONSTRAINT fk_caixa_sessoes_fechado_por FOREIGN KEY (fechado_por_usuario_id) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS caixa_depositos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caixa_sessao_id INT NOT NULL,
    data_deposito DATETIME NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    descricao VARCHAR(255) NOT NULL DEFAULT 'Transferencia de numerario',
    usuario_id INT NOT NULL,
    responsavel_nome VARCHAR(100) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_caixa_depositos_sessao_data (caixa_sessao_id, data_deposito),
    INDEX idx_caixa_depositos_usuario (usuario_id),
    INDEX idx_caixa_depositos_responsavel (responsavel_nome),
    CONSTRAINT fk_caixa_depositos_sessao FOREIGN KEY (caixa_sessao_id) REFERENCES caixa_sessoes(id),
    CONSTRAINT fk_caixa_depositos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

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

INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo, forcar_troca_senha)
SELECT 'Administrador', 'admin@ipcursos.local', '$2y$10$VpdtwuJh.j.8HLW.PjPSwOkFp055ykNIvTNF/FoWxtN8v9yaSugoG', 'admin', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM usuarios WHERE email = 'admin@ipcursos.local'
);

