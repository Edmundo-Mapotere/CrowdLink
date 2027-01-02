-- =========================================================
-- Apoia — Migração: perfis e funcionalidades (catálogo simples)
-- Executar apenas em bases de dados já existentes, sem apagar dados:
--   mysql -u root -p apoia < backend/database/migracao_perfis.sql
-- =========================================================

USE apoia;

CREATE TABLE IF NOT EXISTS perfil (
  idPerfil INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(80) NOT NULL,
  descricao VARCHAR(255) NULL,
  criadoEm TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (idPerfil),
  UNIQUE KEY uq_perfil_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS funcionalidade (
  idFuncionalidade INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(100) NOT NULL,
  descricao VARCHAR(255) NULL,
  PRIMARY KEY (idFuncionalidade),
  UNIQUE KEY uq_funcionalidade_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS perfil_funcionalidade (
  idPerfil INT NOT NULL,
  idFuncionalidade INT NOT NULL,
  PRIMARY KEY (idPerfil, idFuncionalidade),
  KEY idx_pf_funcionalidade (idFuncionalidade),
  CONSTRAINT fk_pf_perfil
    FOREIGN KEY (idPerfil) REFERENCES perfil (idPerfil)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_pf_funcionalidade
    FOREIGN KEY (idFuncionalidade) REFERENCES funcionalidade (idFuncionalidade)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Perfis base
INSERT IGNORE INTO perfil (idPerfil, nome, descricao) VALUES
  (1, 'Administrador', 'Gestão da plataforma, validação de campanhas e configuração.'),
  (2, 'Criador', 'Cria campanhas e apresenta a prestação de contas.'),
  (3, 'Apoiador', 'Explora campanhas e contribui com doações.');

-- Catálogo inicial de funcionalidades
INSERT IGNORE INTO funcionalidade (idFuncionalidade, nome, descricao) VALUES
  (1, 'Aceder à plataforma', 'Autenticação, conta e recuperação de password.'),
  (2, 'Explorar campanhas', 'Consultar campanhas publicadas e os seus detalhes.'),
  (3, 'Contribuir para campanhas', 'Efectuar doações e escolher o método de pagamento.'),
  (4, 'Consultar doações e recibos', 'Histórico de doações, recibos e envio por e-mail.'),
  (5, 'Criar e gerir campanhas', 'Submeter campanhas, editar e acompanhar o estado.'),
  (6, 'Submeter prestação de contas', 'Registar despesas e anexar documentos de suporte.'),
  (7, 'Validar campanhas', 'Aprovar, rejeitar e suspender campanhas.'),
  (8, 'Gerir utilizadores', 'Consultar, bloquear, activar e remover contas.'),
  (9, 'Consultar relatórios', 'Ver indicadores de arrecadação e desempenho.'),
  (10, 'Gerir perfis e funcionalidades', 'Criar perfis e associar funcionalidades do catálogo.');

-- Associações iniciais
INSERT IGNORE INTO perfil_funcionalidade (idPerfil, idFuncionalidade) VALUES
  (1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10),
  (2, 1), (2, 2), (2, 5), (2, 6),
  (3, 1), (3, 2), (3, 3), (3, 4);
