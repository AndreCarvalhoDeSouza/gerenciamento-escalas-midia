SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE `USUARIO` (
  `usuario_id` INT NOT NULL AUTO_INCREMENT,
  `usuario_nome_completo` VARCHAR(150) NOT NULL,
  `usuario_username` VARCHAR(50) NOT NULL,
  `usuario_senha_hash` VARCHAR(255) NOT NULL,
  `usuario_whatsapp` VARCHAR(20) NULL,
  `usuario_email` VARCHAR(150) NULL,
  `usuario_perfil` VARCHAR(20) NOT NULL COMMENT 'ADMINISTRADOR, LIDERANCA ou MEMBRO',
  `usuario_status` BOOLEAN NOT NULL DEFAULT TRUE,
  `usuario_deve_trocar_senha` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`usuario_id`),
  UNIQUE KEY `uk_usuario_username` (`usuario_username`),
  CONSTRAINT `chk_usuario_perfil` CHECK (`usuario_perfil` IN ('ADMINISTRADOR', 'LIDERANCA', 'MEMBRO')),
  CONSTRAINT `chk_usuario_status` CHECK (`usuario_status` IN (0, 1)),
  CONSTRAINT `chk_usuario_troca_senha` CHECK (`usuario_deve_trocar_senha` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `FUNCAO` (
  `funcao_id` INT NOT NULL AUTO_INCREMENT,
  `funcao_descricao` VARCHAR(30) NOT NULL COMMENT 'Datashow ou Live',
  `funcao_status` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`funcao_id`),
  UNIQUE KEY `uk_funcao_descricao` (`funcao_descricao`),
  CONSTRAINT `chk_funcao_descricao` CHECK (`funcao_descricao` IN ('Datashow', 'Live')),
  CONSTRAINT `chk_funcao_status` CHECK (`funcao_status` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `USUARIO_FUNCAO` (
  `usuario_id` INT NOT NULL,
  `funcao_id` INT NOT NULL,
  PRIMARY KEY (`usuario_id`, `funcao_id`),
  CONSTRAINT `fk_usuario_funcao_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `USUARIO` (`usuario_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_usuario_funcao_funcao` FOREIGN KEY (`funcao_id`) REFERENCES `FUNCAO` (`funcao_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `TIPO_EVENTO` (
  `tipo_evento_id` INT NOT NULL AUTO_INCREMENT,
  `tipo_evento_descricao` VARCHAR(100) NOT NULL,
  `tipo_evento_status` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`tipo_evento_id`),
  UNIQUE KEY `uk_tipo_evento_descricao` (`tipo_evento_descricao`),
  CONSTRAINT `chk_tipo_evento_status` CHECK (`tipo_evento_status` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `EVENTO` (
  `evento_id` INT NOT NULL AUTO_INCREMENT,
  `evento_descricao` VARCHAR(150) NOT NULL,
  `evento_data` DATE NOT NULL COMMENT 'Data local do evento (America/Sao_Paulo)',
  `evento_hora_inicio` TIME NOT NULL COMMENT 'Horario local de inicio (America/Sao_Paulo)',
  `evento_hora_fim` TIME NULL COMMENT 'Horario local real de termino, preenchido exclusivamente ao concluir o evento (America/Sao_Paulo)',
  `evento_status` VARCHAR(20) NOT NULL COMMENT 'PENDENTE, EM_ANDAMENTO, CONCLUIDO ou CANCELADO',
  `evento_concluido_por` INT NULL,
  `tipo_evento_id` INT NOT NULL,
  PRIMARY KEY (`evento_id`),
  KEY `idx_evento_data` (`evento_data`),
  CONSTRAINT `chk_evento_status` CHECK (`evento_status` IN ('PENDENTE', 'EM_ANDAMENTO', 'CONCLUIDO', 'CANCELADO')),
  CONSTRAINT `chk_evento_horario_valido` CHECK (
    `evento_hora_fim` IS NULL
    OR `evento_hora_fim` > `evento_hora_inicio`
  ),
  CONSTRAINT `chk_evento_conclusao` CHECK (
    (
      `evento_status` = 'CONCLUIDO'
      AND `evento_hora_fim` IS NOT NULL
      AND `evento_concluido_por` IS NOT NULL
    )
    OR
    (
      `evento_status` <> 'CONCLUIDO'
      AND `evento_hora_fim` IS NULL
      AND `evento_concluido_por` IS NULL
    )
  ),
  CONSTRAINT `fk_evento_tipo_evento` FOREIGN KEY (`tipo_evento_id`) REFERENCES `TIPO_EVENTO` (`tipo_evento_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_evento_concluido_por` FOREIGN KEY (`evento_concluido_por`) REFERENCES `USUARIO` (`usuario_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ESCALA` (
  `escala_id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `funcao_id` INT NOT NULL,
  `evento_id` INT NOT NULL,
  `escala_status` VARCHAR(25) NOT NULL COMMENT 'AGUARDANDO_ACEITE, ACEITA ou RECUSADA',
  `escala_confirmada_por` INT NULL COMMENT 'Usuario responsavel pelo aceite (membro escalado, lideranca ou administrador)',
  `escala_motivo_recusa` VARCHAR(255) NULL,
  `escala_resposta_em` DATETIME NULL COMMENT 'Instante UTC da resposta (aceite ou recusa)',
  PRIMARY KEY (`escala_id`),
  UNIQUE KEY `uk_escala_evento_funcao` (`evento_id`, `funcao_id`),
  CONSTRAINT `chk_escala_status` CHECK (`escala_status` IN ('AGUARDANDO_ACEITE', 'ACEITA', 'RECUSADA')),
  CONSTRAINT `chk_escala_resposta` CHECK (
    (
      `escala_status` = 'AGUARDANDO_ACEITE'
      AND `escala_confirmada_por` IS NULL
      AND `escala_motivo_recusa` IS NULL
      AND `escala_resposta_em` IS NULL
    )
    OR
    (
      `escala_status` = 'ACEITA'
      AND `escala_confirmada_por` IS NOT NULL
      AND `escala_resposta_em` IS NOT NULL
      AND `escala_motivo_recusa` IS NULL
    )
    OR
    (
      `escala_status` = 'RECUSADA'
      AND `escala_confirmada_por` IS NULL
      AND `escala_motivo_recusa` IS NOT NULL
      AND CHAR_LENGTH(TRIM(`escala_motivo_recusa`)) > 0
      AND `escala_resposta_em` IS NOT NULL
    )
  ),
  CONSTRAINT `fk_escala_usuario_funcao` FOREIGN KEY (`usuario_id`, `funcao_id`) REFERENCES `USUARIO_FUNCAO` (`usuario_id`, `funcao_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_escala_evento` FOREIGN KEY (`evento_id`) REFERENCES `EVENTO` (`evento_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_escala_confirmada_por` FOREIGN KEY (`escala_confirmada_por`) REFERENCES `USUARIO` (`usuario_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `DISPONIBILIDADE_RECORRENTE` (
  `disponibilidade_recorrente_id` BIGINT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `dia_semana` TINYINT NOT NULL COMMENT '1=Segunda-feira ate 7=Domingo',
  `turno` VARCHAR(10) NOT NULL COMMENT 'MANHA, TARDE ou NOITE',
  `disponibilidade_status` VARCHAR(15) NOT NULL COMMENT 'DISPONIVEL ou INDISPONIVEL',
  `disponibilidade_observacao` VARCHAR(255) NULL,
  PRIMARY KEY (`disponibilidade_recorrente_id`),
  UNIQUE KEY `uk_disp_recorrente_usuario_dia_turno` (`usuario_id`, `dia_semana`, `turno`),
  CONSTRAINT `chk_disp_recorrente_dia_semana` CHECK (`dia_semana` BETWEEN 1 AND 7),
  CONSTRAINT `chk_disp_recorrente_turno` CHECK (`turno` IN ('MANHA', 'TARDE', 'NOITE')),
  CONSTRAINT `chk_disp_recorrente_status` CHECK (`disponibilidade_status` IN ('DISPONIVEL', 'INDISPONIVEL')),
  CONSTRAINT `fk_disp_recorrente_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `USUARIO` (`usuario_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `DISPONIBILIDADE_PONTUAL` (
  `disponibilidade_pontual_id` BIGINT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `disponibilidade_data` DATE NOT NULL,
  `disponibilidade_status` VARCHAR(15) NOT NULL COMMENT 'DISPONIVEL ou INDISPONIVEL',
  `disponibilidade_observacao` VARCHAR(255) NULL,
  PRIMARY KEY (`disponibilidade_pontual_id`),
  UNIQUE KEY `uk_disp_pontual_usuario_data` (`usuario_id`, `disponibilidade_data`),
  CONSTRAINT `chk_disp_pontual_status` CHECK (`disponibilidade_status` IN ('DISPONIVEL', 'INDISPONIVEL')),
  CONSTRAINT `fk_disp_pontual_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `USUARIO` (`usuario_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `SOLICITACAO_TROCA` (
  `solicitacao_troca_id` BIGINT NOT NULL AUTO_INCREMENT,
  `escala_id` INT NOT NULL,
  `usuario_origem_id` INT NOT NULL,
  `usuario_destino_id` INT NULL,
  `usuario_responsavel_id` INT NULL,
  `solicitacao_troca_motivo` VARCHAR(255) NOT NULL,
  `solicitacao_troca_data` DATETIME NOT NULL COMMENT 'Instante UTC da abertura da solicitacao',
  `solicitacao_troca_status` VARCHAR(35) NOT NULL COMMENT 'AGUARDANDO_SUBSTITUTO, RECUSADA_PELO_SUBSTITUTO, AGUARDANDO_LIDERANCA, APROVADA, RECUSADA_PELA_LIDERANCA ou CANCELADA',
  `solicitacao_troca_data_resposta_substituto` DATETIME NULL COMMENT 'Instante UTC do aceite ou recusa pelo substituto',
  `solicitacao_troca_data_decisao_lideranca` DATETIME NULL COMMENT 'Instante UTC da aprovacao ou recusa pela lideranca',
  PRIMARY KEY (`solicitacao_troca_id`),
  KEY `idx_solicitacao_troca_status` (`solicitacao_troca_status`),
  CONSTRAINT `chk_solicitacao_troca_status` CHECK (`solicitacao_troca_status` IN (
    'AGUARDANDO_SUBSTITUTO',
    'RECUSADA_PELO_SUBSTITUTO',
    'AGUARDANDO_LIDERANCA',
    'APROVADA',
    'RECUSADA_PELA_LIDERANCA',
    'CANCELADA'
  )),
  CONSTRAINT `chk_solicitacao_troca_consistencia` CHECK (
    (
      `solicitacao_troca_status` = 'AGUARDANDO_SUBSTITUTO'
      AND `usuario_destino_id` IS NOT NULL
      AND `solicitacao_troca_data_resposta_substituto` IS NULL
      AND `usuario_responsavel_id` IS NULL
      AND `solicitacao_troca_data_decisao_lideranca` IS NULL
    )
    OR
    (
      `solicitacao_troca_status` = 'RECUSADA_PELO_SUBSTITUTO'
      AND `usuario_destino_id` IS NOT NULL
      AND `solicitacao_troca_data_resposta_substituto` IS NOT NULL
      AND `usuario_responsavel_id` IS NULL
      AND `solicitacao_troca_data_decisao_lideranca` IS NULL
    )
    OR
    (
      `solicitacao_troca_status` = 'AGUARDANDO_LIDERANCA'
      AND `usuario_responsavel_id` IS NULL
      AND `solicitacao_troca_data_decisao_lideranca` IS NULL
      AND (
        (`usuario_destino_id` IS NULL AND `solicitacao_troca_data_resposta_substituto` IS NULL)
        OR
        (`usuario_destino_id` IS NOT NULL AND `solicitacao_troca_data_resposta_substituto` IS NOT NULL)
      )
    )
    OR
    (
      `solicitacao_troca_status` = 'APROVADA'
      AND `usuario_destino_id` IS NOT NULL
      AND `usuario_responsavel_id` IS NOT NULL
      AND `solicitacao_troca_data_decisao_lideranca` IS NOT NULL
    )
    OR
    (
      `solicitacao_troca_status` = 'RECUSADA_PELA_LIDERANCA'
      AND `usuario_responsavel_id` IS NOT NULL
      AND `solicitacao_troca_data_decisao_lideranca` IS NOT NULL
    )
    OR
    (
      `solicitacao_troca_status` = 'CANCELADA'
    )
  ),
  CONSTRAINT `fk_solicitacao_troca_escala` FOREIGN KEY (`escala_id`) REFERENCES `ESCALA` (`escala_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_solicitacao_troca_origem` FOREIGN KEY (`usuario_origem_id`) REFERENCES `USUARIO` (`usuario_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_solicitacao_troca_destino` FOREIGN KEY (`usuario_destino_id`) REFERENCES `USUARIO` (`usuario_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_solicitacao_troca_responsavel` FOREIGN KEY (`usuario_responsavel_id`) REFERENCES `USUARIO` (`usuario_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `LOG_AUDITORIA` (
  `log_id` BIGINT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NULL,
  `log_acao` VARCHAR(100) NOT NULL,
  `log_tabela` VARCHAR(100) NULL,
  `log_registro_id` BIGINT NULL,
  `log_descricao` TEXT NOT NULL,
  `log_data_hora` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Instante UTC do registro de auditoria',
  `log_ip` VARCHAR(45) NULL,
  PRIMARY KEY (`log_id`),
  KEY `idx_log_auditoria_data_hora` (`log_data_hora`),
   CONSTRAINT `fk_log_auditoria_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `USUARIO` (`usuario_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
  
-- Carga inicial das funções permitidas
INSERT IGNORE INTO `FUNCAO` (`funcao_descricao`, `funcao_status`)
VALUES
  ('Datashow', TRUE),
  ('Live', TRUE);

COMMIT;

ALTER TABLE USUARIO
ADD CONSTRAINT chk_usuario_nome_nao_vazio
CHECK (CHAR_LENGTH(TRIM(usuario_nome_completo)) > 0),

ADD CONSTRAINT chk_usuario_username_nao_vazio
CHECK (CHAR_LENGTH(TRIM(usuario_username)) > 0);

ALTER TABLE EVENTO
ADD CONSTRAINT chk_evento_descricao_nao_vazia
CHECK (CHAR_LENGTH(TRIM(evento_descricao)) > 0);

ALTER TABLE TIPO_EVENTO
ADD CONSTRAINT chk_tipo_evento_descricao_nao_vazia
CHECK (CHAR_LENGTH(TRIM(tipo_evento_descricao)) > 0);

ALTER TABLE SOLICITACAO_TROCA
ADD CONSTRAINT chk_troca_motivo_nao_vazio
CHECK (CHAR_LENGTH(TRIM(solicitacao_troca_motivo)) > 0);

ALTER TABLE LOG_AUDITORIA
ADD CONSTRAINT chk_log_acao_nao_vazia
CHECK (CHAR_LENGTH(TRIM(log_acao)) > 0),

ADD CONSTRAINT chk_log_descricao_nao_vazia
CHECK (CHAR_LENGTH(TRIM(log_descricao)) > 0);