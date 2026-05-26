-- ============================================================
-- FÍSICA LAB — Schema do Banco de Dados
-- Plataforma de Experimentos Laboratoriais de Física
-- ============================================================

CREATE DATABASE IF NOT EXISTS fisica_lab
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE fisica_lab;

-- ------------------------------------------------------------
-- Tabela de usuários (alunos)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(120) NOT NULL,
    matricula   VARCHAR(30)  NOT NULL UNIQUE,
    senha_hash  VARCHAR(255) NOT NULL,
    turma       VARCHAR(20)  DEFAULT NULL,
    criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_acesso DATETIME   DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela de experimentos (catálogo)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS experimentos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug        VARCHAR(50)  NOT NULL UNIQUE,   -- ex: pendulo, hooke, hidraulico
    nome        VARCHAR(100) NOT NULL,
    descricao   TEXT         DEFAULT NULL,
    ativo       TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dados iniciais do catálogo
INSERT IGNORE INTO experimentos (slug, nome, descricao) VALUES
('pendulo',   'Pêndulo Simples',    'Determinação da aceleração gravitacional local g por meio das oscilações de um pêndulo simples.'),
('hooke',     'Lei de Hooke',       'Verificação da proporcionalidade entre força aplicada e deformação de uma mola (F = k·Δx).'),
('hidraulico','Elevador Hidráulico','Aplicação do princípio de Pascal — relação entre forças e áreas dos pistões de um sistema hidráulico.');

-- ------------------------------------------------------------
-- Tabela de sessões de experimento realizadas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sessoes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id      INT UNSIGNED NOT NULL,
    experimento_id  INT UNSIGNED NOT NULL,
    realizado_em    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    observacoes     TEXT         DEFAULT NULL,

    CONSTRAINT fk_sessao_usuario     FOREIGN KEY (usuario_id)     REFERENCES usuarios(id)     ON DELETE CASCADE,
    CONSTRAINT fk_sessao_experimento FOREIGN KEY (experimento_id) REFERENCES experimentos(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela de dados de entrada (payload bruto por sessão)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS dados_entrada (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sessao_id   INT UNSIGNED NOT NULL,
    campo       VARCHAR(60)  NOT NULL,   -- ex: "comprimento_m", "massa_kg"
    valor       DOUBLE       NOT NULL,
    unidade     VARCHAR(20)  DEFAULT NULL,

    CONSTRAINT fk_entrada_sessao FOREIGN KEY (sessao_id) REFERENCES sessoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela de resultados calculados por sessão
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS resultados (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sessao_id       INT UNSIGNED NOT NULL,
    grandeza        VARCHAR(80)  NOT NULL,   -- ex: "g_calculado", "constante_k"
    valor           DOUBLE       NOT NULL,
    unidade         VARCHAR(30)  DEFAULT NULL,
    erro_absoluto   DOUBLE       DEFAULT NULL,
    erro_relativo   DOUBLE       DEFAULT NULL,   -- em %
    interpretacao   TEXT         DEFAULT NULL,

    CONSTRAINT fk_resultado_sessao FOREIGN KEY (sessao_id) REFERENCES sessoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Usuário de demonstração (senha: demo1234)
-- Gere o hash em PHP: password_hash('demo1234', PASSWORD_BCRYPT)
-- ------------------------------------------------------------
INSERT IGNORE INTO usuarios (nome, matricula, senha_hash, turma) VALUES
('Aluno Demo', '2024001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'FIS-101');
-- Nota: o hash acima corresponde à senha "password" (padrão Laravel/demo)
-- Substitua pelo hash real em produção
