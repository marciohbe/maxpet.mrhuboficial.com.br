<?php
/**
 * MaxPet — sitemap.php
 * Fallback dinâmico para /sitemap.xml (Sitemap Index) e /sitemaps/*.xml
 */
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/seo.php';

header('Content-Type: application/xml; charset=UTF-8');

try {
    $pdo = getPDO();
    $shard = $_GET['shard'] ?? '';
    $root = __DIR__;

    if ($shard === '') {
        if (!is_file($root . '/sitemap.xml')) {
            gerarSitemapsSegmentados($pdo, $root);
        }
        readfile($root . '/sitemap.xml');
        exit;
    }

    if (preg_match('/^(categories|articles|comparisons|products-\d{3})$/', $shard) !== 1) {
        http_response_code(404);
        exit('<!-- shard inválido -->');
    }

    $target = $root . '/sitemaps/' . $shard . '.xml';
    if (!is_file($target)) {
        gerarSitemapsSegmentados($pdo, $root);
    }
    if (is_file($target)) {
        readfile($target);
    } else {
        http_response_code(404);
        echo '<!-- shard não encontrado -->';
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo '<!-- sitemap indisponível -->';
}
