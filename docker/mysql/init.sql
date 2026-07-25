CREATE TABLE IF NOT EXISTS planos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    velocidade_mbps SMALLINT UNSIGNED NOT NULL,
    valor_mensal DECIMAL(10,2) NOT NULL,
    dia_vencimento TINYINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS clientes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    cpf CHAR(11) NOT NULL,
    endereco VARCHAR(255) NOT NULL,
    plano_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_clientes_cpf (cpf),
    CONSTRAINT fk_clientes_plano_id FOREIGN KEY (plano_id) REFERENCES planos (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS faturas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT UNSIGNED NOT NULL,
    competencia CHAR(7) NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    data_vencimento DATE NOT NULL,
    status ENUM('aberta', 'parcial', 'paga', 'vencida') NOT NULL DEFAULT 'aberta',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_faturas_cliente_id FOREIGN KEY (cliente_id) REFERENCES clientes (id) ON DELETE CASCADE,
    KEY idx_faturas_data_vencimento (data_vencimento),
    KEY idx_faturas_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pagamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fatura_id INT UNSIGNED NOT NULL,
    valor_pago DECIMAL(10,2) NOT NULL,
    data_pagamento DATE NOT NULL,
    forma_pagamento VARCHAR(50) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pagamentos_fatura_id FOREIGN KEY (fatura_id) REFERENCES faturas (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    tentativas_falhas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_ate DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_admins_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO admins (usuario, senha_hash) VALUES
    ('admin', '$2y$10$tkhNlLboaea1ph6ICKT1e.tfc.U3BL9SLnx72Y6mwR0M009FSAlNG')
ON DUPLICATE KEY UPDATE usuario = usuario;

INSERT INTO planos (id, nome, velocidade_mbps, valor_mensal, dia_vencimento) VALUES
    (1, 'Bronze 100M', 100, 79.90, 10),
    (2, 'Prata 300M', 300, 99.90, 15),
    (3, 'Ouro 500M', 500, 129.90, 5)
ON DUPLICATE KEY UPDATE nome = nome;

INSERT INTO clientes (id, nome, cpf, endereco, plano_id, created_at) VALUES
    (1, 'Ana Beatriz Souza', '11122233344', 'Rua das Acacias, 120 - Centro', 1, '2026-01-08 09:00:00'),
    (2, 'Carlos Eduardo Lima', '22233344455', 'Av. Brasil, 456 - Jardim Europa', 2, '2026-02-20 14:30:00'),
    (3, 'Fernanda Oliveira Costa', '33344455566', 'Rua Sete de Setembro, 789 - Vila Nova', 3, '2026-03-01 10:15:00'),
    (4, 'Marcos Vinicius Pereira', '44455566677', 'Rua das Palmeiras, 45 - Bela Vista', 1, '2026-04-12 16:45:00'),
    (5, 'Juliana Ramos Alves', '55566677788', 'Av. das Nacoes, 300 - Centro', 2, '2026-05-05 11:20:00')
ON DUPLICATE KEY UPDATE nome = nome;

INSERT INTO faturas (id, cliente_id, competencia, valor, data_vencimento, status) VALUES
    (1, 1, '2026-05', 79.90, '2026-05-10', 'paga'),
    (2, 1, '2026-06', 79.90, '2026-06-10', 'paga'),
    (3, 1, '2026-07', 79.90, '2026-07-10', 'aberta'),
    (4, 2, '2026-05', 99.90, '2026-05-15', 'paga'),
    (5, 2, '2026-06', 99.90, '2026-06-15', 'parcial'),
    (6, 2, '2026-07', 99.90, '2026-07-15', 'aberta'),
    (7, 3, '2026-06', 129.90, '2026-06-05', 'vencida'),
    (8, 3, '2026-07', 129.90, '2026-07-05', 'aberta'),
    (9, 4, '2026-07', 79.90, '2026-07-10', 'aberta'),
    (10, 5, '2026-06', 99.90, '2026-06-15', 'paga'),
    (11, 5, '2026-07', 99.90, '2026-07-15', 'aberta')
ON DUPLICATE KEY UPDATE valor = valor;

INSERT INTO pagamentos (id, fatura_id, valor_pago, data_pagamento, forma_pagamento) VALUES
    (1, 1, 79.90, '2026-05-09', 'pix'),
    (2, 2, 79.90, '2026-06-09', 'pix'),
    (3, 4, 99.90, '2026-05-14', 'boleto'),
    (4, 5, 50.00, '2026-06-14', 'pix'),
    (5, 10, 99.90, '2026-06-14', 'cartao')
ON DUPLICATE KEY UPDATE valor_pago = valor_pago;
