-- Veltro Commerce - Database Schema (MySQL 8+ / MariaDB 10.4+)
-- Clean open-source schema without proprietary or personal data.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `veltro_commerce`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `veltro_commerce`;

CREATE TABLE IF NOT EXISTS `administradores` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `senha_hash` varchar(255) NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categorias` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categoria_nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `produtos` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `nome` varchar(200) NOT NULL,
  `descricao` text DEFAULT NULL,
  `categoria_id` int(10) UNSIGNED DEFAULT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `preco_venda` decimal(12,2) NOT NULL DEFAULT 0.00,
  `preco_custo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estoque` decimal(12,3) NOT NULL DEFAULT 0.000,
  `estoque_reservado` decimal(12,3) NOT NULL DEFAULT 0.000,
  `estoque_minimo` decimal(12,3) NOT NULL DEFAULT 0.000,
  `unidade` varchar(10) NOT NULL DEFAULT 'UN',
  `imagem` varchar(255) DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_produto_codigo` (`codigo`),
  KEY `idx_produto_categoria` (`categoria_id`),
  CONSTRAINT `fk_produto_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `produto_especificacoes` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `produto_id` int(10) UNSIGNED NOT NULL,
  `caracteristica` varchar(120) NOT NULL,
  `valor` varchar(500) NOT NULL,
  `ordem` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_produto_ordem` (`produto_id`, `ordem`),
  CONSTRAINT `fk_especificacao_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clientes` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tipo_pessoa` enum('PF','PJ') NOT NULL,
  `nome` varchar(200) NOT NULL,
  `documento` varchar(14) NOT NULL,
  `email` varchar(190) NOT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `senha_hash` varchar(255) NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cliente_documento` (`documento`),
  UNIQUE KEY `uq_cliente_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pedidos_online` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `protocolo` varchar(64) NOT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `nome_cliente` varchar(150) NOT NULL,
  `tipo_pessoa` enum('PF','PJ') NOT NULL,
  `documento` varchar(14) NOT NULL,
  `email` varchar(190) NOT NULL,
  `telefone` varchar(20) NOT NULL,
  `modalidade_entrega` varchar(30) NOT NULL DEFAULT 'RETIRADA',
  `modalidade_pagamento` varchar(30) NOT NULL DEFAULT 'NA_RETIRADA',
  `situacao` enum('AGUARDANDO_PAGAMENTO','PAGO','CANCELADO','CONCLUIDO') NOT NULL DEFAULT 'AGUARDANDO_PAGAMENTO',
  `subtotal` decimal(12,2) NOT NULL,
  `frete` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL,
  `observacao` varchar(500) DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pedido_protocolo` (`protocolo`),
  KEY `idx_pedido_cliente` (`cliente_id`),
  CONSTRAINT `fk_pedido_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pedido_online_itens` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pedido_id` bigint(20) UNSIGNED NOT NULL,
  `produto_id` int(10) UNSIGNED NOT NULL,
  `sku` varchar(50) NOT NULL,
  `nome_produto` varchar(200) NOT NULL,
  `quantidade` decimal(12,3) NOT NULL,
  `preco_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_item_pedido` (`pedido_id`),
  KEY `idx_item_produto` (`produto_id`),
  CONSTRAINT `fk_item_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos_online` (`id`),
  CONSTRAINT `fk_item_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendas` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `administrador_id` int(10) UNSIGNED NOT NULL,
  `origem` varchar(20) NOT NULL DEFAULT 'BALCAO',
  `forma_pagamento` enum('DINHEIRO','PIX','CARTAO','OUTRO') NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `observacao` varchar(255) DEFAULT NULL,
  `criada_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_venda_admin` (`administrador_id`),
  CONSTRAINT `fk_venda_admin` FOREIGN KEY (`administrador_id`) REFERENCES `administradores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `venda_itens` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `venda_id` bigint(20) UNSIGNED NOT NULL,
  `produto_id` int(10) UNSIGNED NOT NULL,
  `sku` varchar(50) NOT NULL,
  `descricao` varchar(200) NOT NULL,
  `quantidade` decimal(12,3) NOT NULL,
  `preco_unitario` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_venda_item_venda` (`venda_id`),
  KEY `idx_venda_item_produto` (`produto_id`),
  CONSTRAINT `fk_venda_item_venda` FOREIGN KEY (`venda_id`) REFERENCES `vendas` (`id`),
  CONSTRAINT `fk_venda_item_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `movimentacoes_estoque` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `produto_id` int(10) UNSIGNED NOT NULL,
  `tipo` enum('ENTRADA','SAIDA','AJUSTE') NOT NULL,
  `quantidade_anterior` decimal(12,3) NOT NULL,
  `quantidade_movimentada` decimal(12,3) NOT NULL,
  `quantidade_final` decimal(12,3) NOT NULL,
  `origem` varchar(30) NOT NULL,
  `referencia` varchar(100) DEFAULT NULL,
  `observacao` text DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_mov_produto_data` (`produto_id`, `criado_em`),
  CONSTRAINT `fk_mov_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
