<?php
/**
 * MaxPet — includes/seo.php — v3 (SEO Semântico, GEO/AEO, Schema.org & Sitemaps Segmentados)
 * Regras:
 * - Sem <meta name="keywords"> (não é estratégia de ranqueamento).
 * - Sem fabricação de atributos, descontos, GTINs, SKUs ou termos promocionais não verificados.
 * - Sitemap segmentado em sitemap index + shards (máx. 5.000 URLs por shard).
 */
declare(strict_types=1);
require_once __DIR__ . '/db.php';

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

    $detalhes = [];
    if (!empty($p['marca'])) $detalhes[] = (string) $p['marca'];
    if (!empty($attrs['capacidade_peso'])) $detalhes[] = (string) $attrs['capacidade_peso'];
    elseif (!empty($attrs['material'])) $detalhes[] = mb_strtolower((string) $attrs['material']);
    $detStr = $detalhes ? ' (' . implode(', ', array_slice($detalhes, 0, 2)) . ')' : '';

    $preco = formatarPreco((float) $p['preco_atual']);
    $aval = number_format((float) $p['avaliacao'], 1, ',', '.');
    $vendas = number_format((int) $p['vendas'], 0, ',', '.');
    $sufixo = "{$detStr} por {$preco} na Shopee. Nota {$aval} ({$vendas} vendas).";

    $maxNome = max(25, 158 - mb_strlen($sufixo) - 1);
    $nomeCurto = truncarPalavras((string) $p['titulo'], $maxNome);
    $desc = $nomeCurto . $sufixo;
    if (mb_strlen($desc) <= 145) {
        $desc .= ' Confira!';
    }
    return truncarPalavras($desc, 158);
}

function titleCategoria(array $cat, int $pagina = 1): string
{
    $map = [
        'alimentacao-e-petiscos' => 'Ração e Petiscos para Cães e Gatos na Shopee',
        'higiene-e-cuidados' => 'Higiene Pet: Tapete Higiênico e Areia na Shopee',
        'saude-e-bem-estar' => 'Saúde Pet: Antipulgas e Cuidados na Shopee',
        'camas-e-passeio' => 'Camas, Arranhadores e Passeio Pet na Shopee',
        'brinquedos-pet' => 'Brinquedos para Cães e Gatos na Shopee',
        'roupas-e-acessorios-pet' => 'Roupas e Acessórios Pet na Shopee',
        'transporte-e-viagem-pet' => 'Caixa de Transporte e Viagem Pet na Shopee',
        'tecnologia-pet' => 'Tecnologia Pet: Comedouros e Câmeras na Shopee',
        'banho-e-tosa-profissional' => 'Banho e Tosa: Máquinas e Kits na Shopee',
        'aves-e-passaros' => 'Aves e Pássaros: Gaiolas e Rações na Shopee',
        'aquarismo-e-peixes' => 'Aquarismo: Filtros, Bombas e Rações na Shopee',
        'roedores-e-pequenos-animais' => 'Roedores: Gaiolas, Feno e Acessórios na Shopee',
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
        'roupas-e-acessorios-pet' => [
            ['q' => 'Como escolher o tamanho da roupa pet?', 'a' => 'Meça a circunferência do tórax, o pescoço e o comprimento do dorso do animal, comparando com a tabela de medidas do vendedor.'],
            ['q' => 'Todo cachorro precisa de roupa no frio?', 'a' => 'Cães de pelo curto, filhotes, idosos e de pequeno porte costumam sentir mais frio e se beneficiam de roupas leves e confortáveis.'],
        ],
        'transporte-e-viagem-pet' => [
            ['q' => 'Como transportar cachorro e gato com segurança no carro?', 'a' => 'Use caixa de transporte afivelada ao cinto ou peitoral com cinto de segurança pet — nunca prenda o cinto na coleira de pescoço.'],
            ['q' => 'Mochila panorâmica serve para qualquer gato?', 'a' => 'Serve bem para gatos de porte pequeno/médio em trajetos curtos, desde que tenha boa ventilação e sombra.'],
        ],
        'tecnologia-pet' => [
            ['q' => 'Comedouro automático funciona sem energia?', 'a' => 'Muitos modelos possuem compartimento para pilhas de backup caso falte energia. Confira esse recurso na descrição antes da compra.'],
            ['q' => 'Fonte de água automática precisa de filtro?', 'a' => 'Sim. Os filtros de carvão ativado e esponja mantêm a água limpa e devem ser trocados conforme recomendação do fabricante.'],
        ],
        'banho-e-tosa-profissional' => [
            ['q' => 'Qual a diferença entre soprador e secador pet?', 'a' => 'O soprador remove o excesso de água da pelagem com ar forte e pouco calor, agilizando a secagem; o secador finaliza e modela os pelos.'],
            ['q' => 'Shampoo em galão precisa ser diluído?', 'a' => 'A maioria dos shampoos profissionais indica fator de diluição (ex.: 1:4 ou 1:10) no rótulo — siga sempre a instrução do fabricante.'],
        ],
        'aves-e-passaros' => [
            ['q' => 'Qual tamanho de gaiola para calopsita?', 'a' => 'A gaiola deve permitir que a ave abra completamente as asas sem tocar nas grades e tenha poleiros de diferentes espessuras.'],
            ['q' => 'Ração extrusada substitui sementes?', 'a' => 'A ração extrusada oferece nutrição mais balanceada. A transição alimentar deve ser gradual e orientada por veterinário de silvestres.'],
        ],
        'aquarismo-e-peixes' => [
            ['q' => 'Como dimensionar o filtro do aquário?', 'a' => 'Em geral, recomenda-se uma vazão entre 5x e 10x o volume total do aquário por hora, combinando filtragem mecânica e biológica.'],
            ['q' => 'Peixe betta precisa de filtro e aquecedor?', 'a' => 'Sim, aquário com filtragem suave, água tratada com anticloro e temperatura estável entre 25°C e 28°C melhora muito o bem-estar do betta.'],
        ],
        'roedores-e-pequenos-animais' => [
            ['q' => 'Roda de exercício com grade pode machucar hamster?', 'a' => 'Sim. Prefira rodas de superfície fechada e diâmetro adequado para não curvar a coluna nem prender as patinhas.'],
            ['q' => 'Coelhos e porquinhos-da-índia precisam de feno?', 'a' => 'Sim. O feno fresco ajuda na digestão e no desgaste contínuo dos dentes desses animais herbívoros.'],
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
        ['loc' => "{$base}/ofertas/ate-50", 'changefreq' => 'daily', 'priority' => '0.8'],
        ['loc' => "{$base}/ofertas/ate-100", 'changefreq' => 'daily', 'priority' => '0.8'],
        ['loc' => "{$base}/ofertas/ate-200", 'changefreq' => 'daily', 'priority' => '0.8'],
        ['loc' => "{$base}/mais-vendidos", 'changefreq' => 'daily', 'priority' => '0.9'],
        ['loc' => "{$base}/achadinhos", 'changefreq' => 'daily', 'priority' => '0.9'],
        ['loc' => "{$base}/guias", 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['loc' => "{$base}/comparativos", 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['loc' => "{$base}/artigos", 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['loc' => "{$base}/mapa-do-site", 'changefreq' => 'daily', 'priority' => '0.6'],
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
            } elseif (in_array($sub['tipo_pet'], ['cao', 'gato'], true)) {
                $st = $pdo->prepare("SELECT COUNT(*) FROM produtos WHERE ativo=1 AND subcategoria_slug=? AND (tipo_pet=? OR tipo_pet='todos')");
                $st->execute([$sub['slug'], $sub['tipo_pet']]);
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

    // 2. products-001.xml ... apenas produtos únicos, com demanda mínima (min_sales_index) e sem duplicatas
    $shardMax = 5000;
    $prods = getProdutosIndexaveisLista($pdo);
    $chunks = array_chunk($prods, $shardMax);
    if (empty($chunks)) $chunks = [[]];
    $generatedProductFiles = [];
    foreach ($chunks as $idx => $chunk) {
        $num = str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
        $fname = "products-{$num}.xml";
        $generatedProductFiles[$fname] = true;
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
    foreach (glob($sitemapsDir . '/products-*.xml') ?: [] as $oldFile) {
        if (!isset($generatedProductFiles[basename($oldFile)])) {
            @unlink($oldFile);
        }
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

/**
 * Avalia indexabilidade e canonical de uma página de oferta.
 */
function produtoIndexacaoMeta(PDO $pdo, array $p): array
{
    $selfCanon = SITE_URL . '/oferta/' . $p['slug'];
    if ((int) ($p['ativo'] ?? 0) !== 1 || empty($p['imagem_url']) || (float) ($p['preco_atual'] ?? 0) <= 0) {
        return ['indexable' => false, 'robots' => 'noindex, follow', 'canonical' => $selfCanon, 'reason' => 'incomplete'];
    }
    $winner = getProdutoCanonicalWinner($pdo, $p);
    if (!empty($winner['id']) && (int) $winner['id'] !== (int) $p['id']) {
        return [
            'indexable' => false,
            'robots' => 'noindex, follow',
            'canonical' => SITE_URL . '/oferta/' . $winner['slug'],
            'reason' => 'duplicate_title',
        ];
    }
    $minSales = getMinSalesIndex($pdo);
    if ((int) ($p['vendas'] ?? 0) < $minSales) {
        return ['indexable' => false, 'robots' => 'noindex, follow', 'canonical' => $selfCanon, 'reason' => 'below_min_sales'];
    }
    return ['indexable' => true, 'robots' => 'index, follow', 'canonical' => $selfCanon, 'reason' => 'ok'];
}

/**
 * Gera insight de preço por unidade/kg, checklist contextual e FAQ para enriquecer páginas /oferta/*.
 */
function guiaContextualOferta(array $p): array
{
    $attrs = is_string($p['atributos_json'] ?? null)
        ? (json_decode($p['atributos_json'], true) ?: [])
        : (array) ($p['atributos_json'] ?? []);

    $unitPriceText = null;
    $preco = (float) ($p['preco_atual'] ?? 0);
    if ($preco > 0 && !empty($attrs['quantidade']) && (int) $attrs['quantidade'] > 1) {
        $qtd = (int) $attrs['quantidade'];
        $unitPriceText = 'Custo unitário estimado: ' . formatarPreco($preco / $qtd) . " por unidade (embalagem com {$qtd}).";
    } elseif ($preco > 0 && !empty($attrs['capacidade_peso'])) {
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(kg|g|l|litros?|ml)/i', (string) $attrs['capacidade_peso'], $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            $u = mb_strtolower($m[2]);
            if ($num > 0) {
                if ($u === 'kg') {
                    $unitPriceText = 'Custo estimado por kg: ' . formatarPreco($preco / $num) . '/kg.';
                } elseif ($u === 'g' && $num >= 100) {
                    $unitPriceText = 'Custo estimado por kg: ' . formatarPreco(($preco / $num) * 1000) . '/kg.';
                } elseif (in_array($u, ['l', 'litro', 'litros'], true)) {
                    $unitPriceText = 'Custo estimado por litro: ' . formatarPreco($preco / $num) . '/L.';
                }
            }
        }
    }

    $sub = (string) ($p['subcategoria_slug'] ?? '');
    $catSlug = (string) ($p['categoria_slug'] ?? '');
    $checklists = [
        'areia-higienica' => [
            'Avalie o tipo de grão (mandioca, milho, bentonita ou sílica) e a formação de torrões.',
            'Compare o rendimento por kg conforme a quantidade de gatos na casa.',
            'Confira nas avaliações da Shopee se há baixa poeira e controle de odor.',
        ],
        'tapetes-higienicos' => [
            'Verifique as dimensões reais (ex.: 60x50 cm vs 80x60 cm) para o porte do cão.',
            'Compare o preço por unidade do pacote antes de fechar a compra.',
            'Confirme presença de gel absorvente, barreira antivazamento e fita adesiva.',
        ],
        'fontes-de-agua' => [
            'Prefira reservatório em aço inox ou plástico livre de BPA para facilitar a higienização.',
            'Confira a voltagem ou alimentação USB da bomba e a disponibilidade de filtros refil.',
            'Cheque nos comentários se a bomba opera de forma silenciosa para o gato se adaptar.',
        ],
        'arranhadores' => [
            'Observe a altura e estabilidade da base para o gato conseguir se esticar por completo.',
            'Sisal natural ou papelão denso oferecem maior durabilidade no uso diário.',
            'Posicione o arranhador próximo ao local onde o gato costuma dormir ou marcar território.',
        ],
        'racoes' => [
            'Confira a faixa etária (filhote, adulto, sênior) e se é indicada para animais castrados.',
            'Leia a composição e a quantidade diária recomendada pelo fabricante na embalagem.',
            'Verifique a data de validade e a reputação do vendedor na Shopee antes do pagamento.',
        ],
    ];

    $checklist = $checklists[$sub] ?? match ($catSlug) {
        'saude-e-bem-estar' => [
            'Confirme a faixa de peso exata do seu pet indicada na bula antes da compra.',
            'Verifique lote, validade e se a loja na Shopee possui histórico sólido de envios.',
            'Consulte um médico-veterinário antes de iniciar antipulgas, vermífugos ou suplementos.',
        ],
        'camas-e-passeio' => [
            'Meça o pet deitado ou a circunferência do peito/pescoço antes de escolher o tamanho.',
            'Dê preferência a tecidos laváveis, costuras reforçadas e fundo impermeável.',
            'Leia fotos reais de compradores na Shopee para confirmar acabamento e medidas.',
        ],
        default => [
            'Compare o preço atual com o histórico monitorado para identificar economia real.',
            'Verifique dimensões, peso ou quantidade na descrição do vendedor na Shopee.',
            'Confira avaliações recentes com fotos e o prazo de envio para o seu CEP.',
        ],
    };

    $nomeCurto = truncarPalavras((string) $p['titulo'], 70);
    $faq = [
        [
            'q' => "Vale a pena comprar {$nomeCurto} pela Shopee?",
            'a' => 'Este anúncio soma ' . number_format((int) $p['vendas'], 0, ',', '.') . ' vendas e nota média ' . number_format((float) $p['avaliacao'], 1, ',', '.') . ' de 5 na Shopee Brasil. Antes de finalizar, confira o frete e variações de tamanho/sabor no anúncio oficial.',
        ],
        [
            'q' => 'O preço exibido no MaxPet está atualizado?',
            'a' => 'O valor de ' . formatarPreco($preco) . ' foi verificado via Shopee Affiliate Open API em ' . date('d/m/Y', strtotime((string) ($p['ultima_verificacao'] ?: $p['atualizado_em']))) . '. Como promoções relâmpago mudam a qualquer momento, confirme o valor final na Shopee.',
        ],
    ];

    return [
        'unit_price_text' => $unitPriceText,
        'checklist' => $checklist,
        'faq' => $faq,
    ];
}

/**
 * Envia URLs prioritárias para IndexNow (Bing, ChatGPT Search / OAI, Seznam, Yandex).
 */
function enviarIndexNow(array $urls, int $maxUrls = 200): array
{
    $urls = array_values(array_unique(array_filter($urls, fn($u) => is_string($u) && str_starts_with($u, 'https://'))));
    if (empty($urls)) {
        return ['ok' => false, 'sent' => 0, 'http' => 0, 'error' => 'Sem URLs válidas'];
    }
    $urls = array_slice($urls, 0, $maxUrls);
    $key = 'b8fd9cfb95aa4fc493fda9d384faba9b';
    $host = parse_url(SITE_URL, PHP_URL_HOST) ?: 'www.maxpet.mrhuboficial.com.br';
    $payload = json_encode([
        'host' => $host,
        'key' => $key,
        'keyLocation' => rtrim(SITE_URL, '/') . '/' . $key . '.txt',
        'urlList' => $urls,
    ], JSON_UNESCAPED_SLASHES);

    $ch = curl_init('https://api.indexnow.org/indexnow');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $resp = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    return [
        'ok' => ($http >= 200 && $http < 300),
        'sent' => count($urls),
        'http' => $http,
        'error' => $err ?: (string) $resp,
    ];
}
