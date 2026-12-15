<?php
/**
 * MaxPet — includes/db.php
 * Camada de acesso a dados. Requer config/config.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/helpers.php';

function getCategoriaBySlug(PDO $pdo, string $slug): ?array
{
    $st = $pdo->prepare("SELECT * FROM categorias WHERE slug = ? AND ativo = 1 LIMIT 1");
    $st->execute([$slug]);
    $r = $st->fetch();
    return $r ?: null;
}

function getCategorias(PDO $pdo): array
{
    return $pdo->query("SELECT * FROM categorias WHERE ativo = 1 ORDER BY ordem ASC, nome ASC")->fetchAll();
}

function getLojaBySlug(PDO $pdo, string $slug): ?array
{
    $st = $pdo->prepare("SELECT * FROM lojas WHERE slug = ? AND ativo = 1 LIMIT 1");
    $st->execute([$slug]);
    $r = $st->fetch();
    return $r ?: null;
}

function getProdutoBySlug(PDO $pdo, string $slug): ?array
{
    $st = $pdo->prepare("
        SELECT p.*, c.nome AS categoria_nome, c.slug AS categoria_slug,
               l.nome AS loja_nome, l.slug AS loja_slug, l.avaliacao AS loja_avaliacao
        FROM produtos p
        JOIN categorias c ON c.id = p.categoria_id
        LEFT JOIN lojas l ON l.id = p.loja_id
        WHERE p.slug = ? LIMIT 1
    ");
    $st->execute([$slug]);
    $r = $st->fetch();
    return $r ?: null;
}

function countProdutos(PDO $pdo, array $filtros = []): int
{
    [$where, $params] = buildProdutoWhere($filtros);
    $st = $pdo->prepare("SELECT COUNT(*) FROM produtos p {$where}");
    $st->execute($params);
    return (int) $st->fetchColumn();
}

function listProdutos(PDO $pdo, array $filtros = [], int $limit = 24, int $offset = 0, string $ordem = 'comercial'): array
{
    [$where, $params] = buildProdutoWhere($filtros);
    $order = match ($ordem) {
        'preco-asc' => 'p.preco_atual ASC, p.comissao_extra DESC',
        'preco-desc' => 'p.preco_atual DESC, p.comissao_extra DESC',
        'avaliacao' => 'p.avaliacao DESC, p.comissao_extra DESC, p.vendas DESC',
        'vendas' => 'p.vendas DESC, p.comissao_extra DESC, p.score_comercial DESC',
        'recentes' => 'p.atualizado_em DESC, p.comissao_extra DESC',
        'desconto' => 'p.desconto_percentual DESC, p.comissao_extra DESC, p.score_comercial DESC',
        default => 'p.comissao_extra DESC, p.score_comercial DESC, p.desconto_percentual DESC, p.avaliacao DESC',
    };
    $sql = "
        SELECT p.*, c.nome AS categoria_nome, c.slug AS categoria_slug,
               l.nome AS loja_nome
        FROM produtos p
        JOIN categorias c ON c.id = p.categoria_id
        LEFT JOIN lojas l ON l.id = p.loja_id
        {$where}
        ORDER BY {$order}
        LIMIT :limit OFFSET :offset
    ";
    $st = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $st->bindValue($k, $v);
    }
    $st->bindValue(':limit', $limit, PDO::PARAM_INT);
    $st->bindValue(':offset', $offset, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function buildProdutoWhere(array $f): array
{
    $where = ["p.ativo = 1"];
    $params = [];
    if (!empty($f['categoria_id'])) {
        $where[] = "p.categoria_id = :cat";
        $params[':cat'] = (int) $f['categoria_id'];
    }
    if (!empty($f['subcategoria_slug'])) {
        $where[] = "p.subcategoria_slug = :subcat";
        $params[':subcat'] = (string) $f['subcategoria_slug'];
    }
    if (!empty($f['cluster_id'])) {
        $where[] = "p.cluster_id = :cluster";
        $params[':cluster'] = (int) $f['cluster_id'];
    }
    if (!empty($f['loja_id'])) {
        $where[] = "p.loja_id = :loja";
        $params[':loja'] = (int) $f['loja_id'];
    }
    if (!empty($f['tipo_pet'])) {
        $tp = (string) $f['tipo_pet'];
        if (in_array($tp, ['cao', 'gato'], true)) {
            $where[] = "(p.tipo_pet = :tipo OR p.tipo_pet = 'todos')";
            $params[':tipo'] = $tp;
        } elseif (in_array($tp, ['aves', 'aquarismo', 'roedores', 'pequenos'], true)) {
            $where[] = "(p.tipo_pet = :tipo OR p.subcategoria_slug = :tipo_sub)";
            $params[':tipo'] = $tp;
            $params[':tipo_sub'] = $tp;
        }
    }
    if (!empty($f['preco_max'])) {
        $where[] = "p.preco_atual <= :pmax";
        $params[':pmax'] = (float) $f['preco_max'];
    }
    if (!empty($f['preco_min'])) {
        $where[] = "p.preco_atual >= :pmin";
        $params[':pmin'] = (float) $f['preco_min'];
    }
    if (!empty($f['avaliacao_min'])) {
        $where[] = "p.avaliacao >= :aval";
        $params[':aval'] = (float) $f['avaliacao_min'];
    }
    if (!empty($f['comissao_extra'])) {
        $where[] = "p.comissao_extra = 1";
    }
    if (!empty($f['apenas_desconto'])) {
        $where[] = "p.desconto_percentual > 0";
    }
    if (!empty($f['busca'])) {
        $where[] = "(p.titulo LIKE :q OR MATCH(p.titulo) AGAINST(:q2 IN NATURAL LANGUAGE MODE))";
        $params[':q'] = '%' . $f['busca'] . '%';
        $params[':q2'] = $f['busca'];
    }
    return ['WHERE ' . implode(' AND ', $where), $params];
}

function getHistoricoPrecos(PDO $pdo, int $produtoId, int $limit = 30): array
{
    $st = $pdo->prepare("SELECT preco, coletado_em FROM historico_precos WHERE produto_id = ? ORDER BY coletado_em ASC LIMIT ?");
    $st->bindValue(1, $produtoId, PDO::PARAM_INT);
    $st->bindValue(2, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function getOfertasRelacionadas(PDO $pdo, int $categoriaId, int $ignorarId, int $limit = 4, ?string $subcatSlug = null): array
{
    if ($subcatSlug) {
        $st = $pdo->prepare("
            SELECT p.*, c.slug AS categoria_slug FROM produtos p
            JOIN categorias c ON c.id = p.categoria_id
            WHERE p.subcategoria_slug = ? AND p.ativo = 1 AND p.id != ?
            ORDER BY p.comissao_extra DESC, p.score_comercial DESC LIMIT ?
        ");
        $st->bindValue(1, $subcatSlug, PDO::PARAM_STR);
        $st->bindValue(2, $ignorarId, PDO::PARAM_INT);
        $st->bindValue(3, $limit, PDO::PARAM_INT);
        $st->execute();
        $res = $st->fetchAll();
        if (count($res) >= $limit) {
            return $res;
        }
    }
    $st = $pdo->prepare("
        SELECT p.*, c.slug AS categoria_slug FROM produtos p
        JOIN categorias c ON c.id = p.categoria_id
        WHERE p.categoria_id = ? AND p.ativo = 1 AND p.id != ?
        ORDER BY p.comissao_extra DESC, p.score_comercial DESC LIMIT ?
    ");
    $st->bindValue(1, $categoriaId, PDO::PARAM_INT);
    $st->bindValue(2, $ignorarId, PDO::PARAM_INT);
    $st->bindValue(3, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function getSubcategoriaByPath(PDO $pdo, string $urlPath): ?array
{
    $normPath = '/' . trim($urlPath, '/');
    $st = $pdo->prepare("SELECT * FROM subcategorias WHERE url_path = ? AND ativo = 1 LIMIT 1");
    $st->execute([$normPath]);
    $r = $st->fetch();
    return $r ?: null;
}

function getSubcategorias(PDO $pdo, ?string $parentSlug = null): array
{
    if ($parentSlug !== null) {
        $st = $pdo->prepare("SELECT * FROM subcategorias WHERE parent_slug = ? AND ativo = 1 ORDER BY ordem ASC");
        $st->execute([$parentSlug]);
        return $st->fetchAll();
    }
    return $pdo->query("SELECT * FROM subcategorias WHERE ativo = 1 ORDER BY ordem ASC")->fetchAll();
}

function getConteudosEditoriais(PDO $pdo, ?string $tipo = null, string $status = 'publicado', int $limit = 50): array
{
    $where = ["status = :status"];
    $params = [':status' => $status];
    if ($tipo !== null) {
        $where[] = "tipo = :tipo";
        $params[':tipo'] = $tipo;
    }
    $sql = "SELECT * FROM conteudos_editoriais WHERE " . implode(' AND ', $where) . " ORDER BY COALESCE(publicado_em, atualizado_em, criado_em) DESC LIMIT :limit";
    $st = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $st->bindValue($k, $v);
    }
    $st->bindValue(':limit', $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function getConteudoBySlug(PDO $pdo, string $slug, ?string $tipo = null): ?array
{
    $sql = "SELECT * FROM conteudos_editoriais WHERE slug = ? AND status = 'publicado'";
    $params = [$slug];
    if ($tipo !== null) {
        $sql .= " AND tipo = ?";
        $params[] = $tipo;
    }
    $sql .= " LIMIT 1";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $r = $st->fetch();
    return $r ?: null;
}

function getConteudosRelacionados(PDO $pdo, ?int $categoriaId, ?string $subcatSlug, int $limit = 4): array
{
    $st = $pdo->prepare("
        SELECT id, tipo, titulo, slug, meta_description, keyword_principal, atualizado_em
        FROM conteudos_editoriais
        WHERE status = 'publicado'
          AND ((:sub IS NOT NULL AND subcategoria_slug = :sub2) OR (:cat IS NOT NULL AND categoria_id = :cat2))
        ORDER BY CASE WHEN subcategoria_slug = :sub3 THEN 0 ELSE 1 END, atualizado_em DESC
        LIMIT :limit
    ");
    $st->bindValue(':sub', $subcatSlug);
    $st->bindValue(':sub2', $subcatSlug);
    $st->bindValue(':sub3', $subcatSlug);
    $st->bindValue(':cat', $categoriaId, $categoriaId ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $st->bindValue(':cat2', $categoriaId, $categoriaId ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $st->bindValue(':limit', $limit, PDO::PARAM_INT);
    $st->execute();
    $res = $st->fetchAll();
    if (empty($res)) {
        return getConteudosEditoriais($pdo, null, 'publicado', $limit);
    }
    return $res;
}

function getSeoMetadataOverride(PDO $pdo, string $pageType, int $entityId = 0): ?array
{
    try {
        $st = $pdo->prepare("SELECT * FROM seo_metadata WHERE page_type = ? AND entity_id = ? LIMIT 1");
        $st->execute([$pageType, $entityId]);
        $r = $st->fetch();
        return $r ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Microcache em arquivo (storage/cache/) para aliviar queries pesadas da Home/sitemaps.
 */
function cacheRemember(string $key, int $ttlSeconds, callable $fn): mixed
{
    $dir = __DIR__ . '/../storage/cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $file = $dir . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $key) . '.json';
    if (is_file($file) && (time() - filemtime($file)) < $ttlSeconds) {
        $raw = @file_get_contents($file);
        if ($raw !== false) {
            $decoded = json_decode($raw, true);
            if ($decoded !== null) {
                return $decoded;
            }
        }
    }
    $val = $fn();
    @file_put_contents($file, json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $val;
}

/**
 * Quantidade mínima de vendas para um produto entrar no sitemap e receber index,follow.
 */
function getMinSalesIndex(PDO $pdo): int
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $cached = 100;
    try {
        $v = $pdo->query("SELECT valor FROM seo_config WHERE chave = 'min_sales_index' LIMIT 1")->fetchColumn();
        if ($v !== false && is_numeric($v)) {
            $cached = max(0, (int) $v);
        }
    } catch (Throwable $e) {
    }
    return $cached;
}

/**
 * Retorna o produto vencedor canônico se houver múltiplos produtos ativos com título idêntico.
 * Se o produto atual já for o vencedor, retorna o próprio $p.
 */
function getProdutoCanonicalWinner(PDO $pdo, array $p): array
{
    $titulo = trim((string) ($p['titulo'] ?? ''));
    if ($titulo === '') {
        return $p;
    }
    $st = $pdo->prepare("
        SELECT id, slug, titulo, score_comercial, vendas, comissao_extra
        FROM produtos
        WHERE ativo = 1 AND LOWER(TRIM(titulo)) = LOWER(TRIM(?))
        ORDER BY score_comercial DESC, vendas DESC, comissao_extra DESC, id ASC
        LIMIT 1
    ");
    $st->execute([$titulo]);
    $winner = $st->fetch();
    return $winner ?: $p;
}

/**
 * Lista os produtos únicos e indexáveis (mesma regra do sitemap) para /mapa-do-site e sitemaps.
 */
function getProdutosIndexaveisLista(PDO $pdo): array
{
    $minSales = getMinSalesIndex($pdo);
    $st = $pdo->prepare("
        SELECT id, slug, titulo, atualizado_em, preco_atual, avaliacao, vendas, categoria_id
        FROM produtos
        WHERE ativo = 1
          AND preco_atual > 0
          AND imagem_url IS NOT NULL AND imagem_url != ''
          AND vendas >= ?
        ORDER BY comissao_extra DESC, score_comercial DESC, vendas DESC, id ASC
    ");
    $st->execute([$minSales]);
    $rows = $st->fetchAll();

    $vistos = [];
    $unicos = [];
    foreach ($rows as $r) {
        $key = normalizarTituloDedup((string) $r['titulo']);
        if ($key === '' || isset($vistos[$key])) {
            continue;
        }
        $vistos[$key] = true;
        $unicos[] = $r;
    }
    return $unicos;
}
