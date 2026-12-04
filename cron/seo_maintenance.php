<?php
/**
 * MaxPet — cron/seo_maintenance.php
 * Rotina de manutenção SEO/GEO em lotes (hospedagem compartilhada):
 * - Lock não bloqueante para evitar execuções simultâneas
 * - Classifica produtos ainda não classificados (lote de até 500)
 * - Atualiza score_comercial conforme pesos em seo_config
 * - Regenera sitemaps segmentados se necessário
 *
 * Uso CLI:
 *   php cron/seo_maintenance.php --token=SEU_TOKEN
 */
declare(strict_types=1);

set_time_limit(180);
ini_set('memory_limit', '256M');

$isCli = PHP_SAPI === 'cli';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/classifier.php';
require_once __DIR__ . '/../includes/seo.php';

$token = $isCli ? (getopt('', ['token:'])['token'] ?? '') : ($_GET['token'] ?? '');
if (!hash_equals((string) CRON_TOKEN, (string) $token)) {
    if (!$isCli) http_response_code(403);
    exit("Token inválido.\n");
}

$lockFile = sys_get_temp_dir() . '/maxpet_seo_maintenance.lock';
$lockFp = fopen($lockFile, 'c');
if (!$lockFp || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    exit("Manutenção SEO já está em execução.\n");
}

$inicio = microtime(true);
try {
    $pdo = getPDO();
    $pesos = carregarPesosComerciais($pdo);
    $clusterMap = [];
    foreach ($pdo->query("SELECT id, slug FROM seo_clusters") as $r) {
        $clusterMap[$r['slug']] = (int) $r['id'];
    }

    // Classifica lote de produtos não classificados ou atualizados nas últimas 24h
    $rows = $pdo->query("
        SELECT id, categoria_id, titulo, avaliacao, vendas, desconto_percentual, imagem_url,
               especificacoes_json, comissao_extra, comissao_rate, comissao_extra_rate, ativo, ultima_verificacao
        FROM produtos
        WHERE subcategoria_slug IS NULL OR atualizado_em >= DATE_SUB(NOW(), INTERVAL 1 DAY)
        LIMIT 500
    ")->fetchAll();

    $stUpd = $pdo->prepare("
        UPDATE produtos SET
          tipo_pet = ?, subcategoria_slug = ?, cluster_id = ?, marca = ?, keyword_principal = ?,
          atributos_json = ?, comissao_extra = ?, comissao_rate = ?, comissao_extra_rate = ?, score_comercial = ?
        WHERE id = ?
    ");

    $processados = 0;
    foreach ($rows as $p) {
        $c = classificarProduto($p, $pesos);
        $cid = $clusterMap[$c['cluster_slug']] ?? null;
        $stUpd->execute([
            $c['tipo_pet'], $c['subcategoria_slug'], $cid, $c['marca'], $c['keyword_principal'],
            json_encode($c['atributos'], JSON_UNESCAPED_UNICODE),
            $c['comissao_extra'], $c['comissao_rate'], $c['comissao_extra_rate'], $c['score_comercial'],
            (int) $p['id'],
        ]);
        $processados++;
    }

    $shards = gerarSitemapsSegmentados($pdo, __DIR__ . '/..');
    $tempo = round(microtime(true) - $inicio, 2);
    echo "SEO maintenance OK: processados={$processados}, shards=" . count($shards) . ", tempo={$tempo}s\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Erro seo_maintenance: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    flock($lockFp, LOCK_UN);
    fclose($lockFp);
}
