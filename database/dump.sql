-- =====================================================================
-- SysGuard - dump completo do banco de dados
-- Estrutura + dados ficticios de demonstracao (seed)
-- Banco: chamados_db
--
-- Como importar:
--   mysql -h 127.0.0.1 -u root -p < database/dump.sql
--   No phpMyAdmin: aba "Importar" -> selecione este arquivo.
--
-- Contas de demonstracao (senhas no README.md):
--   Administrador: roberto.admin@example.com
--   Funcionario:   carlos@example.com
--   Funcionaria:   mariana@example.com
--
-- Observacao: este arquivo NAO contem credenciais reais nem o .env.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `chamados_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE `chamados_db`;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `entity` varchar(50) DEFAULT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `details` varchar(255) DEFAULT NULL,
  `ip` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_logs_created` (`created_at`),
  KEY `idx_audit_logs_user` (`user_id`),
  KEY `idx_audit_logs_action` (`action`),
  CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_email_ip_time` (`email`,`ip`,`attempted_at`),
  KEY `idx_login_attempts_ip_time` (`ip`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `ticket_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ticket_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ticket_comments_ticket_created` (`ticket_id`,`created_at`),
  KEY `idx_ticket_comments_user` (`user_id`),
  CONSTRAINT `fk_ticket_comments_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ticket_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_ticket_comments_body` CHECK (char_length(trim(`body`)) >= 1)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `ticket_comments` WRITE;
/*!40000 ALTER TABLE `ticket_comments` DISABLE KEYS */;
INSERT INTO `ticket_comments` VALUES (1,2,1,'Identificamos a instabilidade no switch do andar e estamos validando a configuração do ponto de rede. O setor de vendas permanece priorizado.','2026-11-27 00:46:56'),(2,2,2,'O acesso voltou por alguns minutos no fim da tarde, mas caiu novamente. As quatro estações continuam afetadas.','2026-11-28 00:46:56'),(3,5,3,'O gestor do setor de compras já enviou a aprovação de acesso por e-mail para a equipe de infraestrutura.','2026-11-28 00:46:56'),(4,5,1,'Permissão concedida e validada com a usuária. O acesso à pasta compartilhada foi restabelecido.','2026-11-29 00:46:56');
/*!40000 ALTER TABLE `ticket_comments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `titulo` varchar(120) NOT NULL,
  `descricao` text NOT NULL,
  `categoria` enum('hardware','software','rede','outros') NOT NULL,
  `prioridade` enum('baixa','media','alta') NOT NULL,
  `status` enum('pendente','em_atendimento','resolvido') NOT NULL DEFAULT 'pendente',
  `resposta` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tickets_user_status` (`user_id`,`status`),
  KEY `idx_tickets_status_created` (`status`,`created_at`),
  KEY `idx_tickets_created` (`created_at`),
  CONSTRAINT `fk_tickets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_tickets_titulo` CHECK (char_length(trim(`titulo`)) >= 5),
  CONSTRAINT `chk_tickets_descricao` CHECK (char_length(trim(`descricao`)) >= 10)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `tickets` WRITE;
/*!40000 ALTER TABLE `tickets` DISABLE KEYS */;
INSERT INTO `tickets` VALUES (1,2,'Impressora do financeiro indisponível','A impressora do setor financeiro não responde desde o início da manhã. Já reiniciei o equipamento e verifiquei o cabo de rede, mas os trabalhos ficam presos na fila.','hardware','alta','pendente',NULL,'2026-11-29 00:46:56','2026-11-29 00:46:56'),(2,2,'Falha de conexão no setor','O acesso à internet cai de forma intermitente no setor de vendas. O problema afeta pelo menos quatro estações e começou após a manutenção elétrica.','rede','media','em_atendimento','Estamos verificando o switch do andar e a configuração do ponto de rede. Previsão de retorno ainda hoje.','2026-11-26 00:46:56','2026-11-26 00:46:56'),(3,2,'Instalação do software de relatórios','Preciso do software de relatórios instalado na estação de trabalho para consolidar os indicadores mensais do setor.','software','baixa','resolvido','Software instalado, licença validada e atalho criado na área de trabalho.','2026-11-19 00:46:56','2026-11-19 00:46:56'),(4,3,'Computador lento ao abrir planilhas','O computador está muito lento ao abrir planilhas grandes. O disco permanece em uso elevado por vários minutos e o sistema travou duas vezes.','hardware','media','pendente',NULL,'2026-11-30 00:46:56','2026-11-30 00:46:56'),(5,3,'Acesso à pasta compartilhada','Não consigo acessar a pasta compartilhada do setor de compras. A mensagem exibida informa que a permissão foi negada.','rede','alta','em_atendimento','Permissão em análise com a infraestrutura. O acesso deverá ser liberado após a validação do gestor.','2026-11-27 00:46:56','2026-11-27 00:46:56'),(6,3,'Erro no sistema de ponto','O sistema de ponto não registra a saída desde ontem. A página apresenta erro ao salvar o horário e a inconsistência aparece no espelho de ponto.','software','media','resolvido','Base de dados do ponto corrigida e registros inconsistentes reprocessados.','2026-11-21 00:46:56','2026-11-21 00:46:56');
/*!40000 ALTER TABLE `tickets` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `perfil` enum('funcionario','administrador') NOT NULL DEFAULT 'funcionario',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_perfil` (`perfil`),
  KEY `idx_users_active` (`active`),
  CONSTRAINT `chk_users_nome` CHECK (char_length(trim(`nome`)) >= 3),
  CONSTRAINT `chk_users_email` CHECK (char_length(`email`) <= 190),
  CONSTRAINT `chk_users_active` CHECK (`active` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Roberto Administrador','roberto.admin@example.com','$2y$10$Didzr4WceJltXbPGZptqaOkCSIiJFZJrH0kwzjqgbXlYu0plin6Sm','administrador',1,'2026-12-01 00:46:56'),(2,'Carlos Ferreira','carlos@example.com','$2y$10$mlT8YMvcb7Ry/vIrjiF7L.IviZwXx7p1tWx66lL.VFiUT3pU2Mz4C','funcionario',1,'2026-12-01 00:46:56'),(3,'Mariana Souza','mariana@example.com','$2y$10$lZSg0d/v9VeZK86JrN8I3uG3CuSjFE44lOD0V/PzyOFZEPoAY/hfG','funcionario',1,'2026-12-01 00:46:56');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

