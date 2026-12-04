<?php
/**
 * MaxPet — includes/seo.php — v2 (Auditoria SEO/GEO 03/12/2026)
 * Regras aplicadas:
 * - Title: 50-60 caracteres, palavra-chave principal no início, marca no fim.
 * - Description: 145-160 caracteres, com benefício + prova + CTA.
 * - Sem double-escape: index.php passa texto puro, seoMeta() escapa uma vez.
 * - Canonical: paginação tem canonical próprio. Busca = noindex, follow.
 * - OG: locale pt_BR, imagem padrão, twitter:image.
 * - JSON-LD Product: sku = item_id, priceValidUntil +7 dias, availability real.
 */
declare(strict_types=1);

function truncarPalavras(string $s, int $max): string
{
    $s = trim(preg_replace('/\s+/', ' ', $s) ?? '');
    if (mb_strlen($s) <= $max) return $s;
    $corte = mb_substr($s, 0, $max);
    $pos = mb_strrpos($corte, ' ');
    if ($pos !== false && $pos > $max - 20) $corte = mb_substr($corte, 0, $pos);
    return rtrim($corte, ' .,;:');
}

function otimizarTitle(string $base, int $max = 60): string
{
    // Garante " | MaxPet" no fim, sem passar de 60 caracteres.
    $sufixo = ' | MaxPet';
    $base = trim($base);
    if (str_ends_with($base, $sufixo)) return truncarPalavras($base, $max);
    $limite = $max - mb_strlen($sufixo);
    return truncarPalavras($base, $limite) . $sufixo;
}

function otimizarDesc(string $desc, int $max = 155): string
{
    return truncarPalavras(strip_tags($desc), $max);
}

/** Title de oferta: título curto + preço + desconto, máx. 60. */
function titleOferta(array $p): string
{
    $curto = truncarPalavras((string) $p['titulo'], 28);
    $preco = formatarPreco((float) $p['preco_atual']);
    $extra = !empty($p['desconto_percentual']) ? " -{$p['desconto_percentual']}%" : '';
    $base = "{$curto} por {$preco}{$extra}";
    return otimizarTitle($base, 60);
}

function descOferta(array $p): string
{
    $preco = formatarPreco((float) $p['preco_atual']);
    $desc = !empty($p['desconto_percentual']) ? " (-{$p['desconto_percentual']}%)" : '';
    $aval = number_format((float) $p['avaliacao'], 1, ',', '.');
    $txt = truncarPalavras((string) $p['titulo'], 45)
        . " por {$preco}{$desc} na Shopee, avaliação {$aval}, "
        . number_format((int) $p['vendas'], 0, ',', '.')
        . ' vendas. Preço verificado diariamente. Confira antes que esgote!';
    return otimizarDesc($txt, 155);
}

/** Titles de categoria — palavra-chave de busca real, não só nome interno. */
function titleCategoria(array $cat, int $pagina = 1): string
{
    $map = [
        'alimentacao-e-petiscos' => 'Ração para Cães e Gatos em Oferta na Shopee',
        'higiene-e-cuidados' => 'Tapete Higiênico e Areia para Gatos em Oferta',
        'saude-e-bem-estar' => 'Antipulgas para Cães e Gatos em Oferta na Shopee',
        'camas-e-passeio' => 'Cama para Cachorro e Gato em Oferta na Shopee',
        'brinquedos-pet' => 'Brinquedos para Cães e Gatos em Oferta na Shopee',
    ];
    $base = $map[$cat['slug']] ?? ($cat['nome'] . ' em Oferta na Shopee');
    if ($pagina > 1) $base .= " — Página {$pagina}";
    return otimizarTitle($base, 60);
}

function seoMeta(string $title, string $description, string $canonical, string $ogImage = '', string $robots = 'index, follow', string $keywords = ''): void
{
    $title = esc(truncarPalavras($title, 60));
    $desc = esc(otimizarDesc($description, 155));
    $canon = esc($canonical);
    $img = $ogImage ?: SITE_URL . '/assets/img/og-maxpet.jpg';
    echo "<title>{$title}</title>\n";
    echo "<meta name=\"description\" content=\"{$desc}\">\n";
    if ($keywords !== '') echo "<meta name=\"keywords\" content=\"" . esc($keywords) . "\">\n";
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
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => truncarPalavras((string) $p['titulo'], 120),
        'sku' => (string) $p['item_id_shopee'],
        'image' => $p['imagem_url'] ?: SITE_URL . '/assets/img/logo.png',
        'description' => otimizarDesc((string) ($p['resumo_geo'] ?: $p['titulo']), 155),
        'url' => SITE_URL . '/oferta/' . $p['slug'],
        'brand' => ['@type' => 'Brand', 'name' => $p['loja_nome'] ?? 'Shopee'],
        'offers' => [
            '@type' => 'Offer',
            'url' => $p['link_afiliado'],
            'priceCurrency' => 'BRL',
            'price' => (float) $p['preco_atual'],
            'priceValidUntil' => date('Y-m-d', strtotime('+7 days')),
            'availability' => ((int) $p['ativo'] === 1) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'seller' => ['@type' => 'Organization', 'name' => $p['loja_nome'] ?? 'Shopee'],
        ],
    ];
    if (!empty($p['avaliacao']) && (float) $p['avaliacao'] > 0) {
        // Shopee não expõe nº de avaliações separado; vendas é o proxy disponível.
        // Mantido com reviewCount = vendas, documentado na auditoria.
        $data['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => (float) $p['avaliacao'],
            'bestRating' => 5,
            'reviewCount' => max(1, (int) $p['vendas']),
        ];
    }
    return $data;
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
        'logo' => SITE_URL . '/assets/img/logo.png',
        'description' => 'Curadoria diária de ofertas pet da Shopee Brasil, com preço monitorado e avaliação mínima de 4,5.',
        'sameAs' => [],
    ];
}

/** FAQ por categoria — perguntas reais, diferentes por categoria (GEO). */
function faqPorCategoria(string $slug): array
{
    $map = [
        'alimentacao-e-petiscos' => [
            ['q' => 'Qual a melhor ração para cães e gatos?', 'a' => 'A melhor ração tem proteína animal como primeiro ingrediente, é adequada para idade e porte, e tem avaliação alta. Compare preço por kg e histórico nesta página.'],
            ['q' => 'Sachê é melhor que ração seca?', 'a' => 'Sachê ajuda na hidratação e é mais palatável, mas não substitui a ração seca como base. Alterne conforme orientação veterinária.'],
            ['q' => 'Quanto de petisco posso dar por dia?', 'a' => 'Petiscos devem ser no máximo 10% das calorias diárias. Prefira petiscos naturais, sem corante em excesso.'],
        ],
        'higiene-e-cuidados' => [
            ['q' => 'Qual areia sanitária dura mais?', 'a' => 'Areia de sílica costuma durar mais e controlar odor. Areia de madeira é biodegradável. Troque conforme uso e número de gatos.'],
            ['q' => 'Posso usar shampoo humano no pet?', 'a' => 'Não. Shampoo humano tem pH diferente e pode irritar a pele do pet. Use shampoo pet específico.'],
            ['q' => 'Com que frequência trocar o tapete higiênico?', 'a' => 'Troque quando estiver saturado, geralmente 1 vez ao dia para cães. Verifique absorção e tamanho antes de comprar.'],
        ],
        'saude-e-bem-estar' => [
            ['q' => 'Com que frequência aplicar antipulgas?', 'a' => 'Siga a bula e o peso do animal. A maioria é mensal. Em infestação, o veterinário pode indicar tratamento associado.'],
            ['q' => 'Vermífugo é só quando há sintoma?', 'a' => 'Não. Vermífugo segue protocolo preventivo veterinário, mesmo sem sintoma visível.'],
            ['q' => 'Coleira antipulgas substitui o tratamento?', 'a' => 'Não. Coleira ajuda na manutenção, mas não substitui tratamento em infestação ativa.'],
        ],
        'camas-e-passeio' => [
            ['q' => 'Como escolher o tamanho da cama?', 'a' => 'Meça o pet deitado, de ponta a ponta, e some 15 cm. Cama pequena demais incomoda e cama grande demais não aconchega.'],
            ['q' => 'Peitoral antipuxão funciona?', 'a' => 'Sim, ele distribui a força no peito e reduz o puxão, sem pressionar o pescoço como a coleira. Ajuste bem antes do passeio.'],
            ['q' => 'Bebedouro fonte vale a pena para gatos?', 'a' => 'Sim, água corrente estimula gatos a beber mais, o que ajuda na hidratação e na saúde urinária.'],
        ],
        'brinquedos-pet' => [
            ['q' => 'Qual mordedor é mais resistente?', 'a' => 'Mordedores de borracha densa ou nylon são os mais resistentes. Escolha pelo porte e força da mordida, e troque se soltar pedaços.'],
            ['q' => 'Catnip funciona em todos os gatos?', 'a' => 'Não. Cerca de 30% dos gatos não respondem ao catnip por genética. Teste com uma pequena quantidade primeiro.'],
            ['q' => 'Brinquedo recheável ajuda na ansiedade?', 'a' => 'Sim, brinquedo recheável estimula o faro, gasta energia mental e pode reduzir ansiedade e tédio.'],
        ],
    ];
    return $map[$slug] ?? [
        ['q' => 'O preço da Shopee é o mesmo do MaxPet?', 'a' => 'O preço é verificado diariamente via API oficial, mas pode mudar na Shopee. Confirme o valor final antes de concluir a compra.'],
        ['q' => 'O MaxPet vende os produtos?', 'a' => 'Não. O MaxPet cura ofertas e redireciona para a Shopee, onde a compra é concluída.'],
    ];
}
