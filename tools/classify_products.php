<?php
/**
 * MaxPet — tools/classify_products.php
 * Classifica todos os produtos em lote (tipo_pet, subcategoria_slug, cluster_id,
 * marca, keyword_principal, atributos_json, comissao_extra, score_comercial)
 * e associa seo_page_keywords.
 *
 * Uso CLI:
 *   php tools/classify_products.php --token=SEU_TOKEN
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Execute via CLI.\n");
}

set_time_limit(0);
ini_set('memory_limit', '512M');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/classifier.php';

$opts = getopt('', ['token:', 'only-unclassified']);
$token = $opts['token'] ?? '';
if (!hash_equals((string) CRON_TOKEN, (string) $token)) {
    fwrite(STDERR, "Token inválido. Use --token=SEU_TOKEN\n");
    exit(1);
}
$onlyUnclassified = array_key_exists('only-unclassified', $opts);

$pdo = getPDO();
$pesos = carregarPesosComerciais($pdo);

$clusterMap = [];
foreach ($pdo->query("SELECT id, slug FROM seo_clusters") as $r) {
    $clusterMap[$r['slug']] = (int) $r['id'];
}

$kwMap = [];
foreach ($pdo->query("SELECT id, normalized_keyword FROM seo_keywords") as $r) {
    $kwMap[$r['normalized_keyword']] = (int) $r['id'];
}

$where = $onlyUnclassified ? "WHERE subcategoria_slug IS NULL OR keyword_principal IS NULL" : "";
$rows = $pdo->query("
    SELECT id, categoria_id, titulo, avaliacao, vendas, desconto_percentual, imagem_url,
           especificacoes_json, comissao_extra, comissao_rate, comissao_extra_rate, ativo, ultima_verificacao
    FROM produtos {$where}
")->fetchAll();

$stUpd = $pdo->prepare("
    UPDATE produtos SET
      tipo_pet = ?,
      subcategoria_slug = ?,
      cluster_id = ?,
      marca = ?,
      keyword_principal = ?,
      atributos_json = ?,
      comissao_extra = ?,
      comissao_rate = ?,
      comissao_extra_rate = ?,
      score_comercial = ?
    WHERE id = ?
");

$stPk = $pdo->prepare("
    INSERT INTO seo_page_keywords (page_type, entity_id, keyword_id, is_primary, relevance_score)
    VALUES ('produto', ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE is_primary = VALUES(is_primary), relevance_score = VALUES(relevance_score)
");

$pdo->beginTransaction();
$count = 0;
foreach ($rows as $p) {
    $c = classificarProduto($p, $pesos);
    $cid = $clusterMap[$c['cluster_slug']] ?? null;
    $stUpd->execute([
        $c['tipo_pet'],
        $c['subcategoria_slug'],
        $cid,
        $c['marca'],
        $c['keyword_principal'],
        json_encode($c['atributos'], JSON_UNESCAPED_UNICODE),
        $c['comissao_extra'],
        $c['comissao_rate'],
        $c['comissao_extra_rate'],
        $c['score_comercial'],
        (int) $p['id'],
    ]);

    $normMain = normalizarTexto($c['keyword_principal']);
    if (isset($kwMap[$normMain])) {
        $stPk->execute([(int) $p['id'], $kwMap[$normMain], 1, 1.00]);
    }
    foreach ($c['keywords_secundarias'] as $sec) {
        $normSec = normalizarTexto($sec);
        if (isset($kwMap[$normSec])) {
            $stPk->execute([(int) $p['id'], $kwMap[$normSec], 0, 0.70]);
        }
    }

    $count++;
    if ($count % 500 === 0) {
        $pdo->commit();
        $pdo->beginTransaction();
    }
}
$pdo->commit();

echo "Classificados {$count} produtos.\n";
$dist = $pdo->query("SELECT subcategoria_slug, COUNT(*) AS total FROM produtos WHERE ativo=1 GROUP BY subcategoria_slug ORDER BY total DESC")->fetchAll();
foreach ($dist as $d) {
    echo "  " . ($d['subcategoria_slug'] ?: '(null)') . ": " . $d['total'] . "\n";
}
