<?php
/**
 * MaxPet — tools/migrate_seo_v3.php
 * Aplica a migração idempotente de SEO/GEO/Editorial (v3) e popula
 * clusters, palavras-chave, subcategorias e backlog editorial.
 *
 * Uso CLI:
 *   php tools/migrate_seo_v3.php --token=SEU_TOKEN
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Execute via CLI.\n");
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/seo_seed_data.php';

$opts = getopt('', ['token:']);
$token = $opts['token'] ?? '';
if (!hash_equals((string) CRON_TOKEN, (string) $token)) {
    fwrite(STDERR, "Token inválido. Use --token=SEU_TOKEN\n");
    exit(1);
}

$pdo = getPDO();

// 1. Executa DDL de migration-seo-geo-v3.sql
$sqlFile = __DIR__ . '/../sql/migration-seo-geo-v3.sql';
$rawSql = file_get_contents($sqlFile);
if ($rawSql === false) {
    throw new RuntimeException('Falha ao ler sql/migration-seo-geo-v3.sql');
}
$lines = array_filter(preg_split('/\R/', $rawSql) ?: [], fn($l) => !str_starts_with(ltrim($l), '--'));
$stmts = array_filter(array_map('trim', preg_split('/;\s*(?:\R|$)/', implode("\n", $lines)) ?: []));
foreach ($stmts as $stmt) {
    if ($stmt !== '') {
        $pdo->exec($stmt);
    }
}
echo "Tabelas SEO/GEO criadas/verificadas.\n";

// 2. Evolução idempotente da tabela produtos
$existingCols = [];
foreach ($pdo->query("SHOW COLUMNS FROM produtos") as $col) {
    $existingCols[$col['Field']] = $col['Type'];
}

if (isset($existingCols['tipo_pet']) && !str_contains($existingCols['tipo_pet'], 'aquarismo')) {
    $pdo->exec("ALTER TABLE produtos MODIFY COLUMN tipo_pet ENUM('cao','gato','aves','aquarismo','roedores','pequenos','todos') NOT NULL DEFAULT 'todos'");
    echo "ENUM tipo_pet expandido.\n";
}

$alterCols = [
    'subcategoria_slug' => "ALTER TABLE produtos ADD COLUMN subcategoria_slug VARCHAR(100) NULL DEFAULT NULL AFTER categoria_id",
    'cluster_id' => "ALTER TABLE produtos ADD COLUMN cluster_id INT UNSIGNED NULL DEFAULT NULL AFTER subcategoria_slug",
    'marca' => "ALTER TABLE produtos ADD COLUMN marca VARCHAR(100) NULL DEFAULT NULL AFTER titulo",
    'keyword_principal' => "ALTER TABLE produtos ADD COLUMN keyword_principal VARCHAR(150) NULL DEFAULT NULL AFTER marca",
    'atributos_json' => "ALTER TABLE produtos ADD COLUMN atributos_json JSON NULL DEFAULT NULL AFTER especificacoes_json",
    'comissao_extra' => "ALTER TABLE produtos ADD COLUMN comissao_extra TINYINT(1) NOT NULL DEFAULT 0 AFTER vendas",
    'comissao_rate' => "ALTER TABLE produtos ADD COLUMN comissao_rate DECIMAL(6,4) NOT NULL DEFAULT 0.0000 AFTER comissao_extra",
    'comissao_extra_rate' => "ALTER TABLE produtos ADD COLUMN comissao_extra_rate DECIMAL(6,4) NOT NULL DEFAULT 0.0000 AFTER comissao_rate",
    'score_comercial' => "ALTER TABLE produtos ADD COLUMN score_comercial DECIMAL(6,4) NOT NULL DEFAULT 0.0000 AFTER comissao_extra_rate",
];
foreach ($alterCols as $colName => $ddl) {
    if (!isset($existingCols[$colName])) {
        $pdo->exec($ddl);
        echo "Coluna produtos.{$colName} adicionada.\n";
    }
}

$existingIdx = [];
foreach ($pdo->query("SHOW INDEX FROM produtos") as $idx) {
    $existingIdx[$idx['Key_name']] = true;
}
$alterIdx = [
    'idx_produtos_subcat_ativo' => "ALTER TABLE produtos ADD KEY idx_produtos_subcat_ativo (subcategoria_slug, ativo, score_comercial)",
    'idx_produtos_cluster_ativo' => "ALTER TABLE produtos ADD KEY idx_produtos_cluster_ativo (cluster_id, ativo, score_comercial)",
    'idx_produtos_extra_score' => "ALTER TABLE produtos ADD KEY idx_produtos_extra_score (ativo, comissao_extra, score_comercial)",
    'idx_produtos_marca' => "ALTER TABLE produtos ADD KEY idx_produtos_marca (marca)",
];
foreach ($alterIdx as $idxName => $ddl) {
    if (!isset($existingIdx[$idxName])) {
        $pdo->exec($ddl);
        echo "Índice produtos.{$idxName} criado.\n";
    }
}

// Sincroniza flags de comissão a partir de especificacoes_json existente
$pdo->exec("
    UPDATE produtos
    SET
      comissao_extra = IF(JSON_EXTRACT(especificacoes_json, '$.comissao_extra') = true, 1, 0),
      comissao_rate = COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(especificacoes_json, '$.comissao_rate')) AS DECIMAL(6,4)), 0.0000),
      comissao_extra_rate = COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(especificacoes_json, '$.comissao_extra_rate')) AS DECIMAL(6,4)), 0.0000)
    WHERE especificacoes_json IS NOT NULL AND comissao_rate = 0
");

// 3. Seed seo_clusters
$stCluster = $pdo->prepare("
    INSERT INTO seo_clusters (name, slug, primary_keyword, description, priority, status)
    VALUES (?, ?, ?, ?, ?, 'active')
    ON DUPLICATE KEY UPDATE name = VALUES(name), primary_keyword = VALUES(primary_keyword), description = VALUES(description), priority = VALUES(priority)
");
foreach (getSeoClustersSeed() as $c) {
    $stCluster->execute([$c['name'], $c['slug'], $c['primary_keyword'], $c['description'], $c['priority']]);
}

$clusterMap = [];
foreach ($pdo->query("SELECT id, slug FROM seo_clusters") as $row) {
    $clusterMap[$row['slug']] = (int) $row['id'];
}

// 4. Seed seo_keywords (métricas permanecem NULL quando não vêm de fonte externa)
$stKw = $pdo->prepare("
    INSERT INTO seo_keywords (keyword, normalized_keyword, cluster_id, search_intent, commercial_priority, target_url, status)
    VALUES (?, ?, ?, ?, ?, ?, 'active')
    ON DUPLICATE KEY UPDATE
      cluster_id = VALUES(cluster_id),
      search_intent = VALUES(search_intent),
      commercial_priority = VALUES(commercial_priority),
      target_url = VALUES(target_url)
");
foreach (getSeoKeywordsSeed() as [$kw, $cSlug, $intent, $prio, $url]) {
    $norm = mb_strtolower(trim(removerAcentos($kw)), 'UTF-8');
    $norm = preg_replace('/\s+/', ' ', $norm) ?? $norm;
    $cid = $clusterMap[$cSlug] ?? null;
    $stKw->execute([$kw, $norm, $cid, $intent, $prio, $url]);
}

// 5. Seed subcategorias / hubs
$stSub = $pdo->prepare("
    INSERT INTO subcategorias
      (categoria_id, cluster_id, tipo_pet, nome, slug, parent_slug, url_path, meta_title, meta_description, h1, intro_texto, guia_resumo, faq_json, keywords_json, ordem, ativo)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)
    ON DUPLICATE KEY UPDATE
      categoria_id = VALUES(categoria_id),
      cluster_id = VALUES(cluster_id),
      tipo_pet = VALUES(tipo_pet),
      nome = VALUES(nome),
      meta_title = VALUES(meta_title),
      meta_description = VALUES(meta_description),
      h1 = VALUES(h1),
      intro_texto = VALUES(intro_texto),
      guia_resumo = VALUES(guia_resumo),
      faq_json = VALUES(faq_json),
      keywords_json = VALUES(keywords_json),
      ordem = VALUES(ordem)
");
foreach (getSubcategoriasSeed() as $sub) {
    $cid = $clusterMap[$sub['cluster_slug']] ?? null;
    $stSub->execute([
        $sub['categoria_id'],
        $cid,
        $sub['tipo_pet'],
        $sub['nome'],
        $sub['slug'],
        $sub['parent_slug'],
        $sub['url_path'],
        $sub['meta_title'],
        $sub['meta_description'],
        $sub['h1'],
        $sub['intro_texto'],
        $sub['guia_resumo'],
        json_encode($sub['faq'], JSON_UNESCAPED_UNICODE),
        json_encode($sub['keywords'], JSON_UNESCAPED_UNICODE),
        $sub['ordem'],
    ]);
}

// 6. Seed conteudos_editoriais (preserva publicados caso editados manualmente; insere novos)
$stEd = $pdo->prepare("
    INSERT INTO conteudos_editoriais
      (tipo, titulo, slug, meta_title, meta_description, keyword_principal, keywords_secundarias_json, intencao_busca,
       cluster_id, categoria_id, subcategoria_slug, resumo_direto, conteudo_html, tabela_comparativa_json, faq_json,
       fontes_json, entidades_json, status, publicado_em, atualizado_em)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ON DUPLICATE KEY UPDATE
      meta_title = VALUES(meta_title),
      meta_description = VALUES(meta_description),
      keyword_principal = VALUES(keyword_principal),
      keywords_secundarias_json = VALUES(keywords_secundarias_json),
      cluster_id = VALUES(cluster_id),
      subcategoria_slug = VALUES(subcategoria_slug),
      resumo_direto = COALESCE(NULLIF(resumo_direto, ''), VALUES(resumo_direto))
");
foreach (getConteudosEditoriaisSeed() as $ed) {
    $cid = $clusterMap[$ed['cluster_slug']] ?? null;
    $stEd->execute([
        $ed['tipo'],
        $ed['titulo'],
        $ed['slug'],
        $ed['meta_title'],
        $ed['meta_description'],
        $ed['keyword_principal'],
        json_encode($ed['keywords_secundarias'], JSON_UNESCAPED_UNICODE),
        $ed['intencao_busca'],
        $cid,
        $ed['categoria_id'],
        $ed['subcategoria_slug'],
        $ed['resumo_direto'],
        $ed['conteudo_html'],
        $ed['tabela_comparativa'] ? json_encode($ed['tabela_comparativa'], JSON_UNESCAPED_UNICODE) : null,
        json_encode($ed['faq'], JSON_UNESCAPED_UNICODE),
        json_encode($ed['fontes'], JSON_UNESCAPED_UNICODE),
        json_encode($ed['entidades'], JSON_UNESCAPED_UNICODE),
        $ed['status'],
        $ed['publicado_em'],
        $ed['atualizado_em'],
    ]);
}

// 7. Popula seo_metadata padrão para Home e Categorias
$stMeta = $pdo->prepare("
    INSERT INTO seo_metadata (page_type, entity_id, meta_title, meta_description, h1, canonical_url, robots)
    VALUES (?, ?, ?, ?, ?, ?, 'index, follow')
    ON DUPLICATE KEY UPDATE updated_at = updated_at
");
$stMeta->execute([
    'home', 0,
    'MaxPet | Ofertas Pet e Produtos para Cachorros e Gatos',
    'Encontre ofertas de produtos pet, rações, brinquedos, acessórios e itens de higiene para cachorros, gatos e outros animais. Descubra ofertas e economize com o MaxPet.',
    'Ofertas e Produtos Pet para Cuidar do Seu Melhor Amigo',
    SITE_URL . '/',
]);
foreach ($pdo->query("SELECT id, nome, slug, descricao_seo FROM categorias WHERE ativo = 1") as $cat) {
    $stMeta->execute([
        'categoria', (int) $cat['id'],
        $cat['nome'] . ' em Oferta na Shopee | MaxPet',
        $cat['descricao_seo'],
        $cat['nome'],
        SITE_URL . '/categoria/' . $cat['slug'],
    ]);
}

$counts = [
    'seo_clusters' => (int) $pdo->query("SELECT COUNT(*) FROM seo_clusters")->fetchColumn(),
    'seo_keywords' => (int) $pdo->query("SELECT COUNT(*) FROM seo_keywords")->fetchColumn(),
    'subcategorias' => (int) $pdo->query("SELECT COUNT(*) FROM subcategorias")->fetchColumn(),
    'editoriais_total' => (int) $pdo->query("SELECT COUNT(*) FROM conteudos_editoriais")->fetchColumn(),
    'editoriais_publicados' => (int) $pdo->query("SELECT COUNT(*) FROM conteudos_editoriais WHERE status='publicado'")->fetchColumn(),
];
echo "Migração v3 concluída! " . json_encode($counts, JSON_UNESCAPED_UNICODE) . "\n";
