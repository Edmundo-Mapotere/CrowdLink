-- =========================================================
-- Apoia — Migração: pagamentos online / mobile money (ePay)
-- Executar apenas em bases de dados já existentes, sem apagar dados:
--   mysql -u root -p apoia < backend/database/migracao_pagamentos.sql
-- =========================================================

USE apoia;

CREATE TABLE IF NOT EXISTS pagamento (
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

-- Índice de estado nas doações (ignorar o erro se o índice já existir).
ALTER TABLE doacao ADD INDEX idx_doacao_estado (estado);
