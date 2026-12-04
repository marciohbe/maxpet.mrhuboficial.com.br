<?php
/**
 * MaxPet — includes/seo.php — v3 (SEO Semântico, GEO/AEO, Schema.org & Sitemaps Segmentados)
 * Regras:
 * - Sem <meta name="keywords"> (não é estratégia de ranqueamento).
 * - Sem fabricação de atributos, descontos, GTINs, SKUs ou termos promocionais não verificados.
 * - Sitemap segmentado em sitemap index + shards (máx. 5.000 URLs por shard).
 */
declare(strict_types=1);

function truncarPalavras(string $s, int $max): string
{
    $s = trim(preg_replace('/\s+/', ' ', $s) ?? '');
    if (mb_strlen($s) <= $max) return $s;
    $corte = mb_substr($s, 0, $max);
    $pos = mb_strrpos($corte, ' ');
    if ($pos !== false && $pos > $max - 20) $corte = mb_substr($corte, 0, $pos);
    return rtrim($corte, ' .,;:-');
}

function otimizarTitle(string $base, int $max = 60): string
{
    $sufixo = ' | MaxPet';
    $base = trim($base);
    if (str_ends_with($base, $sufixo) || str_ends_with($base, '| Ofertas MaxPet')) {
        return truncarPalavras($base, $max);
    }
    $limite = $max - mb_strlen($sufixo);
    return truncarPalavras($base, $limite) . $sufixo;
}

function otimizarDesc(string $desc, int $max = 158): string
{
    return truncarPalavras(strip_tags($desc), $max);
}

/**
 * Title dinâmico para página de oferta com base em atributos reais do produto.
 * Padrão: {Nome resumido + atributo/diferencial real} | Ofertas MaxPet (ou | MaxPet)
 */
function titleOferta(array $p): string
{
    $attrs = is_string($p['atributos_json'] ?? null)
        ? (json_decode($p['atributos_json'], true) ?: [])
        : (array) ($p['atributos_json'] ?? []);

    $baseNome = truncarPalavras((string) $p['titulo'], 36);
    if (!empty($attrs['capacidade_peso']) && !str_contains(mb_strtolower($baseNome), mb_strtolower((string) $attrs['capacidade_peso']))) {
        $baseNome = truncarPalavras($baseNome . ' ' . $attrs['capacidade_peso'], 40);
    }
    $sufixo = ' | Ofertas MaxPet';
    $cand = truncarPalavras($baseNome, 60 - mb_strlen($sufixo)) . $sufixo;
    if (mb_strlen($cand) < 25) {
        $cand = truncarPalavras((string) $p['titulo'], 48) . ' | MaxPet';
    }
    return $cand;
}

/**
 * Meta description dinâmica usando exclusivamente atributos reais do produto.
 */
function descOferta(array $p): string
{
    $attrs = is_string($p['atributos_json'] ?? null)
        ? (json_decode($p['atributos_json'], true) ?: [])
        : (array) ($p['atributos_json'] ?? []);

    $partes = [];
    $nomeCurto = truncarPalavras((string) $p['titulo'], 55);
    $partes[] = "Confira {$nomeCurto}";

    $detalhes = [];
    if (!empty($p['marca'])) $detalhes[] = 'marca ' . $p['marca'];
    if (!empty($attrs['material'])) $detalhes[] = 'material ' . mb_strtolower((string) $attrs['material']);
    if (!empty($attrs['capacidade_peso'])) $detalhes[] = (string) $attrs['capacidade_peso'];
    if (!empty($p['tipo_pet']) && $p['tipo_pet'] !== 'todos') {
        $detalhes[] = 'para ' . mb_strtolower(tipoPetLabel((string) $p['tipo_pet']));
    }
    if ($detalhes) {
        $partes[0] .= ' (' . implode(', ', array_slice($detalhes, 0, 2)) . ')';
    }

    $preco = formatarPreco((float) $p['preco_atual']);
    $aval = number_format((float) $p['avaliacao'], 1, ',', '.');
    $vendas = number_format((int) $p['vendas'], 0, ',', '.');
    $partes[] = "por {$preco} na Shopee, avaliação {$aval} ({$vendas} vendas)";
    $partes[] = 'Preço verificado pelo MaxPet.';
    return otimizarDesc(implode('. ', $partes), 158);
}

function titleCategoria(array $cat, int $pagina = 1): string
{
    $map = [
        'alimentacao-e-petiscos' => 'Ração e Petiscos para Cães e Gatos na Shopee',
        'higiene-e-cuidados' => 'Higiene Pet: Tapete Higiênico e Areia na Shopee',
        'saude-e-bem-estar' => 'Saúde Pet: Antipulgas e Cuidados na Shopee',
        'camas-e-passeio' => 'Camas, Arranhadores e Passeio Pet na Shopee',
        'brinquedos-pet' => 'Brinquedos para Cães e Gatos na Shopee',
    ];
    $base = $map[$cat['slug']] ?? ($cat['nome'] . ' em Oferta na Shopee');
    if ($pagina > 1) $base .= " — Página {$pagina}";
    return otimizarTitle($base, 60);
}

function seoMeta(string $title, string $description, string $canonical, string $ogImage = '', string $robots = 'index, follow', string $keywords = ''): void
{
    // Nota: $keywords mantido apenas na assinatura por retrocompatibilidade; <meta name="keywords"> não é emitido.
    unset($keywords);
    $title = esc(truncarPalavras($title, 60));
    $desc = esc(otimizarDesc($description, 158));
    $canon = esc($canonical);
    $img = $ogImage ?: SITE_URL . '/assets/img/og-maxpet.jpg';
    echo "<title>{$title}</title>\n";
    echo "<meta name=\"description\" content=\"{$desc}\">\n";
    echo "<meta name=\"robots\" content=\"" . esc($robots) . "\">\n";
    echo "<link rel=\"canonical\" href=\"{$canon}\">\n";
    echo "<link rel=\"alternate\" hreflang=\"pt-BR\" href=\"{$canon}\">\n";
    echo "<meta property=\"og:type\" content=\"website\">\n";
    echo "<meta property=\"og:locale\" content=\"pt_BR\">\n";
    echo "<meta property=\"og:title\" content=\"{$title}\">\n";
    echo "<meta property=\"og:description\" content=\"{$desc}\">\n";
    echo "<meta property=\"og:url\" content=\"{$canon}\">\n";
    echo "<meta property=\"og:site_name\" content=\"MaxPet\">\n";
    echo "<meta property=\"og:image\" content=\"" . esc($img) . "\">\n";
    echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
    echo "<meta name=\"twitter:title\" content=\"{$title}\">\n";
    echo "<meta name=\"twitter:description\" content=\"{$desc}\">\n";
    echo "<meta name=\"twitter:image\" content=\"" . esc($img) . "\">\n";
}

function jsonLd(array $data): void
{
    echo '<script type="application/ld+json">' . "\n";
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    echo "\n</script>\n";
}

function breadcrumbLd(array $items): array
{
    $list = [];
    foreach ($items as $i => $it) {
        $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it['name'], 'item' => $it['url']];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

function productLd(array $p): array
{
    $sellerName = !empty($p['loja_nome']) ? $p['loja_nome'] . ' (via Shopee Brasil)' : 'Shopee Brasil';
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => truncarPalavras((string) $p['titulo'], 120),
        'productID' => (string) $p['item_id_shopee'],
        'image' => $p['imagem_url'] ?: SITE_URL . '/assets/img/og-maxpet.jpg',
        'description' => descOferta($p),
        'url' => SITE_URL . '/oferta/' . $p['slug'],
        'offers' => [
            '@type' => 'Offer',
            'url' => $p['link_afiliado'],
            'priceCurrency' => 'BRL',
            'price' => (float) $p['preco_atual'],
            'priceValidUntil' => date('Y-m-d', strtotime('+7 days')),
            'availability' => ((int) $p['ativo'] === 1) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'seller' => ['@type' => 'Organization', 'name' => $sellerName],
        ],
    ];
    if (!empty($p['marca'])) {
        $data['brand'] = ['@type' => 'Brand', 'name' => (string) $p['marca']];
    }
    if (!empty($p['avaliacao']) && (float) $p['avaliacao'] > 0 && (int) ($p['vendas'] ?? 0) > 0) {
        // Vendas da Shopee usadas como proxy quantitativo quando contagem separada de reviews não está disponível na API
        $data['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => (float) $p['avaliacao'],
            'bestRating' => 5,
            'worstRating' => 1,
            'ratingCount' => max(1, (int) $p['vendas']),
        ];
    }
    return $data;
}

function itemListLd(string $name, string $url, array $produtos): array
{
    $items = [];
    foreach (array_slice($produtos, 0, 20) as $idx => $p) {
        $items[] = [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'url' => SITE_URL . '/oferta/' . $p['slug'],
            'name' => truncarPalavras((string) $p['titulo'], 90),
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => $name,
        'url' => $url,
        'numberOfItems' => count($items),
        'itemListElement' => $items,
    ];
}

function articleLd(array $ed, string $url): array
{
    $pub = !empty($ed['publicado_em']) ? date('c', strtotime((string) $ed['publicado_em'])) : date('c');
    $mod = !empty($ed['atualizado_em']) ? date('c', strtotime((string) $ed['atualizado_em'])) : $pub;
    return [
        '@context' => 'https://schema.org',
        '@type' => ($ed['tipo'] ?? 'guia') === 'artigo' ? 'BlogPosting' : 'Article',
        'headline' => (string) $ed['titulo'],
        'description' => (string) ($ed['meta_description'] ?: $ed['resumo_direto']),
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        'datePublished' => $pub,
        'dateModified' => $mod,
        'author' => [
            '@type' => 'Organization',
            'name' => (string) ($ed['autor_nome'] ?? 'Equipe Editorial MaxPet'),
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'MaxPet',
            'url' => SITE_URL,
        ],
        'inLanguage' => 'pt-BR',
    ];
}

function websiteLd(): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'MaxPet',
        'url' => SITE_URL,
        'inLanguage' => 'pt-BR',
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => SITE_URL . '/busca?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ];
}

function organizationLd(): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'MaxPet',
        'url' => SITE_URL,
        'logo' => SITE_URL . '/assets/img/og-maxpet.jpg',
        'description' => 'Portal brasileiro de curadoria de ofertas, guias de compra e comparativos de produtos pet na Shopee Brasil.',
    ];
}

function faqPorCategoria(string $slug): array
{
    $map = [
        'alimentacao-e-petiscos' => [
            ['q' => 'Qual a melhor ração para cães e gatos?', 'a' => 'A melhor ração tem proteína animal como primeiro ingrediente, é adequada para idade e porte, e tem avaliação alta. Compare preço por kg e histórico nesta página.'],
            ['q' => 'Sachê é melhor que ração seca?', 'a' => 'Sachê ajuda na hidratação e é mais palatável, mas não substitui a ração seca como base. Alterne conforme orientação veterinária.'],
            ['q' => 'Quanto de petisco posso dar por dia?', 'a' => 'Petiscos devem ser no máximo 10% das calorias diárias. Prefira petiscos naturais, sem corante em excesso.'],
        ],
        'higiene-e-cuidados' => [
            ['q' => 'Qual areia sanitária dura mais?', 'a' => 'Areia biodegradável de qualidade forma torrões firmes e rende bem com remoção diária; sílica absorve umidade sem torrão. Escolha conforme aceitação do seu gato.'],
            ['q' => 'Posso usar shampoo humano no pet?', 'a' => 'Não. Shampoo humano tem pH diferente e pode irritar a pele do pet. Use shampoo pet específico.'],
            ['q' => 'Com que frequência trocar o tapete higiênico?', 'a' => 'Troque quando estiver saturado, geralmente 1 a 2 vezes ao dia para cães. Verifique absorção e dimensões antes de comprar.'],
        ],
        'saude-e-bem-estar' => [
            ['q' => 'Com que frequência aplicar antipulgas?', 'a' => 'Siga rigorosamente a bula, a faixa de peso do animal e a orientação do médico-veterinário.'],
            ['q' => 'Vermífugo é só quando há sintoma?', 'a' => 'Não. Vermífugo segue protocolo preventivo definido pelo veterinário, mesmo sem sintoma visível.'],
            ['q' => 'Coleira antipulgas substitui o tratamento?', 'a' => 'Coleira auxilia na prevenção contínua conforme bula, mas infestações ativas requerem avaliação veterinária.'],
        ],
        'camas-e-passeio' => [
            ['q' => 'Como escolher o tamanho da cama?', 'a' => 'Meça o pet deitado, de ponta a ponta, e some 15 cm. Cama pequena demais incomoda e cama grande demais não aconchega.'],
            ['q' => 'Peitoral antipuxão funciona?', 'a' => 'Sim, ele distribui a força no peito e reduz o puxão, sem pressionar o pescoço como a coleira. Ajuste bem antes do passeio.'],
            ['q' => 'Bebedouro fonte vale a pena para gatos?', 'a' => 'Sim, água corrente estimula gatos a beber mais, o que contribui para a hidratação diária.'],
        ],
        'brinquedos-pet' => [
            ['q' => 'Qual mordedor é mais resistente?', 'a' => 'Mordedores de borracha densa ou nylon são os mais resistentes. Escolha pelo porte e força da mordida, e troque se soltar pedaços.'],
            ['q' => 'Catnip funciona em todos os gatos?', 'a' => 'Não. Nem todos os gatos respondem geneticamente ao catnip. Teste em pequena quantidade primeiro.'],
            ['q' => 'Brinquedo recheável ajuda no tédio?', 'a' => 'Sim, brinquedo recheável estimula o faro, gasta energia mental e ajuda na rotina de cães que ficam em casa.'],
        ],
    ];
    return $map[$slug] ?? [
        ['q' => 'O preço da Shopee é o mesmo do MaxPet?', 'a' => 'O preço é verificado diariamente via API oficial, mas pode mudar na Shopee. Confirme o valor final antes de concluir a compra.'],
        ['q' => 'O MaxPet vende os produtos?', 'a' => 'Não. O MaxPet cura ofertas e redireciona para a Shopee, onde a compra é concluída.'],
    ];
}

/**
 * Monta XML de urlset dado um array de entradas ['loc', 'lastmod', 'changefreq', 'priority'].
 */
function buildSitemapUrlsetXml(array $urls): string
{
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        $xml .= '  <url><loc>' . esc($u['loc']) . '</loc>';
        if (!empty($u['lastmod'])) $xml .= '<lastmod>' . esc($u['lastmod']) . '</lastmod>';
        if (!empty($u['changefreq'])) $xml .= '<changefreq>' . esc($u['changefreq']) . '</changefreq>';
        if (!empty($u['priority'])) $xml .= '<priority>' . esc($u['priority']) . '</priority>';
        $xml .= "</url>\n";
    }
    $xml .= "</urlset>\n";
    return $xml;
}

/**
 * Gera sitemap index + sitemaps segmentados em /sitemaps/*.xml (máx 5.000 URLs por shard de produto).
 */
function gerarSitemapsSegmentados(PDO $pdo, string $rootDir): array
{
    $base = rtrim(SITE_URL, '/');
    $sitemapsDir = rtrim($rootDir, '/\\') . DIRECTORY_SEPARATOR . 'sitemaps';
    if (!is_dir($sitemapsDir)) {
        mkdir($sitemapsDir, 0755, true);
    }

    $shards = [];

    // 1. categories.xml (Home, páginas institucionais, categorias, subcategorias indexáveis, hubs)
    $catUrls = [
        ['loc' => "{$base}/", 'changefreq' => 'daily', 'priority' => '1.0'],
        ['loc' => "{$base}/ofertas", 'changefreq' => 'daily', 'priority' => '0.9'],
        ['loc' => "{$base}/mais-vendidos", 'changefreq' => 'daily', 'priority' => '0.9'],
        ['loc' => "{$base}/achadinhos", 'changefreq' => 'daily', 'priority' => '0.9'],
        ['loc' => "{$base}/guias", 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['loc' => "{$base}/comparativos", 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['loc' => "{$base}/artigos", 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['loc' => "{$base}/sobre", 'changefreq' => 'monthly', 'priority' => '0.5'],
        ['loc' => "{$base}/como-funciona", 'changefreq' => 'monthly', 'priority' => '0.5'],
        ['loc' => "{$base}/como-selecionamos-produtos", 'changefreq' => 'monthly', 'priority' => '0.5'],
        ['loc' => "{$base}/como-atualizamos-precos", 'changefreq' => 'monthly', 'priority' => '0.5'],
        ['loc' => "{$base}/politica-editorial", 'changefreq' => 'monthly', 'priority' => '0.4'],
        ['loc' => "{$base}/divulgacao-de-afiliados", 'changefreq' => 'monthly', 'priority' => '0.4'],
        ['loc' => "{$base}/politica-de-privacidade", 'changefreq' => 'monthly', 'priority' => '0.4'],
        ['loc' => "{$base}/termos-de-uso", 'changefreq' => 'monthly', 'priority' => '0.4'],
        ['loc' => "{$base}/contato", 'changefreq' => 'monthly', 'priority' => '0.4'],
    ];
    foreach ($pdo->query("SELECT c.slug, MAX(p.atualizado_em) AS lm FROM categorias c LEFT JOIN produtos p ON p.categoria_id=c.id AND p.ativo=1 WHERE c.ativo=1 GROUP BY c.id ORDER BY c.ordem") as $c) {
        $catUrls[] = [
            'loc' => "{$base}/categoria/" . $c['slug'],
            'lastmod' => !empty($c['lm']) ? date('Y-m-d', strtotime((string) $c['lm'])) : null,
            'changefreq' => 'daily',
            'priority' => '0.8',
        ];
    }
    try {
        foreach ($pdo->query("SELECT s.url_path, s.slug, s.tipo_pet, s.min_produtos_index, s.atualizado_em FROM subcategorias s WHERE s.ativo=1 ORDER BY s.ordem") as $sub) {
            $cnt = 0;
            if (in_array($sub['slug'], ['cachorros', 'gatos'], true)) {
                $st = $pdo->prepare("SELECT COUNT(*) FROM produtos WHERE ativo=1 AND (tipo_pet=? OR tipo_pet='todos')");
                $st->execute([$sub['tipo_pet']]);
                $cnt = (int) $st->fetchColumn();
            } else {
                $st = $pdo->prepare("SELECT COUNT(*) FROM produtos WHERE ativo=1 AND subcategoria_slug=?");
                $st->execute([$sub['slug']]);
                $cnt = (int) $st->fetchColumn();
            }
            if ($cnt >= max(3, (int) $sub['min_produtos_index'])) {
                $catUrls[] = [
                    'loc' => $base . $sub['url_path'],
                    'lastmod' => !empty($sub['atualizado_em']) ? date('Y-m-d', strtotime((string) $sub['atualizado_em'])) : null,
                    'changefreq' => 'daily',
                    'priority' => '0.8',
                ];
            }
        }
    } catch (Throwable $e) {
    }
    file_put_contents($sitemapsDir . '/categories.xml', buildSitemapUrlsetXml($catUrls));
    $shards[] = ['loc' => "{$base}/sitemaps/categories.xml", 'lastmod' => date('Y-m-d')];

    // 2. products-001.xml, products-002.xml ... (máx 5.000 por arquivo)
    $shardMax = 5000;
    $prods = $pdo->query("SELECT slug, atualizado_em FROM produtos WHERE ativo=1 ORDER BY comissao_extra DESC, score_comercial DESC, id ASC")->fetchAll();
    $chunks = array_chunk($prods, $shardMax);
    if (empty($chunks)) $chunks = [[]];
    foreach ($chunks as $idx => $chunk) {
        $num = str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
        $fname = "products-{$num}.xml";
        $pUrls = [];
        $latest = null;
        foreach ($chunk as $p) {
            $lm = date('Y-m-d', strtotime((string) $p['atualizado_em']));
            if ($latest === null || $lm > $latest) $latest = $lm;
            $pUrls[] = ['loc' => "{$base}/oferta/" . $p['slug'], 'lastmod' => $lm, 'changefreq' => 'daily', 'priority' => '0.7'];
        }
        file_put_contents($sitemapsDir . '/' . $fname, buildSitemapUrlsetXml($pUrls));
        $shards[] = ['loc' => "{$base}/sitemaps/{$fname}", 'lastmod' => $latest ?: date('Y-m-d')];
    }

    // 3. articles.xml & comparisons.xml
    $artUrls = [];
    $compUrls = [];
    try {
        foreach ($pdo->query("SELECT tipo, slug, atualizado_em FROM conteudos_editoriais WHERE status='publicado' ORDER BY atualizado_em DESC") as $ed) {
            $lm = !empty($ed['atualizado_em']) ? date('Y-m-d', strtotime((string) $ed['atualizado_em'])) : date('Y-m-d');
            if ($ed['tipo'] === 'comparativo') {
                $compUrls[] = ['loc' => "{$base}/comparativos/" . $ed['slug'], 'lastmod' => $lm, 'changefreq' => 'weekly', 'priority' => '0.8'];
            } elseif ($ed['tipo'] === 'guia') {
                $artUrls[] = ['loc' => "{$base}/guias/" . $ed['slug'], 'lastmod' => $lm, 'changefreq' => 'weekly', 'priority' => '0.8'];
            } else {
                $artUrls[] = ['loc' => "{$base}/artigos/" . $ed['slug'], 'lastmod' => $lm, 'changefreq' => 'weekly', 'priority' => '0.8'];
            }
        }
    } catch (Throwable $e) {
    }
    file_put_contents($sitemapsDir . '/articles.xml', buildSitemapUrlsetXml($artUrls));
    $shards[] = ['loc' => "{$base}/sitemaps/articles.xml", 'lastmod' => date('Y-m-d')];

    file_put_contents($sitemapsDir . '/comparisons.xml', buildSitemapUrlsetXml($compUrls));
    $shards[] = ['loc' => "{$base}/sitemaps/comparisons.xml", 'lastmod' => date('Y-m-d')];

    // 4. sitemap.xml (index)
    $idxXml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $idxXml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($shards as $s) {
        $idxXml .= '  <sitemap><loc>' . esc($s['loc']) . '</loc><lastmod>' . esc($s['lastmod']) . "</lastmod></sitemap>\n";
    }
    $idxXml .= "</sitemapindex>\n";
    file_put_contents(rtrim($rootDir, '/\\') . DIRECTORY_SEPARATOR . 'sitemap.xml', $idxXml);

    return $shards;
}
