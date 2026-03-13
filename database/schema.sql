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

CREATE TABLE IF NOT EXISTS caixa_movimento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_movimento DATE NOT NULL,
    natureza ENUM('entrada', 'saida') NOT NULL,
    tipo_categoria VARCHAR(50) NOT NULL DEFAULT 'Outros',
    tipo_item VARCHAR(80) NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    forma_pagamento ENUM('Pix', 'Dinheiro', 'Deposito', 'Debito', 'Credito') NOT NULL,
    parcelado TINYINT(1) NOT NULL DEFAULT 0,
    parcela_atual INT NOT NULL DEFAULT 1,
    total_parcelas INT NOT NULL DEFAULT 1,
    colaborador VARCHAR(100) NOT NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_data_movimento (data_movimento),
    INDEX idx_forma_pagamento (forma_pagamento)
);

INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo, forcar_troca_senha)
SELECT 'Administrador', 'admin@ipcursos.local', '$2y$10$VpdtwuJh.j.8HLW.PjPSwOkFp055ykNIvTNF/FoWxtN8v9yaSugoG', 'admin', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM usuarios WHERE email = 'admin@ipcursos.local'
);

