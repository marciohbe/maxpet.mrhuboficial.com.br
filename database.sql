-- ============================================================
-- MaxPet — Portal de Ofertas Pet Shopee Brasil
-- database.sql
-- MySQL 8.0+ / MariaDB 10.4+ | InnoDB | utf8mb4
-- Hospedagem: HostGator Plano M (cPanel / phpMyAdmin)
--
-- COMO USAR:
-- 1. No cPanel, crie o banco e o usuário MySQL.
-- 2. No phpMyAdmin, importe este arquivo.
-- 3. Ajuste o nome do banco em config/config.php
--    para o nome criado no cPanel (ex: usuario_maxpet).
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

CREATE DATABASE IF NOT EXISTS `maxpet_db`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `maxpet_db`;

-- ============================================================
-- 1. categorias
-- ============================================================
CREATE TABLE IF NOT EXISTS `categorias` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `descricao_seo` VARCHAR(255) NOT NULL,
  `texto_guia_geo` TEXT NOT NULL COMMENT 'Texto-guia rico para SEO/GEO, respondendo dúvidas reais de tutores',
  `keywords_api` JSON NOT NULL COMMENT 'Palavras-chave usadas pelo cron na Shopee Affiliate API',
  `ordem` INT UNSIGNED NOT NULL DEFAULT 0,
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categorias_slug` (`slug`),
  KEY `idx_categorias_ativo_ordem` (`ativo`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. lojas
-- ============================================================
CREATE TABLE IF NOT EXISTS `lojas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id_shopee` BIGINT UNSIGNED NOT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL,
  `avaliacao` DECIMAL(3,2) NULL DEFAULT NULL COMMENT '0.00 a 5.00',
  `total_ofertas` INT UNSIGNED NOT NULL DEFAULT 0,
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_lojas_shop_id` (`shop_id_shopee`),
  UNIQUE KEY `uk_lojas_slug` (`slug`),
  KEY `idx_lojas_avaliacao` (`avaliacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. produtos
-- ============================================================
CREATE TABLE IF NOT EXISTS `produtos` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id_shopee` BIGINT UNSIGNED NOT NULL,
  `categoria_id` INT UNSIGNED NOT NULL,
  `loja_id` INT UNSIGNED NULL DEFAULT NULL,
  `titulo` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(65) NOT NULL COMMENT 'Máx. 65 caracteres, sem acentos, conforme especificação',
  `preco_atual` DECIMAL(10,2) NOT NULL,
  `preco_original` DECIMAL(10,2) NULL DEFAULT NULL,
  `desconto_percentual` TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '0 a 100',
  `avaliacao` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  `vendas` INT UNSIGNED NOT NULL DEFAULT 0,
  `imagem_url` VARCHAR(500) NULL DEFAULT NULL,
  `link_afiliado` VARCHAR(1000) NOT NULL,
  `especificacoes_json` JSON NULL DEFAULT NULL,
  `resumo_geo` TEXT NULL DEFAULT NULL COMMENT 'Resumo Objetivo da Oferta — bullets para extração por LLMs',
  `tipo_pet` ENUM('cao','gato','pequenos','todos') NOT NULL DEFAULT 'todos' COMMENT 'Filtro da Home: Cães / Gatos',
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `ultima_verificacao` DATETIME NULL DEFAULT NULL,
  `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_produtos_item_id` (`item_id_shopee`),
  UNIQUE KEY `uk_produtos_slug` (`slug`),
  KEY `idx_produtos_categoria_ativo_preco` (`categoria_id`, `ativo`, `preco_atual`),
  KEY `idx_produtos_ativo_avaliacao_vendas` (`ativo`, `avaliacao`, `vendas`),
  KEY `idx_produtos_loja_ativo` (`loja_id`, `ativo`),
  KEY `idx_produtos_tipo_pet_ativo` (`tipo_pet`, `ativo`),
  KEY `idx_produtos_desconto` (`desconto_percentual`),
  KEY `idx_produtos_ultima_verificacao` (`ultima_verificacao`),
  KEY `idx_produtos_atualizado` (`atualizado_em`),
  FULLTEXT KEY `ft_produtos_titulo` (`titulo`),
  CONSTRAINT `fk_produtos_categoria`
    FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_produtos_loja`
    FOREIGN KEY (`loja_id`) REFERENCES `lojas` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. historico_precos
-- ============================================================
CREATE TABLE IF NOT EXISTS `historico_precos` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produto_id` BIGINT UNSIGNED NOT NULL,
  `preco` DECIMAL(10,2) NOT NULL,
  `coletado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_historico_produto_data` (`produto_id`, `coletado_em`),
  CONSTRAINT `fk_historico_produto`
    FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. cron_logs
-- ============================================================
CREATE TABLE IF NOT EXISTS `cron_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `data_execucao` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `produtos_novos` INT UNSIGNED NOT NULL DEFAULT 0,
  `produtos_atualizados` INT UNSIGNED NOT NULL DEFAULT 0,
  `produtos_inativados` INT UNSIGNED NOT NULL DEFAULT 0,
  `erros` TEXT NULL DEFAULT NULL,
  `tempo_execucao` DECIMAL(8,2) NULL DEFAULT NULL COMMENT 'Tempo em segundos',
  `status` ENUM('sucesso','parcial','erro') NOT NULL DEFAULT 'sucesso',
  PRIMARY KEY (`id`),
  KEY `idx_cron_data` (`data_execucao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED: 5 categorias obrigatórias do nicho pet
-- ============================================================
INSERT INTO `categorias` (`id`, `nome`, `slug`, `descricao_seo`, `texto_guia_geo`, `keywords_api`, `ordem`, `ativo`) VALUES
(1, 'Alimentação e Petiscos', 'alimentacao-e-petiscos',
 'Ração para cães e gatos, sachê, petiscos e suplementos em oferta na Shopee Brasil. Preço verificado diariamente, avaliação 4,5+ e desconto real. Confira!',
 'Guia MaxPet — Alimentação e Petiscos: como escolher ração seca para cães e gatos, quando vale a pena o sachê úmido, qual petisco natural é seguro e como ler o rótulo. Priorize rações com proteína animal como primeiro ingrediente, evite corantes em excesso e ajuste a porção por peso e idade. Petiscos devem ser no máximo 10% das calorias diárias. Suplementos e vitaminas só devem ser usados com orientação veterinária. Aqui você compara ofertas verificadas diariamente na Shopee, com avaliação mínima de 4,5 e histórico de preço.',
 '["ração cachorro", "ração gato", "ração seca cachorro", "ração seca gato", "sachê gato", "sachê cachorro", "petisco natural cachorro", "bifinho cachorro", "ossinho cachorro", "suplemento pet", "vitamina pet"]',
 1, 1),

(2, 'Higiene e Cuidados', 'higiene-e-cuidados',
 'Tapete higiênico, areia sanitária, shampoo pet e higiene para cães e gatos em oferta na Shopee. Preço monitorado, avaliação 4,5+ e desconto real. Confira!',
 'Guia MaxPet — Higiene e Cuidados: como escolher tapete higiênico por tamanho e absorção, qual areia sanitária funciona melhor — sílica, madeira ou granulada — e com que frequência trocar a caixa de areia. Shampoo pet tem pH diferente do humano e não deve ser substituído. Escove pelos e dentes com frequência, corte as unhas com cuidado para não atingir o sabugo e use eliminador de odores enzimático em tapetes e sofás. Compare ofertas de higiene pet verificadas na Shopee.',
 '["tapete higiênico cachorro", "areia sanitária gato", "areia sílica gato", "caixa de areia gato", "shampoo pet", "condicionador pet", "escova tira pelos", "cortador unha pet", "escova dentes pet", "eliminador odores pet"]',
 2, 1),

(3, 'Saúde e Bem-Estar', 'saude-e-bem-estar',
 'Antipulgas, vermífugo e coleira antipulgas para cães e gatos em oferta na Shopee Brasil. Preço verificado diariamente e avaliação 4,5+. Confira!',
 'Guia MaxPet — Saúde e Bem-Estar: antipulgas e carrapatos devem ser aplicados na frequência indicada na bula e por peso do animal. Vermífugo segue protocolo veterinário, não é só quando há sintoma. Coleira antipulgas é uma opção prática para manutenção, mas não substitui tratamento em infestação. Colar elizabetano protege pós-operatório e feridas. Florais e calmantes podem ajudar em ansiedade e fogos, sempre com orientação profissional. As ofertas desta categoria são curadas e verificadas diariamente na Shopee.',
 '["antipulgas cachorro", "antipulgas gato", "vermífugo cachorro", "vermífugo gato", "coleira antipulgas", "colar elizabetano", "protetor patas cachorro", "floral calmante pet"]',
 3, 1),

(4, 'Conforto, Camas e Passeio', 'camas-e-passeio',
 'Cama para cachorro e gato, arranhador, coleira, guia e bebedouro fonte em oferta na Shopee. Preço verificado e desconto real para seu pet. Confira!',
 'Guia MaxPet — Conforto, Camas e Passeio: escolha a cama pelo tamanho do pet deitado, não só pelo peso. Gatos preferem tocas e locais altos; arranhador protege móveis e ajuda no desgaste das unhas. Para passeio, peitoral antipuxão distribui melhor a força que a coleira no pescoço. Caixa e bolsa de transporte devem permitir que o pet fique em pé e se vire. Bebedouro fonte estimula hidratação, principalmente em gatos. Comedouro lento ajuda cães que comem rápido demais. Compare preços e avaliações antes de comprar.',
 '["cama cachorro", "cama gato", "toca gato", "arranhador gato", "coleira cachorro", "guia cachorro", "peitoral antipuxão", "caixa transporte pet", "bolsa transporte pet", "bebedouro fonte gato", "comedouro lento cachorro", "roupinha pet"]',
 4, 1),

(5, 'Brinquedos e Enriquecimento', 'brinquedos-pet',
 'Mordedores, bolinhas interativas, catnip e brinquedos para cães e gatos em oferta na Shopee. Preço monitorado diariamente e avaliação 4,5+. Confira!',
 'Guia MaxPet — Brinquedos e Enriquecimento: mordedores resistentes são ideais para cães que destroem tudo; supervisione o uso e troque quando houver pedaços soltos. Bolinhas interativas e brinquedos recheáveis estimulam o faro e gastam energia mental. Para gatos, varinha com penas simula caça e catnip pode aumentar o interesse, mas nem todos os gatos respondem. Túnel e pelúcia pet complementam o enriquecimento ambiental. Escolha o brinquedo pelo porte e pela força da mordida do seu pet.',
 '["mordedor cachorro resistente", "bolinha interativa pet", "brinquedo recheável cachorro", "varinha penas gato", "catnip erva gato", "túnel gato", "pelúcia pet"]',
 5, 1)
ON DUPLICATE KEY UPDATE
  `nome` = VALUES(`nome`),
  `descricao_seo` = VALUES(`descricao_seo`),
  `texto_guia_geo` = VALUES(`texto_guia_geo`),
  `keywords_api` = VALUES(`keywords_api`);

-- Fim do database.sql
