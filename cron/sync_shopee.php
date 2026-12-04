<?php
/**
 * MaxPet — cron/sync_shopee.php
 * Sincronização diária Shopee Affiliate (GraphQL productOfferV2)
 *
 * USO NO CPANEL (HostGator) — Cron Job diário, ex. 03:00:
 *   php /home/SEU_USUARIO/public_html/cron/sync_shopee.php --token=SEU_TOKEN
 *   ou: /usr/bin/php /home/SEU_USUARIO/public_html/cron/sync_shopee.php --token=SEU_TOKEN
 *
 * Proteção: só roda via CLI, ou via HTTP com ?token=CRON_TOKEN.
 * Nunca exponha este arquivo no Google — .htaccess bloqueia /cron/.
 *
 * Limites compartilhados: lotes de 20, timeout cURL 15s,
 * set_time_limit(180), sleep curto entre keywords.
 */
declare(strict_types=1);

set_time_limit(180);
ini_set('memory_limit', '128M');

$isCli = PHP_SAPI === 'cli';
$inicio = microtime(true);
$novos = 0;
$atualizados = 0;
$inativados = 0;
$erros = [];

// --- Autenticação ---
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/shopee_api.php';

function cronLog(string $msg): void
{
    $ts = date('Y-m-d H:i:s');
    fwrite(STDOUT, "[{$ts}] {$msg}\n");
    if (PHP_SAPI !== 'cli') {
        echo esc($msg) . "<br>\n";
    }
}

if (!$isCli) {
    $token = $_GET['token'] ?? '';
    if (!hash_equals((string) CRON_TOKEN, (string) $token) || CRON_TOKEN === 'TROQUE_POR_UM_TOKEN_LONGO_E_ALEATORIO') {
        http_response_code(403);
        exit('Acesso negado.');
    }
} else {
    // CLI: --token=xxx
    $opts = getopt('', ['token:']);
    $token = $opts['token'] ?? '';
    if (!hash_equals((string) CRON_TOKEN, (string) $token)) {
        fwrite(STDERR, "Token inválido. Use --token=SEU_TOKEN\n");
        exit(1);
    }
}

try {
    $pdo = getPDO();
} catch (Throwable $e) {
    $erros[] = 'DB: ' . $e->getMessage();
    registrarLog(null, 0, 0, 0, $erros, $inicio, 'erro');
    exit(1);
}

$vistoAgora = []; // item_id => true (para limpeza)

try {
    $cats = $pdo->query("SELECT * FROM categorias WHERE ativo = 1 ORDER BY ordem ASC")->fetchAll();

    foreach ($cats as $cat) {
        $keywords = json_decode((string) $cat['keywords_api'], true) ?: [];
        // Limite de keywords por categoria para não estourar tempo em shared hosting
        $keywords = array_slice($keywords, 0, 8);

        foreach ($keywords as $kw) {
            try {
                // 1 página por keyword por dia (lote enxuto). Aumente para 2 se o tempo permitir.
                $ofertas = shopeeBuscarOfertas((string) $kw, 1, CRON_BATCH_SIZE);
            } catch (Throwable $e) {
                $erros[] = "API [{$kw}]: " . $e->getMessage();
                continue;
            }

            foreach ($ofertas as $o) {
                try {
                    $r = processarOferta($pdo, $o, (int) $cat['id'], (string) $cat['slug'], $vistoAgora);
                    if ($r === 'novo') $novos++;
                    elseif ($r === 'atualizado') $atualizados++;
                } catch (Throwable $e) {
                    $erros[] = "Produto {$o['item_id']}: " . $e->getMessage();
                }
            }
            // Respiro entre keywords — evita rate limit e pico de CPU
            usleep(300000); // 0,3s
        }
        cronLog("Categoria {$cat['slug']}: processada.");
    }

    // --- Limpeza automática: >15 dias sem verificação ---
    $inativados = limparInativos($pdo);

    // --- Regeneração do sitemap ---
    gerarSitemap($pdo);

} catch (Throwable $e) {
    $erros[] = 'Geral: ' . $e->getMessage();
}

$status = empty($erros) ? 'sucesso' : ( ($novos + $atualizados) > 0 ? 'parcial' : 'erro');
registrarLog($pdo, $novos, $atualizados, $inativados, $erros, $inicio, $status);
cronLog("Fim: novos={$novos} atualizados={$atualizados} inativados={$inativados} erros=" . count($erros) . " tempo=" . round(microtime(true) - $inicio, 2) . "s");

// ============================================================
// Funções
// ============================================================

function processarOferta(PDO $pdo, array $o, int $categoriaId, string $categoriaSlug, array &$vistos): ?string
{
    if (empty($o['item_id']) || empty($o['titulo']) || empty($o['link'])) {
        return null;
    }
    if (isBlacklisted($o['titulo'])) {
        return null;
    }
    // Filtro rigoroso
    if ($o['avaliacao'] < MIN_AVALIACAO) return null;
    if ($o['vendas'] <= MIN_VENDAS) return null;
    if ($o['preco'] <= 0) return null;
    $temDesconto = $o['preco_original'] > $o['preco'];
    $temComissao = $o['comissao_rate'] > 0 || $o['comissao'] > 0;
    if (!$temDesconto && !$temComissao) return null;

    $vistos[$o['item_id']] = true;

    // Loja (upsert)
    $lojaId = null;
    if (!empty($o['loja_id'])) {
        $slugLoja = slugify($o['loja_nome'] ?: 'loja-' . $o['loja_id']);
        $st = $pdo->prepare("SELECT id FROM lojas WHERE shop_id_shopee = ? LIMIT 1");
        $st->execute([$o['loja_id']]);
        $ex = $st->fetch();
        if ($ex) {
            $lojaId = (int) $ex['id'];
            $pdo->prepare("UPDATE lojas SET nome = ?, avaliacao = ?, atualizado_em = NOW() WHERE id = ?")
                ->execute([$o['loja_nome'], $o['avaliacao'] ?: null, $lojaId]);
        } else {
            $slugLoja = slugUnico($pdo, $slugLoja, 'lojas');
            $pdo->prepare("INSERT INTO lojas (shop_id_shopee, nome, slug, avaliacao) VALUES (?,?,?,?)")
                ->execute([$o['loja_id'], $o['loja_nome'], $slugLoja, $o['avaliacao'] ?: null]);
            $lojaId = (int) $pdo->lastInsertId();
        }
    }

    $desconto = calcularDesconto($o['preco'], $o['preco_original']);
    $tipoPet = detectarTipoPet($o['titulo'], $categoriaSlug);
    $resumo = montarResumoGeo($o, $desconto);

    $st = $pdo->prepare("SELECT id, preco_atual, slug FROM produtos WHERE item_id_shopee = ? LIMIT 1");
    $st->execute([$o['item_id']]);
    $ex = $st->fetch();

    if (!$ex) {
        $slug = slugUnico($pdo, slugify($o['titulo']));
        $pdo->prepare("
            INSERT INTO produtos
            (item_id_shopee, categoria_id, loja_id, titulo, slug, preco_atual, preco_original,
             desconto_percentual, avaliacao, vendas, imagem_url, link_afiliado,
             especificacoes_json, resumo_geo, tipo_pet, ativo, ultima_verificacao)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,NOW())
        ")->execute([
            $o['item_id'], $categoriaId, $lojaId, mb_substr($o['titulo'], 0, 255), $slug,
            $o['preco'], $o['preco_original'], $desconto, $o['avaliacao'], $o['vendas'],
            mb_substr($o['imagem'], 0, 500), $o['link'],
            json_encode(['comissao_rate' => $o['comissao_rate']], JSON_UNESCAPED_UNICODE),
            $resumo, $tipoPet,
        ]);
        $pid = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO historico_precos (produto_id, preco) VALUES (?,?)")
            ->execute([$pid, $o['preco']]);
        return 'novo';
    }

    // Atualização + histórico só se o preço mudou
    $pid = (int) $ex['id'];
    if (abs((float) $ex['preco_atual'] - $o['preco']) > 0.009) {
        $pdo->prepare("INSERT INTO historico_precos (produto_id, preco) VALUES (?,?)")
            ->execute([$pid, $o['preco']]);
    }
    $pdo->prepare("
        UPDATE produtos SET
          categoria_id = ?, loja_id = ?, titulo = ?, preco_atual = ?, preco_original = ?,
          desconto_percentual = ?, avaliacao = ?, vendas = ?, imagem_url = ?,
          link_afiliado = ?, resumo_geo = ?, tipo_pet = ?, ativo = 1, ultima_verificacao = NOW()
        WHERE id = ?
    ")->execute([
        $categoriaId, $lojaId, mb_substr($o['titulo'], 0, 255), $o['preco'], $o['preco_original'],
        $desconto, $o['avaliacao'], $o['vendas'], mb_substr($o['imagem'], 0, 500),
        $o['link'], $resumo, $tipoPet, $pid,
    ]);
    return 'atualizado';
}

function montarResumoGeo(array $o, ?int $desconto): string
{
    $linhas = [];
    $linhas[] = 'Indicação: ' . $o['titulo'];
    $linhas[] = 'Preço monitorado: ' . formatarPreco($o['preco']) . ($desconto ? " ({$desconto}% off no preço original)" : '');
    $linhas[] = 'Avaliação: ' . number_format($o['avaliacao'], 1, ',', '.') . ' de 5, com ' . number_format($o['vendas'], 0, ',', '.') . ' vendas.';
    $linhas[] = 'Loja: ' . ($o['loja_nome'] ?: 'Shopee') . '.';
    $linhas[] = 'Aviso: link de afiliado Shopee. O MaxPet pode receber comissão sem custo extra. Confirme o preço final na Shopee.';
    return implode("\n", $linhas);
}

function limparInativos(PDO $pdo): int
{
    $st = $pdo->prepare("
        UPDATE produtos SET ativo = 0
        WHERE ativo = 1
          AND (ultima_verificacao IS NULL OR ultima_verificacao < DATE_SUB(NOW(), INTERVAL ? DAY))
    ");
    $st->execute([INACTIVE_DAYS]);
    return $st->rowCount();
}

function gerarSitemap(PDO $pdo): void
{
    $base = rtrim(SITE_URL, '/');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    $xml .= "  <url><loc>{$base}/</loc><changefreq>daily</changefreq><priority>1.0</priority></url>\n";

    $cats = $pdo->query("SELECT slug FROM categorias WHERE ativo = 1")->fetchAll();
    foreach ($cats as $c) {
        $xml .= "  <url><loc>{$base}/categoria/" . esc($c['slug']) . "</loc><changefreq>daily</changefreq><priority>0.8</priority></url>\n";
    }
    $prods = $pdo->query("
        SELECT slug, atualizado_em FROM produtos WHERE ativo = 1
        ORDER BY atualizado_em DESC LIMIT " . (int) SITEMAP_MAX_URLS
    )->fetchAll();
    foreach ($prods as $p) {
        $lastmod = date('Y-m-d', strtotime((string) $p['atualizado_em']));
        $xml .= "  <url><loc>{$base}/oferta/" . esc($p['slug']) . "</loc><lastmod>{$lastmod}</lastmod><changefreq>daily</changefreq><priority>0.7</priority></url>\n";
    }
    $xml .= '</urlset>';
    file_put_contents(__DIR__ . '/../sitemap.xml', $xml);
}

function registrarLog(?PDO $pdo, int $novos, int $atual, int $inativos, array $erros, float $inicio, string $status): void
{
    if (!$pdo) return;
    $tempo = round(microtime(true) - $inicio, 2);
    $pdo->prepare("
        INSERT INTO cron_logs (produtos_novos, produtos_atualizados, produtos_inativados, erros, tempo_execucao, status)
        VALUES (?,?,?,?,?,?)
    ")->execute([$novos, $atual, $inativos, $erros ? implode("\n", array_slice($erros, 0, 20)) : null, $tempo, $status]);
}
