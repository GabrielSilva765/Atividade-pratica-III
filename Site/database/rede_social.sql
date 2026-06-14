-- --------------------------------------------------------
-- Servidor:                     127.0.0.1
-- Versão do servidor:           8.4.3 - MySQL Community Server - GPL
-- OS do Servidor:               Win64
-- HeidiSQL Versão:              12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Copiando dados para a tabela rede_social.curtidas: ~3 rows (aproximadamente)
INSERT INTO `curtidas` (`id`, `usuario_id`, `post_id`) VALUES
	(2, 1, 1),
	(6, 1, 2),
	(11, 2, 2),
	(12, 2, 1),
	(13, 2, 4),
	(14, 2, 3),
	(15, 2, 5),
	(17, 3, 6),
	(18, 1, 6);

-- Copiando dados para a tabela rede_social.posts: ~3 rows (aproximadamente)
INSERT INTO `posts` (`id`, `usuario_id`, `conteudo`, `midia`, `tipo_midia`, `created_at`) VALUES
	(1, 1, 'Pão é bom', NULL, NULL, '2026-06-12 12:34:30'),
	(2, 1, 'Imagem', NULL, NULL, '2026-06-12 12:46:24'),
	(3, 1, 'a', NULL, NULL, '2026-06-12 12:53:25'),
	(4, 2, 'Oi', NULL, NULL, '2026-06-13 14:58:48'),
	(5, 2, 'Gosto de pão', NULL, NULL, '2026-06-13 15:36:02'),
	(6, 2, 'a', NULL, NULL, '2026-06-13 15:36:20');

-- Copiando dados para a tabela rede_social.seguidores: ~0 rows (aproximadamente)
INSERT INTO `seguidores` (`id`, `seguidor_id`, `seguindo_id`) VALUES
	(3, 2, 1),
	(4, 3, 2),
	(5, 3, 1),
	(6, 1, 3);

-- Copiando dados para a tabela rede_social.usuarios: ~3 rows (aproximadamente)
INSERT INTO `usuarios` (`id`, `nome`, `username`, `email`, `senha`, `data_nascimento`, `genero`, `foto`, `created_at`) VALUES
	(1, 'Gabriel', 'Clavo', 'Gb123@gmail.com', '$2y$10$ZNyYWZi5yA7x92O/dKr5z.9.TZi4W6./UMnpqVeZKrq21isO5plgO', '2006-06-12', 'Masculino', 'padrao.png', '2026-06-11 22:52:21'),
	(2, 'Sara', 'Sarinha', 'Sa123@gmail.com', '$2y$10$lx.hvJSBuVahpX0r9Iek.u.0vcVFy0WlGs6KUJzlheYh/SjQ.vgo2', '2005-06-15', 'Feminino', 'padrao.png', '2026-06-13 14:58:12'),
	(3, 'Sofia', 'SOS', 'So@email.com', '$2y$10$okSJzByF.o9a3uxs2OS15.XpuWSlFP7ExurlaIT/5VJCyomypqNBG', '2026-06-17', 'Feminino', 'padrao.png', '2026-06-13 20:29:38');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
