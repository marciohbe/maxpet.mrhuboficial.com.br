<?php
/**
 * MaxPet — sitemap.php
 * Servido via .htaccess como /sitemap.xml
 * Também gerado como arquivo físico pelo cron.
 * Se passar de 10.000 URLs, divida em sitemap-1.xml, sitemap-2.xml
 * e crie um sitemap-index — ver comentário no fim.
 */
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';

header('Content-Type: application/xml; charset=UTF-8');

try {
    $pdo = getPDO();
    $base = rtrim(SITE_URL, '/');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    echo "  <url><loc>{$base}/</loc><changefreq>daily</changefreq><priority>1.0</priority></url>\n";
    echo "  <url><loc>{$base}/sobre</loc><changefreq>monthly</changefreq><priority>0.5</priority></url>\n";
    echo "  <url><loc>{$base}/como-funciona</loc><changefreq>monthly</changefreq><priority>0.5</priority></url>\n";

    foreach ($pdo->query("SELECT slug FROM categorias WHERE ativo=1 ORDER BY ordem") as $c) {
        echo "  <url><loc>{$base}/categoria/" . esc($c['slug']) . "</loc><changefreq>daily</changefreq><priority>0.8</priority></url>\n";
    }
    $st = $pdo->query("SELECT slug, atualizado_em FROM produtos WHERE ativo=1 ORDER BY atualizado_em DESC LIMIT " . (int) SITEMAP_MAX_URLS);
    foreach ($st as $p) {
        $lm = date('Y-m-d', strtotime((string) $p['atualizado_em']));
        echo "  <url><loc>{$base}/oferta/" . esc($p['slug']) . "</loc><lastmod>{$lm}</lastmod><changefreq>daily</changefreq><priority>0.7</priority></url>\n";
    }
    $lojas = $pdo->query("SELECT slug FROM lojas WHERE ativo=1 LIMIT 1000");
    foreach ($lojas as $l) {
        echo "  <url><loc>{$base}/loja/" . esc($l['slug']) . "</loc><changefreq>weekly</changefreq><priority>0.6</priority></url>\n";
    }
    echo '</urlset>';
} catch (Throwable $e) {
    http_response_code(500);
    echo '<!-- sitemap indisponível -->';
}
