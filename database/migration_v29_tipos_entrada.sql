CREATE TABLE IF NOT EXISTS tipos_entrada (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uniq_tipos_entrada_nome (nome),
    INDEX idx_tipos_entrada_ativo_nome (ativo, nome)
);

INSERT INTO tipos_entrada (nome, ativo)
SELECT 'Mensalidade', 1
WHERE NOT EXISTS (SELECT 1 FROM tipos_entrada WHERE nome = 'Mensalidade');

INSERT INTO tipos_entrada (nome, ativo)
SELECT 'Cancelamento', 1
WHERE NOT EXISTS (SELECT 1 FROM tipos_entrada WHERE nome = 'Cancelamento');

INSERT INTO tipos_entrada (nome, ativo)
SELECT 'Trancamento', 1
WHERE NOT EXISTS (SELECT 1 FROM tipos_entrada WHERE nome = 'Trancamento');

INSERT INTO tipos_entrada (nome, ativo)
SELECT 'Plano Flex', 1
WHERE NOT EXISTS (SELECT 1 FROM tipos_entrada WHERE nome = 'Plano Flex');

INSERT INTO tipos_entrada (nome, ativo)
SELECT 'Matricula', 1
WHERE NOT EXISTS (SELECT 1 FROM tipos_entrada WHERE nome = 'Matricula');

INSERT INTO tipos_entrada (nome, ativo)
SELECT 'Outros', 1
WHERE NOT EXISTS (SELECT 1 FROM tipos_entrada WHERE nome = 'Outros');
