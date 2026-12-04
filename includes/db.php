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
    $st = $pdo->prepare("SELECT COUNT(*) FROM produtos p $where");
    $st->execute($params);
    return (int) $st->fetchColumn();
}

function listProdutos(PDO $pdo, array $filtros = [], int $limit = 24, int $offset = 0, string $ordem = 'desconto'): array
{
    [$where, $params] = buildProdutoWhere($filtros);
    $order = match ($ordem) {
        'preco-asc' => 'p.preco_atual ASC',
        'preco-desc' => 'p.preco_atual DESC',
        'avaliacao' => 'p.avaliacao DESC, p.vendas DESC',
        'vendas' => 'p.vendas DESC',
        'recentes' => 'p.atualizado_em DESC',
        default => 'p.desconto_percentual DESC, p.avaliacao DESC',
    };
    $sql = "
        SELECT p.*, c.nome AS categoria_nome, c.slug AS categoria_slug,
               l.nome AS loja_nome
        FROM produtos p
        JOIN categorias c ON c.id = p.categoria_id
        LEFT JOIN lojas l ON l.id = p.loja_id
        $where
        ORDER BY $order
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
    if (!empty($f['loja_id'])) {
        $where[] = "p.loja_id = :loja";
        $params[':loja'] = (int) $f['loja_id'];
    }
    if (!empty($f['tipo_pet']) && in_array($f['tipo_pet'], ['cao', 'gato', 'pequenos'], true)) {
        $where[] = "(p.tipo_pet = :tipo OR p.tipo_pet = 'todos')";
        $params[':tipo'] = $f['tipo_pet'];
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

function getOfertasRelacionadas(PDO $pdo, int $categoriaId, int $ignorarId, int $limit = 4): array
{
    $st = $pdo->prepare("
        SELECT p.*, c.slug AS categoria_slug FROM produtos p
        JOIN categorias c ON c.id = p.categoria_id
        WHERE p.categoria_id = ? AND p.ativo = 1 AND p.id != ?
        ORDER BY p.desconto_percentual DESC LIMIT ?
    ");
    $st->bindValue(1, $categoriaId, PDO::PARAM_INT);
    $st->bindValue(2, $ignorarId, PDO::PARAM_INT);
    $st->bindValue(3, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}
