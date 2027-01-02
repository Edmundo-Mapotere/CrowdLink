-- =========================================================
-- Apoia — Plataforma de Financiamento Colectivo
-- Base de dados MySQL (modelo relacional da ficha)
-- Executar: mysql -u root -p < database/apoia.sql
--
-- ATENÇÃO: este script APAGA e recria todas as tabelas (DROP TABLE).
-- Use apenas numa instalação nova. Se já tem dados/campanhas que
-- quer manter, NÃO volte a importar este ficheiro.
--
-- Este é o único ficheiro SQL do projecto e já inclui:
--   - todas as tabelas e dados de demonstração;
--   - as campanhas criadas pelo utilizador (ids 5, 6, 7, 16, 17, 18 e 19).
-- As imagens dessas campanhas estão em backend/uploads/campanhas/<id>.jpg
-- =========================================================

CREATE DATABASE IF NOT EXISTS apoia
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE apoia;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS perfil_funcionalidade;
DROP TABLE IF EXISTS funcionalidade;
DROP TABLE IF EXISTS perfil;
DROP TABLE IF EXISTS anexo;
DROP TABLE IF EXISTS prestacao_contas;
DROP TABLE IF EXISTS campanha_categoria;
DROP TABLE IF EXISTS comentario;
DROP TABLE IF EXISTS validacao;
DROP TABLE IF EXISTS pagamento;
DROP TABLE IF EXISTS doacao;
DROP TABLE IF EXISTS notificacao;
DROP TABLE IF EXISTS campanha;
DROP TABLE IF EXISTS categoria;
DROP TABLE IF EXISTS metodo_pagamento;
DROP TABLE IF EXISTS apoiador;
DROP TABLE IF EXISTS criador;
DROP TABLE IF EXISTS administrador;
DROP TABLE IF EXISTS recuperacao_password;
DROP TABLE IF EXISTS utilizador;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
-- Utilizadores
-- ---------------------------------------------------------
CREATE TABLE utilizador (
  idUtilizador INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'activo',
  dataRegisto DATE NOT NULL,
  PRIMARY KEY (idUtilizador),
  UNIQUE KEY uq_utilizador_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recuperacao_password (
  idRecuperacao INT NOT NULL AUTO_INCREMENT,
  idUtilizador INT NOT NULL,
  tokenHash CHAR(64) NOT NULL,
  criadoEm DATETIME NOT NULL,
  expiraEm DATETIME NOT NULL,
  PRIMARY KEY (idRecuperacao),
  UNIQUE KEY uq_recuperacao_token (tokenHash),
  KEY idx_recuperacao_utilizador (idUtilizador),
  KEY idx_recuperacao_expira (expiraEm),
  CONSTRAINT fk_recuperacao_utilizador
    FOREIGN KEY (idUtilizador) REFERENCES utilizador (idUtilizador)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE administrador (
  idAdministrador INT NOT NULL,
  PRIMARY KEY (idAdministrador),
  CONSTRAINT fk_administrador_utilizador
    FOREIGN KEY (idAdministrador) REFERENCES utilizador (idUtilizador)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE criador (
  idCriador INT NOT NULL,
  PRIMARY KEY (idCriador),
  CONSTRAINT fk_criador_utilizador
    FOREIGN KEY (idCriador) REFERENCES utilizador (idUtilizador)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE apoiador (
  idApoiador INT NOT NULL,
  PRIMARY KEY (idApoiador),
  CONSTRAINT fk_apoiador_utilizador
    FOREIGN KEY (idApoiador) REFERENCES utilizador (idUtilizador)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Perfis e funcionalidades (catálogo de configuração)
-- ---------------------------------------------------------
CREATE TABLE perfil (
  idPerfil INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(80) NOT NULL,
  descricao VARCHAR(255) NULL,
  criadoEm TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (idPerfil),
  UNIQUE KEY uq_perfil_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE funcionalidade (
  idFuncionalidade INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(100) NOT NULL,
  descricao VARCHAR(255) NULL,
  PRIMARY KEY (idFuncionalidade),
  UNIQUE KEY uq_funcionalidade_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE perfil_funcionalidade (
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

-- ---------------------------------------------------------
-- Categorias e métodos de pagamento
-- ---------------------------------------------------------
CREATE TABLE categoria (
  idCategoria INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(100) NOT NULL,
  PRIMARY KEY (idCategoria),
  UNIQUE KEY uq_categoria_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE metodo_pagamento (
  idMetodoPagamento INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(50) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (idMetodoPagamento),
  UNIQUE KEY uq_metodo_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Campanhas
-- ---------------------------------------------------------
CREATE TABLE campanha (
  idCampanha INT NOT NULL AUTO_INCREMENT,
  idCriador INT NOT NULL,
  titulo VARCHAR(150) NOT NULL,
  descricao TEXT NOT NULL,
  metaFinanceira DECIMAL(12,2) NOT NULL,
  valorArrecadado DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  dataInicio DATE NOT NULL,
  dataLimite DATE NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendente',
  provincia VARCHAR(100) NULL,
  PRIMARY KEY (idCampanha),
  KEY idx_campanha_criador (idCriador),
  KEY idx_campanha_estado (estado),
  KEY idx_campanha_estado_limite (estado, dataLimite),
  CONSTRAINT fk_campanha_criador
    FOREIGN KEY (idCriador) REFERENCES criador (idCriador)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE campanha_categoria (
  idCampanha INT NOT NULL,
  idCategoria INT NOT NULL,
  PRIMARY KEY (idCampanha, idCategoria),
  KEY idx_campanha_categoria_categoria (idCategoria),
  CONSTRAINT fk_campanha_categoria_campanha
    FOREIGN KEY (idCampanha) REFERENCES campanha (idCampanha)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_campanha_categoria_categoria
    FOREIGN KEY (idCategoria) REFERENCES categoria (idCategoria)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Notificações, doações, validações e comentários
-- ---------------------------------------------------------
CREATE TABLE notificacao (
  idNotificacao INT NOT NULL AUTO_INCREMENT,
  idUtilizador INT NOT NULL,
  tipo VARCHAR(50) NOT NULL,
  mensagem TEXT NOT NULL,
  data DATETIME NOT NULL,
  lida TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (idNotificacao),
  KEY idx_notificacao_utilizador (idUtilizador),
  CONSTRAINT fk_notificacao_utilizador
    FOREIGN KEY (idUtilizador) REFERENCES utilizador (idUtilizador)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE doacao (
  idDoacao INT NOT NULL AUTO_INCREMENT,
  idApoiador INT NOT NULL,
  idCampanha INT NOT NULL,
  idMetodoPagamento INT NOT NULL,
  valor DECIMAL(12,2) NOT NULL,
  data DATETIME NOT NULL,
  anonima TINYINT(1) NOT NULL DEFAULT 0,
  estado VARCHAR(20) NOT NULL DEFAULT 'confirmada',
  PRIMARY KEY (idDoacao),
  KEY idx_doacao_apoiador (idApoiador),
  KEY idx_doacao_campanha (idCampanha),
  KEY idx_doacao_metodo (idMetodoPagamento),
  KEY idx_doacao_estado (estado),
  CONSTRAINT fk_doacao_apoiador
    FOREIGN KEY (idApoiador) REFERENCES apoiador (idApoiador)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_doacao_campanha
    FOREIGN KEY (idCampanha) REFERENCES campanha (idCampanha)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_doacao_metodo
    FOREIGN KEY (idMetodoPagamento) REFERENCES metodo_pagamento (idMetodoPagamento)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pagamentos online (ePay / mobile money) associados a cada doação.
CREATE TABLE pagamento (
  idPagamento INT NOT NULL AUTO_INCREMENT,
  idDoacao INT NOT NULL,
  provedor VARCHAR(30) NOT NULL DEFAULT 'epay',
  referenciaExterna VARCHAR(255) NOT NULL,
  idTransacao VARCHAR(120) NULL,
  metodo VARCHAR(20) NULL,
  telefone VARCHAR(20) NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendente',
  paymentUrl TEXT NULL,
  codigoFalha VARCHAR(60) NULL,
  mensagemFalha TEXT NULL,
  criadoEm DATETIME NOT NULL,
  actualizadoEm DATETIME NOT NULL,
  pagoEm DATETIME NULL,
  PRIMARY KEY (idPagamento),
  UNIQUE KEY uq_pagamento_doacao (idDoacao),
  UNIQUE KEY uq_pagamento_referencia (referenciaExterna),
  UNIQUE KEY uq_pagamento_transacao (idTransacao),
  KEY idx_pagamento_estado (estado),
  CONSTRAINT fk_pagamento_doacao
    FOREIGN KEY (idDoacao) REFERENCES doacao (idDoacao)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE validacao (
  idValidacao INT NOT NULL AUTO_INCREMENT,
  idAdministrador INT NOT NULL,
  idCampanha INT NOT NULL,
  data DATETIME NOT NULL,
  decisao VARCHAR(20) NOT NULL,
  motivoRejeicao TEXT NULL,
  PRIMARY KEY (idValidacao),
  KEY idx_validacao_administrador (idAdministrador),
  KEY idx_validacao_campanha (idCampanha),
  CONSTRAINT fk_validacao_administrador
    FOREIGN KEY (idAdministrador) REFERENCES administrador (idAdministrador)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_validacao_campanha
    FOREIGN KEY (idCampanha) REFERENCES campanha (idCampanha)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE comentario (
  idComentario INT NOT NULL AUTO_INCREMENT,
  idApoiador INT NOT NULL,
  idCampanha INT NOT NULL,
  texto TEXT NOT NULL,
  data DATETIME NOT NULL,
  PRIMARY KEY (idComentario),
  KEY idx_comentario_apoiador (idApoiador),
  KEY idx_comentario_campanha (idCampanha),
  CONSTRAINT fk_comentario_apoiador
    FOREIGN KEY (idApoiador) REFERENCES apoiador (idApoiador)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_comentario_campanha
    FOREIGN KEY (idCampanha) REFERENCES campanha (idCampanha)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Prestação de contas e anexos
-- ---------------------------------------------------------
CREATE TABLE prestacao_contas (
  idPrestacaoContas INT NOT NULL AUTO_INCREMENT,
  idCampanha INT NOT NULL,
  descricao TEXT NOT NULL,
  valorUtilizado DECIMAL(12,2) NOT NULL,
  data DATE NOT NULL,
  PRIMARY KEY (idPrestacaoContas),
  KEY idx_prestacao_campanha (idCampanha),
  CONSTRAINT fk_prestacao_campanha
    FOREIGN KEY (idCampanha) REFERENCES campanha (idCampanha)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anexo (
  idAnexo INT NOT NULL AUTO_INCREMENT,
  idCampanha INT NOT NULL,
  idPrestacaoContas INT NULL,
  tipo VARCHAR(50) NOT NULL,
  nomeFicheiro VARCHAR(255) NOT NULL,
  caminho VARCHAR(255) NOT NULL,
  dataUpload DATETIME NOT NULL,
  PRIMARY KEY (idAnexo),
  KEY idx_anexo_campanha (idCampanha),
  KEY idx_anexo_prestacao (idPrestacaoContas),
  CONSTRAINT fk_anexo_campanha
    FOREIGN KEY (idCampanha) REFERENCES campanha (idCampanha)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_anexo_prestacao
    FOREIGN KEY (idPrestacaoContas) REFERENCES prestacao_contas (idPrestacaoContas)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Dados de referência
-- ---------------------------------------------------------
INSERT INTO perfil (idPerfil, nome, descricao) VALUES
  (1, 'Administrador', 'Gestão da plataforma, validação de campanhas e configuração.'),
  (2, 'Criador', 'Cria campanhas e apresenta a prestação de contas.'),
  (3, 'Apoiador', 'Explora campanhas e contribui com doações.');

INSERT INTO funcionalidade (idFuncionalidade, nome, descricao) VALUES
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

INSERT INTO perfil_funcionalidade (idPerfil, idFuncionalidade) VALUES
  (1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10),
  (2, 1), (2, 2), (2, 5), (2, 6),
  (3, 1), (3, 2), (3, 3), (3, 4);

INSERT INTO categoria (idCategoria, nome) VALUES
  (1, 'Saúde'),
  (2, 'Educação'),
  (3, 'Água'),
  (4, 'Emergência'),
  (5, 'Ambiente'),
  (6, 'Cultura'),
  (7, 'Emprego'),
  (8, 'Tecnologia'),
  (9, 'Desporto'),
  (10, 'Habitação'),
  (11, 'Agricultura'),
  (12, 'Solidariedade Social'),
  (13, 'Infraestruturas Comunitárias'),
  (14, 'Protecção Animal');

INSERT INTO metodo_pagamento (idMetodoPagamento, nome, activo) VALUES
  (1, 'M-Pesa', 1),
  (2, 'e-Mola', 1),
  (3, 'Transferência bancária', 1),
  (4, 'Cartão', 1);

-- ---------------------------------------------------------
-- Contas iniciais de demonstração.
-- As passwords são armazenadas apenas como hash bcrypt e não são
-- documentadas neste ficheiro.
-- ---------------------------------------------------------
INSERT INTO utilizador (idUtilizador, nome, email, password, estado, dataRegisto) VALUES
  (1, 'Administrador Apoia', 'admin@apoia.mz', '$2y$10$yIchd3N..0ha3HbUfK6ble8FJLI.G6DKxZg9QeauimjVt/ARW5q82', 'activo', '2026-10-01'),
  (2, 'Associação Viva Saúde', 'criador@apoia.mz', '$2y$10$vwG3UhUIb0.nWRiW0XE8Uucr4iOkpxvbfM1OorUSVM/II3EJ4RU/W', 'activo', '2026-09-14'),
  (3, 'CodeMaputo', 'codemaputo@apoia.mz', '$2y$10$vwG3UhUIb0.nWRiW0XE8Uucr4iOkpxvbfM1OorUSVM/II3EJ4RU/W', 'activo', '2026-10-03'),
  (4, 'Ana Chissano', 'ana@apoia.mz', '$2y$10$4UE6lXWTd/JLmURy93q3R.aPOxC2D3iaufDZHDAMFri7ArR/lXTKm', 'activo', '2026-10-12'),
  (5, 'Escola 24 de Julho', 'escola@apoia.mz', '$2y$10$vwG3UhUIb0.nWRiW0XE8Uucr4iOkpxvbfM1OorUSVM/II3EJ4RU/W', 'activo', '2026-07-20'),
  (6, 'Carlos Macuácua', 'carlos@apoia.mz', '$2y$10$4UE6lXWTd/JLmURy93q3R.aPOxC2D3iaufDZHDAMFri7ArR/lXTKm', 'activo', '2026-10-28'),
  (7, 'Fátima Nhaca', 'fatima@apoia.mz', '$2y$10$4UE6lXWTd/JLmURy93q3R.aPOxC2D3iaufDZHDAMFri7ArR/lXTKm', 'activo', '2026-11-05'),
  (8, 'Centro Juvenil de Nampula', 'centro@apoia.mz', '$2y$10$vwG3UhUIb0.nWRiW0XE8Uucr4iOkpxvbfM1OorUSVM/II3EJ4RU/W', 'activo', '2026-11-22');

INSERT INTO administrador (idAdministrador) VALUES (1);
INSERT INTO criador (idCriador) VALUES (2), (3), (5), (8);
INSERT INTO apoiador (idApoiador) VALUES (4), (6), (7);

-- ---------------------------------------------------------
-- Campanhas iniciais
-- ---------------------------------------------------------
INSERT INTO campanha
  (idCampanha, idCriador, titulo, descricao, metaFinanceira, valorArrecadado, dataInicio, dataLimite, estado, provincia)
VALUES
  (1, 2,
   'Clínica móvel para o distrito de Marracuene',
   'Consultas, testes rápidos e medicação gratuita para 12 comunidades sem posto de saúde. A equipa é composta por dois enfermeiros, um técnico de laboratório e um motorista. Os fundos cobrem medicamentos essenciais, combustível, manutenção da carrinha e honorários da equipa durante três meses.',
   850000.00, 612500.00, '2026-11-02', '2027-01-20', 'aprovada', 'Maputo Província'),
  (2, 3,
   'Curso intensivo de programação web para jovens',
   'Formação prática de 12 semanas em HTML, CSS, JavaScript e PHP para 30 jovens desempregados da cidade de Maputo. O valor inclui computadores, acesso à internet, formadores e material didáctico. No final, os participantes apresentam um projecto real e recebem certificado.',
   450000.00, 210000.00, '2026-11-15', '2027-02-15', 'aprovada', 'Maputo Cidade'),
  (3, 5,
   'Horta escolar da Escola 24 de Julho',
   'Sistema de rega, sementes e formação para a horta pedagógica da escola. O projecto envolve 120 alunos e 8 professores na produção de hortícolas para a cantina escolar. Inclui a instalação de um reservatório, tubagem e formação em compostagem.',
   95000.00, 95000.00, '2026-08-12', '2026-11-30', 'encerrada', NULL),
  (4, 8,
   'Rádio comunitária de Nampula',
   'Montagem de um estúdio e formação de 10 jovens locais em jornalismo radiofónico. O orçamento prevê equipamento de gravação, microfones, computadores, isolamento acústico e formação técnica durante seis semanas.',
   750000.00, 0.00, '2026-12-07', '2027-02-28', 'pendente', 'Nampula'),

  -- Campanhas criadas pelo utilizador (recuperadas do registo do MySQL)
  (5, 2,
   'Mosquiteiros e testes rápidos de malária',
   'Distribuição de 800 mosquiteiros tratados e de testes rápidos de malária nas comunidades mais afectadas. Os ativistas de saúde recebem formação para testar, encaminhar os casos e explicar como usar os mosquiteiros.',
   140000.00, 0.00, '2026-12-14', '2027-02-28', 'aprovada', 'Zambézia'),
  (6, 2,
   'Casa de espera para grávidas',
   'Reabilitação de uma casa junto ao centro de saúde onde as grávidas de zonas distantes podem esperar o parto em segurança. Inclui camas, mosquiteiros, uma cozinha e uma enfermeira de apoio.',
   260000.00, 0.00, '2026-12-14', '2027-01-30', 'aprovada', 'Niassa'),
  (7, 2,
   'Óculos para crianças com dificuldades de visão',
   'Rastreio visual nas escolas primárias e oferta de óculos a 150 crianças que não conseguem ler o quadro. Muitas famílias não têm como pagar a consulta nem a armação.',
   90000.00, 0.00, '2026-12-14', '2027-01-15', 'pendente', 'Nampula'),
  (16, 2,
   'Clínica móvel para comunidades sem posto de saúde',
   'Compra de uma ambulância usada e revista para transportar doentes graves e mulheres em trabalho de parto do posto de saúde até ao hospital distrital, a mais de 60 km. O valor inclui os primeiros seis meses de combustível e manutenção.',
   850000.00, 0.00, '2026-12-14', '2027-02-28', 'aprovada', 'Zambézia'),
  (17, 2,
   'Mosquiteiros e testes rápidos de malária',
   'Distribuição de 800 mosquiteiros tratados e de testes rápidos de malária nas comunidades mais afectadas. Os activistas de saúde recebem formação para testar, encaminhar os casos e explicar como usar os mosquiteiros.',
   140000.00, 0.00, '2026-12-14', '2027-01-31', 'aprovada', 'Sofala'),
  (18, 3,
   'Laboratório de informática numa escola secundária',
   'Montagem de uma sala com 15 computadores, ligação à Internet e energia solar para 400 alunos. O valor inclui um técnico durante o primeiro ano e a formação dos professores.',
   350000.00, 0.00, '2026-12-14', '2027-03-01', 'aprovada', 'Maputo Cidade'),
  (19, 3,
   'Campo de futebol e equipamento para a juventude',
   'Nivelamento e vedação de um campo, balizas, bolas e camisolas para um clube que treina cerca de 60 jovens. O clube combina o desporto com aulas de apoio escolar aos sábados.',
   130000.00, 0.00, '2026-12-14', '2026-12-30', 'aprovada', 'Maputo Cidade');

INSERT INTO campanha_categoria (idCampanha, idCategoria) VALUES
  (1, 1),
  (2, 8),
  (3, 5),
  (4, 6),
  (5, 1),
  (6, 1),
  (7, 1),
  (16, 1),
  (17, 1),
  (18, 8),
  (19, 8);

-- ---------------------------------------------------------
-- Doações (os valores somam o arrecadado de cada campanha)
-- ---------------------------------------------------------
INSERT INTO doacao
  (idDoacao, idApoiador, idCampanha, idMetodoPagamento, valor, data, anonima, estado)
VALUES
  (1, 4, 1, 1, 250000.00, '2026-11-10 09:15:00', 0, 'confirmada'),
  (2, 6, 1, 2, 180000.00, '2026-11-18 14:40:00', 0, 'confirmada'),
  (3, 7, 1, 3, 120000.00, '2026-12-02 11:05:00', 1, 'confirmada'),
  (4, 4, 1, 1,  62500.00, '2026-12-06 18:22:00', 0, 'confirmada'),
  (5, 6, 2, 1, 100000.00, '2026-11-20 10:30:00', 0, 'confirmada'),
  (6, 7, 2, 4,  60000.00, '2026-12-01 16:10:00', 0, 'confirmada'),
  (7, 4, 2, 2,  50000.00, '2026-12-05 08:50:00', 0, 'confirmada'),
  (8, 4, 3, 1,  50000.00, '2026-08-20 12:00:00', 0, 'confirmada'),
  (9, 6, 3, 3,  45000.00, '2026-09-10 15:35:00', 0, 'confirmada');

-- ---------------------------------------------------------
-- Validações
-- ---------------------------------------------------------
INSERT INTO validacao
  (idValidacao, idAdministrador, idCampanha, data, decisao, motivoRejeicao)
VALUES
  (1, 1, 1, '2026-11-03 09:00:00', 'aprovada', NULL),
  (2, 1, 2, '2026-11-16 10:30:00', 'aprovada', NULL),
  (3, 1, 3, '2026-08-13 14:15:00', 'aprovada', NULL),
  (4, 1, 5, '2026-12-14 12:34:12', 'aprovada', NULL),
  (5, 1, 6, '2026-12-14 12:34:23', 'aprovada', NULL),
  (6, 1, 16, '2026-12-14 01:22:24', 'aprovada', NULL),
  (7, 1, 17, '2026-12-14 01:22:35', 'aprovada', NULL),
  (8, 1, 19, '2026-12-14 01:50:03', 'aprovada', NULL),
  (9, 1, 18, '2026-12-14 01:50:10', 'aprovada', NULL);

-- ---------------------------------------------------------
-- Prestação de contas
-- ---------------------------------------------------------
INSERT INTO prestacao_contas
  (idPrestacaoContas, idCampanha, descricao, valorUtilizado, data)
VALUES
  (1, 1, 'Compra de medicamentos essenciais', 180000.00, '2026-11-25'),
  (2, 1, 'Combustível e manutenção da carrinha', 64000.00, '2026-12-01'),
  (3, 1, 'Honorários de enfermeiros (2 meses)', 120000.00, '2026-12-05'),
  (4, 2, 'Licenças e equipamento informático', 75000.00, '2026-12-01'),
  (5, 3, 'Sistema de rega e sementes', 60000.00, '2026-09-15'),
  (6, 3, 'Formação de alunos e professores', 35000.00, '2026-10-20');

-- ---------------------------------------------------------
-- Notificações iniciais
-- ---------------------------------------------------------
INSERT INTO notificacao
  (idNotificacao, idUtilizador, tipo, mensagem, data, lida)
VALUES
  (1, 2, 'validacao', 'A campanha "Clínica móvel para o distrito de Marracuene" foi aprovada.', '2026-11-03 09:00:00', 1),
  (2, 3, 'validacao', 'A campanha "Curso intensivo de programação web para jovens" foi aprovada.', '2026-11-16 10:30:00', 0),
  (3, 5, 'validacao', 'A campanha "Horta escolar da Escola 24 de Julho" foi aprovada.', '2026-08-13 14:15:00', 1),
  (4, 2, 'validacao', 'A campanha "Mosquiteiros e testes rápidos de malária" foi aprovada e está publicada na plataforma.', '2026-12-14 12:34:12', 0),
  (5, 2, 'validacao', 'A campanha "Casa de espera para grávidas" foi aprovada e está publicada na plataforma.', '2026-12-14 12:34:23', 0),
  (6, 2, 'validacao', 'A campanha "Clínica móvel para comunidades sem posto de saúde" foi aprovada e está publicada na plataforma.', '2026-12-14 01:22:24', 0),
  (7, 2, 'validacao', 'A campanha "Mosquiteiros e testes rápidos de malária" foi aprovada e está publicada na plataforma.', '2026-12-14 01:22:35', 0),
  (8, 3, 'validacao', 'A campanha "Campo de futebol e equipamento para a juventude" foi aprovada e está publicada na plataforma.', '2026-12-14 01:50:03', 0),
  (9, 3, 'validacao', 'A campanha "Laboratório de informática numa escola secundária" foi aprovada e está publicada na plataforma.', '2026-12-14 01:50:10', 0);
