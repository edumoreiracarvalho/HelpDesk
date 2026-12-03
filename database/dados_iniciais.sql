-- ============================================================
-- HelpDesk - Dados iniciais
-- Execute DEPOIS de importar database/estrutura.sql
-- ============================================================

SET NAMES utf8mb4;

-- Perfis de acesso
INSERT INTO `perfis` (`id`, `nome`) VALUES
(1, 'Funcionário'),
(2, 'Equipe de TI');

-- Setores
INSERT INTO `setores` (`id`, `nome`) VALUES
(1, 'TI'),
(2, 'RH'),
(3, 'Financeiro'),
(4, 'Oftalmo'),
(5, 'Nutrição'),
(6, 'Solar'),
(7, 'Reabilitação Física'),
(8, 'Auditiva'),
(9, 'Visual'),
(10, 'Ambulatório'),
(11, 'SAME'),
(12, 'Convênio'),
(13, 'Auditoria');

-- Usuários FICTÍCIOS apenas para demonstração
-- Senha de ambos: Teste@123
-- (altere ou remova estes usuários em qualquer uso real)
INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `perfil_id`, `setor_id`, `ativo`) VALUES
(1, 'Usuário TI Teste', 'ti.teste@example.com', '$2y$10$OllCQneDt17xANv/VVRfDeheRaxAi4HSF31DLBYOcYlne.QuXYFxK', 2, 1, 1),
(2, 'Funcionário Teste', 'funcionario.teste@example.com', '$2y$10$OllCQneDt17xANv/VVRfDeheRaxAi4HSF31DLBYOcYlne.QuXYFxK', 1, 2, 1);
