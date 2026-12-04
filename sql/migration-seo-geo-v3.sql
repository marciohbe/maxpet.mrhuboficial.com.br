-- ============================================================
-- MaxPet — Migração SEO, GEO, Clusters, Keywords & Editorial (v3)
-- Idempotente: segura para executar múltiplas vezes em MySQL 8+ / MariaDB 10.4+
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `seo_clusters` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `primary_keyword` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `priority` TINYINT UNSIGNED NOT NULL DEFAULT 50,
  `parent_id` INT UNSIGNED NULL DEFAULT NULL,
  `status` ENUM('active','inactive','planned') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_seo_clusters_slug` (`slug`),
  KEY `idx_seo_clusters_parent` (`parent_id`),
  KEY `idx_seo_clusters_status_prio` (`status`, `priority`),
  CONSTRAINT `fk_seo_clusters_parent`
    FOREIGN KEY (`parent_id`) REFERENCES `seo_clusters` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seo_keywords` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `keyword` VARCHAR(180) NOT NULL,
  `normalized_keyword` VARCHAR(180) NOT NULL,
  `cluster_id` INT UNSIGNED NULL DEFAULT NULL,
  `search_intent` ENUM('informational','commercial','transactional','navigational') NOT NULL DEFAULT 'commercial',
  `search_volume` INT UNSIGNED NULL DEFAULT NULL,
  `keyword_difficulty` DECIMAL(5,2) NULL DEFAULT NULL,
  `cpc` DECIMAL(8,2) NULL DEFAULT NULL,
  `metric_source` VARCHAR(60) NULL DEFAULT NULL,
  `metrics_updated_at` DATETIME NULL DEFAULT NULL,
  `commercial_priority` TINYINT UNSIGNED NOT NULL DEFAULT 50,
  `target_url` VARCHAR(255) NULL DEFAULT NULL,
  `status` ENUM('active','draft','paused','archived') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_seo_keywords_norm` (`normalized_keyword`),
  KEY `idx_seo_keywords_cluster` (`cluster_id`),
  KEY `idx_seo_keywords_intent_prio` (`search_intent`, `commercial_priority`),
  KEY `idx_seo_keywords_status` (`status`),
  CONSTRAINT `fk_seo_keywords_cluster`
    FOREIGN KEY (`cluster_id`) REFERENCES `seo_clusters` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seo_page_keywords` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `page_type` ENUM('home','categoria','subcategoria','produto','conteudo','loja') NOT NULL,
  `entity_id` BIGINT UNSIGNED NOT NULL,
  `keyword_id` INT UNSIGNED NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `relevance_score` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_seo_page_kw` (`page_type`, `entity_id`, `keyword_id`),
  KEY `idx_seo_pk_kw` (`keyword_id`),
  KEY `idx_seo_pk_entity` (`page_type`, `entity_id`),
  CONSTRAINT `fk_seo_pk_keyword`
    FOREIGN KEY (`keyword_id`) REFERENCES `seo_keywords` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seo_metadata` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `page_type` VARCHAR(40) NOT NULL,
  `entity_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `meta_title` VARCHAR(120) NULL DEFAULT NULL,
  `meta_description` VARCHAR(255) NULL DEFAULT NULL,
  `h1` VARCHAR(180) NULL DEFAULT NULL,
  `canonical_url` VARCHAR(255) NULL DEFAULT NULL,
  `robots` VARCHAR(60) NOT NULL DEFAULT 'index, follow',
  `content_intro` TEXT NULL DEFAULT NULL,
  `structured_data` JSON NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_seo_meta_entity` (`page_type`, `entity_id`),
  KEY `idx_seo_meta_title` (`meta_title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subcategorias` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `categoria_id` INT UNSIGNED NULL DEFAULT NULL,
  `cluster_id` INT UNSIGNED NULL DEFAULT NULL,
  `tipo_pet` ENUM('cao','gato','aves','aquarismo','roedores','todos') NOT NULL DEFAULT 'todos',
  `nome` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `parent_slug` VARCHAR(60) NULL DEFAULT NULL,
  `url_path` VARCHAR(150) NOT NULL,
  `meta_title` VARCHAR(120) NOT NULL,
  `meta_description` VARCHAR(255) NOT NULL,
  `h1` VARCHAR(160) NOT NULL,
  `intro_texto` TEXT NOT NULL,
  `guia_resumo` TEXT NOT NULL,
  `faq_json` JSON NULL DEFAULT NULL,
  `keywords_json` JSON NULL DEFAULT NULL,
  `min_produtos_index` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `ordem` INT UNSIGNED NOT NULL DEFAULT 0,
  `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_subcat_url` (`url_path`),
  KEY `idx_subcat_parent_slug` (`parent_slug`, `slug`),
  KEY `idx_subcat_tipo_ativo` (`tipo_pet`, `ativo`),
  CONSTRAINT `fk_subcat_cat`
    FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_subcat_cluster`
    FOREIGN KEY (`cluster_id`) REFERENCES `seo_clusters` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `conteudos_editoriais` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tipo` ENUM('guia','comparativo','artigo') NOT NULL DEFAULT 'guia',
  `titulo` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `meta_title` VARCHAR(120) NOT NULL,
  `meta_description` VARCHAR(255) NOT NULL,
  `keyword_principal` VARCHAR(150) NOT NULL,
  `keywords_secundarias_json` JSON NULL DEFAULT NULL,
  `intencao_busca` VARCHAR(40) NOT NULL DEFAULT 'commercial',
  `cluster_id` INT UNSIGNED NULL DEFAULT NULL,
  `categoria_id` INT UNSIGNED NULL DEFAULT NULL,
  `subcategoria_slug` VARCHAR(100) NULL DEFAULT NULL,
  `resumo_direto` TEXT NOT NULL,
  `conteudo_html` MEDIUMTEXT NOT NULL,
  `tabela_comparativa_json` JSON NULL DEFAULT NULL,
  `faq_json` JSON NULL DEFAULT NULL,
  `fontes_json` JSON NULL DEFAULT NULL,
  `entidades_json` JSON NULL DEFAULT NULL,
  `autor_nome` VARCHAR(100) NOT NULL DEFAULT 'Equipe Editorial MaxPet',
  `autor_cargo` VARCHAR(120) NOT NULL DEFAULT 'Curadoria de Ofertas e Produtos Pet',
  `status` ENUM('publicado','rascunho','pendente') NOT NULL DEFAULT 'pendente',
  `publicado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_editorial_slug` (`slug`),
  KEY `idx_editorial_tipo_status` (`tipo`, `status`),
  KEY `idx_editorial_cluster` (`cluster_id`),
  CONSTRAINT `fk_editorial_cluster`
    FOREIGN KEY (`cluster_id`) REFERENCES `seo_clusters` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seo_config` (
  `chave` VARCHAR(80) NOT NULL,
  `valor` TEXT NOT NULL,
  `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tracking_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_name` VARCHAR(40) NOT NULL,
  `produto_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `categoria_id` INT UNSIGNED NULL DEFAULT NULL,
  `conteudo_id` INT UNSIGNED NULL DEFAULT NULL,
  `price_bucket` VARCHAR(30) NULL DEFAULT NULL,
  `comissao_extra` TINYINT(1) NOT NULL DEFAULT 0,
  `page_path` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_track_event_date` (`event_name`, `created_at`),
  KEY `idx_track_prod` (`produto_id`, `event_name`),
  KEY `idx_track_cat` (`categoria_id`, `event_name`),
  KEY `idx_track_cont` (`conteudo_id`, `event_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `seo_config` (`chave`, `valor`) VALUES
  ('weight_relevance', '40'),
  ('weight_quality', '20'),
  ('weight_commission', '20'),
  ('weight_popularity', '10'),
  ('weight_freshness', '10'),
  ('min_products_index', '3'),
  ('sitemap_max_per_shard', '5000')
ON DUPLICATE KEY UPDATE `valor` = VALUES(`valor`);
