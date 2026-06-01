-- ============================================================
-- SMAS CyberAcademy — Base de dados limpa para instalação
-- Gerado em: 17-05-2026
-- Utilizador: admin@cyberacademy.pt / 1234
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Estrutura da tabela `certificados`
-- --------------------------------------------------------
CREATE TABLE `certificados` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilizador_id` int(10) UNSIGNED NOT NULL,
  `formacao_id` int(10) UNSIGNED NOT NULL,
  `codigo_validacao` varchar(32) NOT NULL,
  `emitido_em` datetime NOT NULL DEFAULT current_timestamp(),
  `pontuacao` tinyint(3) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `configuracoes`
-- --------------------------------------------------------
CREATE TABLE `configuracoes` (
  `chave` varchar(100) NOT NULL,
  `valor` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `configuracoes` (`chave`, `valor`) VALUES
('app_name',                 'SMAS CyberAcademy'),
('org_nome',                 'Serviços Municipalizados de Água e Saneamento'),
('org_sigla',                'SMAS'),
('org_email',                'informatica@smaspdl.pt'),
('org_telefone',             ''),
('org_morada',               ''),
('org_site',                 ''),
('logo_path',                ''),
('cor_principal',            '#1d4ed8'),
('diploma_rodape',           'SMAS CyberAcademy — Auditoria Interna'),
('diploma_validade_meses',   '12'),
('assinatura_ti_path',       ''),
('assinatura_ti_nome',       'Responsável pelo TI'),
('assinatura_diretor_path',  ''),
('assinatura_diretor_nome',  'Diretor Delegado');

-- --------------------------------------------------------
-- Estrutura da tabela `conteudos`
-- --------------------------------------------------------
CREATE TABLE `conteudos` (
  `id` int(10) UNSIGNED NOT NULL,
  `modulo_id` int(10) UNSIGNED NOT NULL,
  `tipo` enum('video','pdf','texto') NOT NULL DEFAULT 'texto',
  `titulo` varchar(200) NOT NULL,
  `descricao` text DEFAULT NULL,
  `ficheiro_path` varchar(255) DEFAULT NULL,
  `ordem` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `definições`
-- --------------------------------------------------------
CREATE TABLE `definições` (
  `chave` varchar(50) NOT NULL,
  `valor` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `definições` (`chave`, `valor`) VALUES
('app_email_geral', 'informatica@smaspdl.pt'),
('app_logo_emoji',  '🛡️'),
('app_name',        'SMAS CyberAcademy');

-- --------------------------------------------------------
-- Estrutura da tabela `formacoes`
-- --------------------------------------------------------
CREATE TABLE `formacoes` (
  `id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `descricao` text DEFAULT NULL,
  `categoria` varchar(100) NOT NULL DEFAULT 'Geral',
  `publico_alvo` varchar(255) DEFAULT NULL,
  `estado` enum('rascunho','publicado') NOT NULL DEFAULT 'rascunho',
  `prazo_conclusao` date DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `num_modulos` tinyint(3) UNSIGNED DEFAULT NULL,
  `duracao_horas` tinyint(3) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `modulos`
-- --------------------------------------------------------
CREATE TABLE `modulos` (
  `id` int(10) UNSIGNED NOT NULL,
  `formacao_id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `ordem` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `modulos_vistos`
-- --------------------------------------------------------
CREATE TABLE `modulos_vistos` (
  `utilizador_id` int(10) UNSIGNED NOT NULL,
  `modulo_id` int(10) UNSIGNED NOT NULL,
  `visto_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `notificacoes`
-- --------------------------------------------------------
CREATE TABLE `notificacoes` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilizador_id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `mensagem` text NOT NULL,
  `lida` tinyint(1) NOT NULL DEFAULT 0,
  `criada_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `opcoes`
-- --------------------------------------------------------
CREATE TABLE `opcoes` (
  `id` int(10) UNSIGNED NOT NULL,
  `pergunta_id` int(10) UNSIGNED NOT NULL,
  `texto` text NOT NULL,
  `correta` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `perguntas`
-- --------------------------------------------------------
CREATE TABLE `perguntas` (
  `id` int(10) UNSIGNED NOT NULL,
  `quiz_id` int(10) UNSIGNED NOT NULL,
  `enunciado` text NOT NULL,
  `explicacao` text DEFAULT NULL,
  `ordem` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `progresso`
-- --------------------------------------------------------
CREATE TABLE `progresso` (
  `utilizador_id` int(10) UNSIGNED NOT NULL,
  `formacao_id` int(10) UNSIGNED NOT NULL,
  `estado` enum('em_curso','concluido') NOT NULL DEFAULT 'em_curso',
  `percentagem` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `concluido_em` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `quizzes`
-- --------------------------------------------------------
CREATE TABLE `quizzes` (
  `id` int(10) UNSIGNED NOT NULL,
  `modulo_id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `resultados_quiz`
-- --------------------------------------------------------
CREATE TABLE `resultados_quiz` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilizador_id` int(10) UNSIGNED NOT NULL,
  `quiz_id` int(10) UNSIGNED NOT NULL,
  `pontuacao` int(10) UNSIGNED NOT NULL,
  `aprovado` tinyint(1) NOT NULL DEFAULT 0,
  `data_tentativa` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Estrutura da tabela `utilizadores`
-- --------------------------------------------------------
CREATE TABLE `utilizadores` (
  `id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(150) NOT NULL,
  `email` varchar(200) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `perfil` enum('formando','admin') NOT NULL DEFAULT 'formando',
  `departamento` varchar(100) DEFAULT NULL,
  `num_mecanografico` varchar(30) DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `token_reset` varchar(64) DEFAULT NULL,
  `token_expiry` datetime DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `ultimo_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Apenas o utilizador administrador (password: 1234)
INSERT INTO `utilizadores` (`id`, `nome`, `email`, `password_hash`, `perfil`, `departamento`, `num_mecanografico`, `ativo`, `token_reset`, `token_expiry`, `criado_em`, `ultimo_login`) VALUES
(1, 'Administrador', 'admin@cyberacademy.pt', '$2y$12$WBBZQleyxEPA1HvuRv9WheYV07laoKTbX4U.jJNcADTSI03xtmGQS', 'admin', 'TI', NULL, 1, NULL, NULL, NOW(), NULL);

-- ============================================================
-- ÍNDICES E CHAVES PRIMÁRIAS
-- ============================================================

ALTER TABLE `certificados`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo_validacao` (`codigo_validacao`),
  ADD KEY `utilizador_id` (`utilizador_id`),
  ADD KEY `formacao_id` (`formacao_id`);

ALTER TABLE `configuracoes`
  ADD PRIMARY KEY (`chave`);

ALTER TABLE `conteudos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `modulo_id` (`modulo_id`);

ALTER TABLE `definições`
  ADD PRIMARY KEY (`chave`);

ALTER TABLE `formacoes`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `modulos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `formacao_id` (`formacao_id`);

ALTER TABLE `modulos_vistos`
  ADD PRIMARY KEY (`utilizador_id`,`modulo_id`),
  ADD KEY `modulo_id` (`modulo_id`);

ALTER TABLE `notificacoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `utilizador_id` (`utilizador_id`);

ALTER TABLE `opcoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pergunta_id` (`pergunta_id`);

ALTER TABLE `perguntas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quiz_id` (`quiz_id`);

ALTER TABLE `progresso`
  ADD PRIMARY KEY (`utilizador_id`,`formacao_id`),
  ADD KEY `formacao_id` (`formacao_id`);

ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `modulo_id` (`modulo_id`);

ALTER TABLE `resultados_quiz`
  ADD PRIMARY KEY (`id`),
  ADD KEY `utilizador_id` (`utilizador_id`),
  ADD KEY `quiz_id` (`quiz_id`);

ALTER TABLE `utilizadores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

-- ============================================================
-- AUTO_INCREMENT
-- ============================================================

ALTER TABLE `certificados`  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `conteudos`     MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `formacoes`     MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `modulos`       MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `notificacoes`  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `opcoes`        MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `perguntas`     MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `quizzes`       MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `resultados_quiz` MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE `utilizadores`  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

-- ============================================================
-- CHAVES ESTRANGEIRAS (FOREIGN KEYS)
-- ============================================================

ALTER TABLE `certificados`
  ADD CONSTRAINT `certificados_ibfk_1` FOREIGN KEY (`utilizador_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `certificados_ibfk_2` FOREIGN KEY (`formacao_id`) REFERENCES `formacoes` (`id`) ON DELETE CASCADE;

ALTER TABLE `conteudos`
  ADD CONSTRAINT `conteudos_ibfk_1` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE;

ALTER TABLE `modulos`
  ADD CONSTRAINT `modulos_ibfk_1` FOREIGN KEY (`formacao_id`) REFERENCES `formacoes` (`id`) ON DELETE CASCADE;

ALTER TABLE `modulos_vistos`
  ADD CONSTRAINT `modulos_vistos_ibfk_1` FOREIGN KEY (`utilizador_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `modulos_vistos_ibfk_2` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE;

ALTER TABLE `notificacoes`
  ADD CONSTRAINT `notificacoes_ibfk_1` FOREIGN KEY (`utilizador_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE;

ALTER TABLE `opcoes`
  ADD CONSTRAINT `opcoes_ibfk_1` FOREIGN KEY (`pergunta_id`) REFERENCES `perguntas` (`id`) ON DELETE CASCADE;

ALTER TABLE `perguntas`
  ADD CONSTRAINT `perguntas_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

ALTER TABLE `progresso`
  ADD CONSTRAINT `progresso_ibfk_1` FOREIGN KEY (`utilizador_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `progresso_ibfk_2` FOREIGN KEY (`formacao_id`) REFERENCES `formacoes` (`id`) ON DELETE CASCADE;

ALTER TABLE `quizzes`
  ADD CONSTRAINT `quizzes_ibfk_1` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE;

ALTER TABLE `resultados_quiz`
  ADD CONSTRAINT `resultados_quiz_ibfk_1` FOREIGN KEY (`utilizador_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `resultados_quiz_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
