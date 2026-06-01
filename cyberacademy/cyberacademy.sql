-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 17-Maio-2026 às 12:40
-- Versão do servidor: 10.4.32-MariaDB
-- versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `cyberacademy`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `certificados`
--

CREATE TABLE `certificados` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilizador_id` int(10) UNSIGNED NOT NULL,
  `formacao_id` int(10) UNSIGNED NOT NULL,
  `codigo_validacao` varchar(32) NOT NULL,
  `emitido_em` datetime NOT NULL DEFAULT current_timestamp(),
  `pontuacao` tinyint(3) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `certificados`
--

INSERT INTO `certificados` (`id`, `utilizador_id`, `formacao_id`, `codigo_validacao`, `emitido_em`, `pontuacao`) VALUES
(1, 5, 1, '45942E9D9798', '2026-05-16 21:22:45', NULL),
(3, 4, 1, 'E6A8E9208A62', '2026-05-17 00:27:14', NULL),
(4, 6, 1, 'C39E7EF4D5AE', '2026-05-17 00:33:19', NULL);

-- --------------------------------------------------------

--
-- Estrutura da tabela `configuracoes`
--

CREATE TABLE `configuracoes` (
  `chave` varchar(100) NOT NULL,
  `valor` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `configuracoes`
--

INSERT INTO `configuracoes` (`chave`, `valor`) VALUES
('app_name', 'SMAS CyberAcademy'),
('assinatura_diretor_nome', ''),
('assinatura_diretor_path', ''),
('assinatura_ti_nome', 'Responsável pelo TI'),
('assinatura_ti_path', 'uploads/assinaturas/assinatura_ti_1779013682.png'),
('cor_principal', '#ffffff'),
('diploma_rodape', 'SMAS CyberAcademy — Auditoria Interna'),
('diploma_validade_meses', '12'),
('logo_path', 'uploads/logo_1779014083.png'),
('org_email', 'informatica@smaspdl.pt'),
('org_morada', ''),
('org_nome', 'Serviços Municipalizados de Água e Saneamento de Ponta Delgada'),
('org_sigla', 'SMAS'),
('org_site', ''),
('org_telefone', '');

-- --------------------------------------------------------

--
-- Estrutura da tabela `conteudos`
--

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

--
-- Extraindo dados da tabela `conteudos`
--

INSERT INTO `conteudos` (`id`, `modulo_id`, `tipo`, `titulo`, `descricao`, `ficheiro_path`, `ordem`, `criado_em`) VALUES
(1, 1, 'texto', 'Conceitos Chave do Regulamento', 'O RGPD aplica-se ao tratamento de dados pessoais...', NULL, 1, '2026-05-16 18:49:19'),
(3, 1, 'texto', 'E-mail Malicioso', 'Um e‑mail malicioso é uma mensagem criada com a intenção de enganar o destinatário, normalmente fazendo-se passar por uma entidade legítima para roubar dados pessoais, instalar software perigoso ou obter acesso indevido a contas. Estes e‑mails costumam incluir links suspeitos, anexos inesperados ou pedidos urgentes que apelam ao medo ou à pressa, tentando levar a vítima a agir sem pensar.', NULL, 2, '2026-05-17 00:36:14');

-- --------------------------------------------------------

--
-- Estrutura da tabela `definições`
--

CREATE TABLE `definições` (
  `chave` varchar(50) NOT NULL,
  `valor` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `definições`
--

INSERT INTO `definições` (`chave`, `valor`) VALUES
('app_email_geral', 'informat@smas.pt'),
('app_logo_emoji', '🛡️'),
('app_name', 'SMAS CyberAcademy');

-- --------------------------------------------------------

--
-- Estrutura da tabela `formacoes`
--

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

--
-- Extraindo dados da tabela `formacoes`
--

INSERT INTO `formacoes` (`id`, `titulo`, `descricao`, `categoria`, `publico_alvo`, `estado`, `prazo_conclusao`, `criado_em`, `num_modulos`, `duracao_horas`) VALUES
(1, 'Sensibilização RGPD e Segurança da Informação', 'Curso fundamental sobre proteção de dados e privacidade.', 'Conformidade', 'Todos os colaboradores', 'publicado', '2026-12-31', '2026-05-16 18:49:19', NULL, NULL);

-- --------------------------------------------------------

--
-- Estrutura da tabela `modulos`
--

CREATE TABLE `modulos` (
  `id` int(10) UNSIGNED NOT NULL,
  `formacao_id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `ordem` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `modulos`
--

INSERT INTO `modulos` (`id`, `formacao_id`, `titulo`, `ordem`, `criado_em`) VALUES
(1, 1, 'Introdução ao RGPD', 1, '2026-05-16 18:49:19');

-- --------------------------------------------------------

--
-- Estrutura da tabela `modulos_vistos`
--

CREATE TABLE `modulos_vistos` (
  `utilizador_id` int(10) UNSIGNED NOT NULL,
  `modulo_id` int(10) UNSIGNED NOT NULL,
  `visto_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `modulos_vistos`
--

INSERT INTO `modulos_vistos` (`utilizador_id`, `modulo_id`, `visto_em`) VALUES
(4, 1, '2026-05-17 00:27:14'),
(5, 1, '2026-05-16 21:22:45'),
(6, 1, '2026-05-17 00:33:19');

-- --------------------------------------------------------

--
-- Estrutura da tabela `notificacoes`
--

CREATE TABLE `notificacoes` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilizador_id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `mensagem` text NOT NULL,
  `lida` tinyint(1) NOT NULL DEFAULT 0,
  `criada_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `notificacoes`
--

INSERT INTO `notificacoes` (`id`, `utilizador_id`, `titulo`, `mensagem`, `lida`, `criada_em`) VALUES
(2, 2, '📚 Nova Formação Atribuída', 'Foste inscrito no curso de Sensibilização RGPD.', 0, '2026-05-16 18:49:19'),
(3, 5, '🏆 Certificado Emitido!', 'Parabéns! Concluíste com sucesso o curso: Sensibilização RGPD e Segurança da Informação', 1, '2026-05-16 21:22:45'),
(4, 2, '⚠️ Lembrete: Sensibilização RGPD e Segurança da Informação', 'Tem a formação \"Sensibilização RGPD e Segurança da Informação\" pendente. Prazo: 31/12/2026.', 0, '2026-05-16 21:30:30'),
(5, 5, '🏆 Certificado Emitido!', 'Parabéns! Concluíste com sucesso o curso: teste', 1, '2026-05-16 21:49:24'),
(6, 4, '🏆 Certificado Emitido!', 'Parabéns! Concluíste com sucesso o curso: Sensibilização RGPD e Segurança da Informação', 1, '2026-05-17 00:27:14'),
(7, 2, '⚠️ Lembrete: Sensibilização RGPD e Segurança da Informação', 'Tem a formação \"Sensibilização RGPD e Segurança da Informação\" pendente. Prazo: 31/12/2026.', 0, '2026-05-17 00:30:54'),
(8, 6, '🏆 Certificado Emitido!', 'Parabéns! Concluíste com sucesso o curso: Sensibilização RGPD e Segurança da Informação', 1, '2026-05-17 00:33:19');

-- --------------------------------------------------------

--
-- Estrutura da tabela `opcoes`
--

CREATE TABLE `opcoes` (
  `id` int(10) UNSIGNED NOT NULL,
  `pergunta_id` int(10) UNSIGNED NOT NULL,
  `texto` text NOT NULL,
  `correta` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `opcoes`
--

INSERT INTO `opcoes` (`id`, `pergunta_id`, `texto`, `correta`) VALUES
(9, 3, 'Uma mensagem promocional legítima', 0),
(10, 3, 'Uma mensagem criada para enganar e causar prejuízo', 1),
(11, 3, 'Um e‑mail enviado por engano', 0),
(12, 3, 'Uma newsletter informativa', 0),
(13, 4, 'Um cumprimento cordial', 0),
(14, 4, 'Um anexo inesperado', 1),
(15, 4, 'Uma assinatura profissional', 0),
(16, 4, 'Um texto sem erros', 0),
(17, 5, 'Divulgar notícias', 0),
(18, 5, 'Entreter o leitor', 0),
(19, 5, 'Roubar dados ou instalar software perigoso', 1),
(20, 5, 'Promover eventos', 0),
(21, 6, 'Pedidos calmos e sem urgência', 0),
(22, 6, 'Mensagens longas e detalhadas', 0),
(23, 6, 'Apelos ao medo ou à pressa', 1),
(24, 6, 'Ofertas de formação gratuita', 0);

-- --------------------------------------------------------

--
-- Estrutura da tabela `perguntas`
--

CREATE TABLE `perguntas` (
  `id` int(10) UNSIGNED NOT NULL,
  `quiz_id` int(10) UNSIGNED NOT NULL,
  `enunciado` text NOT NULL,
  `explicacao` text DEFAULT NULL,
  `ordem` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `perguntas`
--

INSERT INTO `perguntas` (`id`, `quiz_id`, `enunciado`, `explicacao`, `ordem`) VALUES
(3, 2, 'O que é um e‑mail malicioso?', 'Resposta correta: B', 1),
(4, 2, 'Qual é um sinal comum de um e‑mail malicioso?', 'Resposta correta: B', 2),
(5, 2, 'Qual é o objetivo principal de um e‑mail malicioso?', 'Resposta correta: C', 3),
(6, 2, 'Que estratégia estes e‑mails usam frequentemente?', 'Resposta correta: C', 4);

-- --------------------------------------------------------

--
-- Estrutura da tabela `progresso`
--

CREATE TABLE `progresso` (
  `utilizador_id` int(10) UNSIGNED NOT NULL,
  `formacao_id` int(10) UNSIGNED NOT NULL,
  `estado` enum('em_curso','concluido') NOT NULL DEFAULT 'em_curso',
  `percentagem` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `concluido_em` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `progresso`
--

INSERT INTO `progresso` (`utilizador_id`, `formacao_id`, `estado`, `percentagem`, `atualizado_em`, `concluido_em`) VALUES
(4, 1, 'concluido', 100, '2026-05-17 00:27:14', '2026-05-17 01:27:14'),
(5, 1, 'concluido', 100, '2026-05-16 21:22:45', '2026-05-16 22:22:45'),
(6, 1, 'concluido', 100, '2026-05-17 00:33:19', '2026-05-17 01:33:19');

-- --------------------------------------------------------

--
-- Estrutura da tabela `quizzes`
--

CREATE TABLE `quizzes` (
  `id` int(10) UNSIGNED NOT NULL,
  `modulo_id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `quizzes`
--

INSERT INTO `quizzes` (`id`, `modulo_id`, `titulo`, `criado_em`) VALUES
(2, 1, 'Quiz — Introdução ao RGPD', '2026-05-17 00:36:17');

-- --------------------------------------------------------

--
-- Estrutura da tabela `resultados_quiz`
--

CREATE TABLE `resultados_quiz` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilizador_id` int(10) UNSIGNED NOT NULL,
  `quiz_id` int(10) UNSIGNED NOT NULL,
  `pontuacao` int(10) UNSIGNED NOT NULL,
  `aprovado` tinyint(1) NOT NULL DEFAULT 0,
  `data_tentativa` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `resultados_quiz`
--

INSERT INTO `resultados_quiz` (`id`, `utilizador_id`, `quiz_id`, `pontuacao`, `aprovado`, `data_tentativa`) VALUES
(4, 6, 2, 75, 1, '2026-05-17 00:41:02'),
(5, 4, 2, 100, 1, '2026-05-17 10:29:22');

-- --------------------------------------------------------

--
-- Estrutura da tabela `utilizadores`
--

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

--
-- Extraindo dados da tabela `utilizadores`
--

INSERT INTO `utilizadores` (`id`, `nome`, `email`, `password_hash`, `perfil`, `departamento`, `num_mecanografico`, `ativo`, `token_reset`, `token_expiry`, `criado_em`, `ultimo_login`) VALUES
(2, 'João Silva', 'joao.silva@cyberacademy.pt', '$2y$10$tZ922fL/OaABywJHe8V6ee2n7V0nS4t6vXyTegS61F4l6Vf6L.hCy', 'formando', 'Sistemas', NULL, 1, NULL, NULL, '2026-05-16 18:49:19', NULL),
(4, 'Administrador', 'admin@cyberacademy.pt', '$2y$10$QsJGySaTYrF1K48Wpv/a6OrxD3aeiYo2dMA65HdJqTloR96ZEfHyG', 'admin', 'Cibersegurança', NULL, 1, NULL, NULL, '2026-05-16 19:27:31', '2026-05-17 10:07:09'),
(5, 'Joe', 'joe@smas.pt', '$2y$12$eIW.QQeFizzqt50PgPyDDugcAlwQ0Nr.vTEZdaX9or6Cq.4wjnxLa', 'formando', 'administrativo', NULL, 1, NULL, NULL, '2026-05-16 21:14:32', '2026-05-17 00:16:07'),
(6, 'Gualter de Medeiros Sousa', 'gualtersousa@smaspdl.pt', '$2y$12$f4VhLcqMX//WWeTbSd9bTOLLwtuHoMIXRkinJ/3fqHyHy03ebnqFK', 'admin', 'TI', NULL, 1, NULL, NULL, '2026-05-17 00:32:21', '2026-05-17 00:32:58');

--
-- Índices para tabelas despejadas
--

--
-- Índices para tabela `certificados`
--
ALTER TABLE `certificados`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo_validacao` (`codigo_validacao`),
  ADD KEY `utilizador_id` (`utilizador_id`),
  ADD KEY `formacao_id` (`formacao_id`);

--
-- Índices para tabela `configuracoes`
--
ALTER TABLE `configuracoes`
  ADD PRIMARY KEY (`chave`);

--
-- Índices para tabela `conteudos`
--
ALTER TABLE `conteudos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `modulo_id` (`modulo_id`);

--
-- Índices para tabela `definições`
--
ALTER TABLE `definições`
  ADD PRIMARY KEY (`chave`);

--
-- Índices para tabela `formacoes`
--
ALTER TABLE `formacoes`
  ADD PRIMARY KEY (`id`);

--
-- Índices para tabela `modulos`
--
ALTER TABLE `modulos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `formacao_id` (`formacao_id`);

--
-- Índices para tabela `modulos_vistos`
--
ALTER TABLE `modulos_vistos`
  ADD PRIMARY KEY (`utilizador_id`,`modulo_id`),
  ADD KEY `modulo_id` (`modulo_id`);

--
-- Índices para tabela `notificacoes`
--
ALTER TABLE `notificacoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `utilizador_id` (`utilizador_id`);

--
-- Índices para tabela `opcoes`
--
ALTER TABLE `opcoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pergunta_id` (`pergunta_id`);

--
-- Índices para tabela `perguntas`
--
ALTER TABLE `perguntas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Índices para tabela `progresso`
--
ALTER TABLE `progresso`
  ADD PRIMARY KEY (`utilizador_id`,`formacao_id`),
  ADD KEY `formacao_id` (`formacao_id`);

--
-- Índices para tabela `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `modulo_id` (`modulo_id`);

--
-- Índices para tabela `resultados_quiz`
--
ALTER TABLE `resultados_quiz`
  ADD PRIMARY KEY (`id`),
  ADD KEY `utilizador_id` (`utilizador_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Índices para tabela `utilizadores`
--
ALTER TABLE `utilizadores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `certificados`
--
ALTER TABLE `certificados`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `conteudos`
--
ALTER TABLE `conteudos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `formacoes`
--
ALTER TABLE `formacoes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `modulos`
--
ALTER TABLE `modulos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `notificacoes`
--
ALTER TABLE `notificacoes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `opcoes`
--
ALTER TABLE `opcoes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT de tabela `perguntas`
--
ALTER TABLE `perguntas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `resultados_quiz`
--
ALTER TABLE `resultados_quiz`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `utilizadores`
--
ALTER TABLE `utilizadores`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restrições para despejos de tabelas
--

--
-- Limitadores para a tabela `certificados`
--
ALTER TABLE `certificados`
  ADD CONSTRAINT `certificados_ibfk_1` FOREIGN KEY (`utilizador_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `certificados_ibfk_2` FOREIGN KEY (`formacao_id`) REFERENCES `formacoes` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `conteudos`
--
ALTER TABLE `conteudos`
  ADD CONSTRAINT `conteudos_ibfk_1` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `modulos`
--
ALTER TABLE `modulos`
  ADD CONSTRAINT `modulos_ibfk_1` FOREIGN KEY (`formacao_id`) REFERENCES `formacoes` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `modulos_vistos`
--
ALTER TABLE `modulos_vistos`
  ADD CONSTRAINT `modulos_vistos_ibfk_1` FOREIGN KEY (`utilizador_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `modulos_vistos_ibfk_2` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `notificacoes`
--
ALTER TABLE `notificacoes`
  ADD CONSTRAINT `notificacoes_ibfk_1` FOREIGN KEY (`utilizador_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `opcoes`
--
ALTER TABLE `opcoes`
  ADD CONSTRAINT `opcoes_ibfk_1` FOREIGN KEY (`pergunta_id`) REFERENCES `perguntas` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `perguntas`
--
ALTER TABLE `perguntas`
  ADD CONSTRAINT `perguntas_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `progresso`
--
ALTER TABLE `progresso`
  ADD CONSTRAINT `progresso_ibfk_1` FOREIGN KEY (`utilizador_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `progresso_ibfk_2` FOREIGN KEY (`formacao_id`) REFERENCES `formacoes` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `quizzes`
--
ALTER TABLE `quizzes`
  ADD CONSTRAINT `quizzes_ibfk_1` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `resultados_quiz`
--
ALTER TABLE `resultados_quiz`
  ADD CONSTRAINT `resultados_quiz_ibfk_1` FOREIGN KEY (`utilizador_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `resultados_quiz_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
