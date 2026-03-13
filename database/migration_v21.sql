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

ALTER TABLE caixa_movimento
    ADD COLUMN IF NOT EXISTS tipo_categoria VARCHAR(50) NOT NULL DEFAULT 'Outros' AFTER natureza,
    MODIFY COLUMN tipo_item VARCHAR(80) NOT NULL,
    MODIFY COLUMN colaborador VARCHAR(100) NOT NULL;

INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo, forcar_troca_senha)
SELECT 'Administrador', 'admin@ipcursos.local', '$2y$10$VpdtwuJh.j.8HLW.PjPSwOkFp055ykNIvTNF/FoWxtN8v9yaSugoG', 'admin', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM usuarios WHERE email = 'admin@ipcursos.local'
);
