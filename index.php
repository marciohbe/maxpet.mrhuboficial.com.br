<?php
/**
 * MaxPet — index.php — Roteador central + SEO/GEO v3
 */
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/search.php';

$rota = $_GET['rota'] ?? 'home';
$slug = $_GET['slug'] ?? '';
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
// Limite razoável para renderização da grade na web (evita HTML pesado se .env tiver batch grande)
$perPage = min(48, max(12, PRODUCTS_PER_PAGE > 100 ? 24 : PRODUCTS_PER_PAGE));

try {
    $pdo = getPDO();
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Site em manutenção. Tente novamente em instantes.';
    exit;
}

$categorias = getCategorias($pdo);

switch ($rota) {
    case 'home':
        $filtros = [];
        if (!empty($_GET['pet'])) {
            $filtros['tipo_pet'] = $_GET['pet'];
            $robotsMeta = 'noindex, follow';
            $homeData = [
                'destaques' => listProdutos($pdo, $filtros, 8, 0, 'comercial'),
                'caesDestaque' => listProdutos($pdo, ['tipo_pet' => 'cao'], 4, 0, 'comercial'),
                'gatosDestaque' => listProdutos($pdo, ['tipo_pet' => 'gato'], 4, 0, 'comercial'),
                'achadinhos' => listProdutos($pdo, ['preco_max' => 60], 4, 0, 'comercial'),
                'maisVendidos' => listProdutos($pdo, $filtros, 4, 0, 'vendas'),
                'recentes' => listProdutos($pdo, $filtros, 4, 0, 'recentes'),
                'guiasHome' => getConteudosEditoriais($pdo, null, 'publicado', 6),
                'subcatsDestaque' => array_slice(getSubcategorias($pdo), 0, 14),
                'totalOfertasAtivas' => countProdutos($pdo),
            ];
        } else {
            $homeData = cacheRemember('home_v3', 600, static function () use ($pdo): array {
                return [
                    'destaques' => listProdutos($pdo, [], 8, 0, 'comercial'),
                    'caesDestaque' => listProdutos($pdo, ['tipo_pet' => 'cao'], 4, 0, 'comercial'),
                    'gatosDestaque' => listProdutos($pdo, ['tipo_pet' => 'gato'], 4, 0, 'comercial'),
                    'achadinhos' => listProdutos($pdo, ['preco_max' => 60], 4, 0, 'comercial'),
                    'maisVendidos' => listProdutos($pdo, [], 4, 0, 'vendas'),
                    'recentes' => listProdutos($pdo, [], 4, 0, 'recentes'),
                    'guiasHome' => getConteudosEditoriais($pdo, null, 'publicado', 6),
                    'subcatsDestaque' => array_slice(getSubcategorias($pdo), 0, 14),
                    'totalOfertasAtivas' => countProdutos($pdo),
                ];
            });
        }
        extract($homeData);

        $title = 'MaxPet | Ofertas Pet e Produtos para Cachorros e Gatos';
        $desc = 'Encontre ofertas de produtos pet, rações, brinquedos, acessórios e itens de higiene para cachorros, gatos e outros animais. Descubra ofertas e economize com o MaxPet.';
        $canonical = SITE_URL . '/';
        include __DIR__ . '/templates/home.php';
        break;

    case 'categoria':
        $cat = getCategoriaBySlug($pdo, $slug);
        if (!$cat) { http_response_code(404); include __DIR__ . '/templates/404.php'; break; }
        $ordem = $_GET['ordem'] ?? 'comercial';
        $filtros = ['categoria_id' => (int) $cat['id']];
        $temFiltroParam = false;
        if (!empty($_GET['pet'])) { $filtros['tipo_pet'] = $_GET['pet']; $temFiltroParam = true; }
        if (!empty($_GET['preco_max'])) { $filtros['preco_max'] = (float) $_GET['preco_max']; $temFiltroParam = true; }
        if (!empty($_GET['avaliacao_min'])) { $filtros['avaliacao_min'] = (float) $_GET['avaliacao_min']; $temFiltroParam = true; }
        if (!empty($_GET['ordem'])) { $temFiltroParam = true; }

        $total = countProdutos($pdo, $filtros);
        $totalPag = max(1, (int) ceil($total / $perPage));
        $pagina = min($pagina, $totalPag);
        $produtos = listProdutos($pdo, $filtros, $perPage, ($pagina - 1) * $perPage, $ordem);
        $subcatsRel = array_values(array_filter(getSubcategorias($pdo), fn($s) => (int) $s['categoria_id'] === (int) $cat['id']));
        $conteudosRel = getConteudosRelacionados($pdo, (int) $cat['id'], null, 3);

        $title = titleCategoria($cat, $pagina);
        $desc = $cat['descricao_seo'];
        $canonical = SITE_URL . '/categoria/' . $cat['slug'] . ($pagina > 1 ? "/pagina/{$pagina}" : '');
        if ($temFiltroParam || $total === 0) {
            $robotsMeta = 'noindex, follow';
        }
        $faq = faqPorCategoria($cat['slug']);
        include __DIR__ . '/templates/categoria.php';
        break;

    case 'hub':
        $path = '/' . trim((string) ($_GET['path'] ?? ''), '/');
        $sub = getSubcategoriaByPath($pdo, $path);
        if (!$sub) { http_response_code(404); include __DIR__ . '/templates/404.php'; break; }

        $ordem = $_GET['ordem'] ?? 'comercial';
        $filtros = [];
        if (in_array($sub['slug'], ['cachorros', 'gatos'], true)) {
            $filtros['tipo_pet'] = $sub['tipo_pet'];
        } else {
            $filtros['subcategoria_slug'] = $sub['slug'];
            if (in_array((string) ($sub['tipo_pet'] ?? ''), ['cao', 'gato'], true)) {
                $filtros['tipo_pet'] = $sub['tipo_pet'];
            }
        }
        $temFiltroParam = false;
        if (!empty($_GET['preco_max'])) { $filtros['preco_max'] = (float) $_GET['preco_max']; $temFiltroParam = true; }
        if (!empty($_GET['avaliacao_min'])) { $filtros['avaliacao_min'] = (float) $_GET['avaliacao_min']; $temFiltroParam = true; }
        if (!empty($_GET['ordem'])) { $temFiltroParam = true; }

        $total = countProdutos($pdo, $filtros);
        $totalPag = max(1, (int) ceil($total / $perPage));
        $pagina = min($pagina, $totalPag);
        $produtos = listProdutos($pdo, $filtros, $perPage, ($pagina - 1) * $perPage, $ordem);

        $parentSlug = $sub['parent_slug'] ?: (in_array($sub['slug'], ['cachorros', 'gatos'], true) ? $sub['slug'] : null);
        $subcatsIrmas = $parentSlug ? getSubcategorias($pdo, $parentSlug) : [];
        $conteudosRel = getConteudosRelacionados($pdo, $sub['categoria_id'] ? (int) $sub['categoria_id'] : null, $sub['slug'], 3);

        $minIndex = max(3, (int) ($sub['min_produtos_index'] ?? 3));
        if ($temFiltroParam || $total < $minIndex) {
            $robotsMeta = 'noindex, follow';
        }

        $title = $sub['meta_title'] . ($pagina > 1 ? " — Pág. {$pagina}" : '');
        $desc = $sub['meta_description'];
        $canonical = SITE_URL . $sub['url_path'] . ($pagina > 1 ? "/pagina/{$pagina}" : '');
        include __DIR__ . '/templates/hub.php';
        break;

    case 'colecao':
        $col = (string) ($_GET['colecao'] ?? 'ofertas');
        $faixa = !empty($_GET['faixa']) ? (int) $_GET['faixa'] : null;
        $ate = !empty($_GET['ate']) ? (float) $_GET['ate'] : null;
        $ordem = $_GET['ordem'] ?? 'comercial';

        $metaMap = [
            'ofertas' => [
                'h1' => 'Ofertas Pet do Dia na Shopee',
                'title' => 'Ofertas Pet do Dia e Produtos com Desconto | MaxPet',
                'desc' => 'Produtos pet em promoção na Shopee Brasil com preço monitorado diariamente, avaliação mínima 4,5 e desconto verificado.',
                'intro' => 'Seleção atualizada das melhores ofertas pet com desconto real e avaliação acima de 4,5 na Shopee.',
                'filtros' => ['apenas_desconto' => true],
                'ordem' => 'desconto',
            ],
            'cupons' => [
                'h1' => 'Descontos e Ofertas Especiais Pet',
                'title' => 'Descontos Pet e Ofertas Verificadas na Shopee | MaxPet',
                'desc' => 'Acompanhe descontos pet ativos na Shopee Brasil com variação de preço monitorada pelo MaxPet.',
                'intro' => 'Produtos pet com redução de preço verificada em relação ao valor original informado na Shopee.',
                'filtros' => ['apenas_desconto' => true],
                'ordem' => 'desconto',
            ],
            'mais-vendidos' => [
                'h1' => 'Produtos Pet Mais Vendidos na Shopee',
                'title' => 'Produtos Pet Mais Vendidos na Shopee | MaxPet',
                'desc' => 'Ranking dos produtos pet mais vendidos na Shopee Brasil com avaliação 4,5+: rações, areias, tapetes, camas e brinquedos.',
                'intro' => 'Os itens pet com maior volume de vendas comprovadas e avaliação elevada entre tutores brasileiros.',
                'filtros' => [],
                'ordem' => 'vendas',
            ],
            'achadinhos' => [
                'h1' => 'Achadinhos Pet Baratos na Shopee',
                'title' => 'Melhores Achadinhos Pet da Shopee até R$ 60 | MaxPet',
                'desc' => 'Acessórios pet baratos e achadinhos úteis na Shopee Brasil com avaliação 4,5+ e ótimo custo-benefício.',
                'intro' => 'Acessórios práticos e econômicos para cães, gatos e pequenos animais com curadoria diária.',
                'filtros' => ['preco_max' => 60],
                'ordem' => 'comercial',
            ],
        ];
        $cfg = $metaMap[$col] ?? $metaMap['ofertas'];
        $filtros = $cfg['filtros'];
        $limitePreco = $faixa ?: $ate;
        if ($faixa && in_array($faixa, [50, 100, 200], true)) {
            $filtros = ['preco_max' => (float) $faixa];
        } elseif ($ate !== null && $ate > 0) {
            $filtros['preco_max'] = $ate;
            $robotsMeta = 'noindex, follow';
        }
        $ordemUse = $_GET['ordem'] ?? ($faixa ? 'comercial' : $cfg['ordem']);
        if (!empty($_GET['ordem'])) {
            $robotsMeta = 'noindex, follow';
        }
        $total = countProdutos($pdo, $filtros);
        $totalPag = max(1, (int) ceil($total / $perPage));
        $pagina = min($pagina, $totalPag);
        $produtos = listProdutos($pdo, $filtros, $perPage, ($pagina - 1) * $perPage, $ordemUse);

        if ($faixa && in_array($faixa, [50, 100, 200], true)) {
            $title = "Produtos Pet até R$ {$faixa} em Oferta na Shopee | MaxPet";
            $desc = "Melhores produtos e acessórios pet até R$ {$faixa} na Shopee Brasil com avaliação 4,5+ e preço verificado diariamente.";
            $canonical = SITE_URL . "/ofertas/ate-{$faixa}" . ($pagina > 1 ? "/pagina/{$pagina}" : '');
        } else {
            $title = $ate ? "Produtos Pet até R$ " . (int) $ate . " em Oferta | MaxPet" : $cfg['title'];
            $desc = $cfg['desc'];
            $canonical = SITE_URL . '/' . $col . ($pagina > 1 ? "/pagina/{$pagina}" : '');
        }
        $ate = $limitePreco ? (float) $limitePreco : null;
        include __DIR__ . '/templates/colecao.php';
        break;

    case 'editorial_lista':
        $tipoPl = (string) ($_GET['tipo'] ?? 'guias');
        $tipoSing = match ($tipoPl) {
            'comparativos' => 'comparativo',
            'artigos' => 'artigo',
            default => 'guia',
        };
        $itens = getConteudosEditoriais($pdo, $tipoSing, 'publicado', 50);
        // Se comparativos ou artigos ainda tiverem poucos publicados, também mostra os guias relacionados na listagem ou mantém limpo
        $titulosMap = [
            'guias' => ['h1' => 'Guias de Compra de Produtos Pet', 'title' => 'Guias de Compra Pet: Como Escolher Melhor | MaxPet', 'desc' => 'Guias práticos e imparciais para escolher fontes de água, areia higiênica, camas, arranhadores, tapetes e acessórios pet.'],
            'comparativos' => ['h1' => 'Comparativos de Produtos Pet', 'title' => 'Comparativos de Produtos Pet na Shopee | MaxPet', 'desc' => 'Tabelas comparativas claras entre tipos de fontes, areias, comedouros e acessórios pet para ajudar sua decisão.'],
            'artigos' => ['h1' => 'Artigos e Dicas para Tutores', 'title' => 'Artigos sobre Cuidados e Economia Pet | MaxPet', 'desc' => 'Conteúdos informativos sobre rotina, higiene, enriquecimento ambiental e economia na compra de itens pet.'],
        ];
        $tm = $titulosMap[$tipoPl] ?? $titulosMap['guias'];
        $title = $tm['title'];
        $desc = $tm['desc'];
        $canonical = SITE_URL . '/' . $tipoPl;
        if (empty($itens)) {
            $robotsMeta = 'noindex, follow';
        }
        include __DIR__ . '/templates/editorial-lista.php';
        break;

    case 'editorial_detalhe':
        $tipoPl = (string) ($_GET['tipo'] ?? 'guias');
        $tipoSing = match ($tipoPl) {
            'comparativos' => 'comparativo',
            'artigos' => 'artigo',
            default => 'guia',
        };
        $ed = getConteudoBySlug($pdo, $slug, $tipoSing) ?: getConteudoBySlug($pdo, $slug, null);
        if (!$ed) { http_response_code(404); include __DIR__ . '/templates/404.php'; break; }

        $filtrosProd = [];
        if (!empty($ed['subcategoria_slug']) && !in_array($ed['subcategoria_slug'], ['cachorros', 'gatos', 'achadinhos'], true)) {
            $filtrosProd['subcategoria_slug'] = $ed['subcategoria_slug'];
        } elseif (!empty($ed['categoria_id'])) {
            $filtrosProd['categoria_id'] = (int) $ed['categoria_id'];
        } elseif (!empty($ed['cluster_id'])) {
            $filtrosProd['cluster_id'] = (int) $ed['cluster_id'];
        }
        $produtosRel = listProdutos($pdo, $filtrosProd, 8, 0, 'comercial');
        $outrosGuias = getConteudosEditoriais($pdo, null, 'publicado', 6);

        $title = $ed['meta_title'] ?: otimizarTitle($ed['titulo']);
        $desc = $ed['meta_description'] ?: $ed['resumo_direto'];
        $canonical = SITE_URL . '/' . $tipoPl . '/' . $ed['slug'];
        include __DIR__ . '/templates/editorial-detalhe.php';
        break;

    case 'oferta':
        $p = getProdutoBySlug($pdo, $slug);
        if (!$p) { http_response_code(404); include __DIR__ . '/templates/404.php'; break; }
        if ((int) $p['ativo'] === 0) {
            if (!empty($p['categoria_slug'])) {
                header('Location: ' . SITE_URL . '/categoria/' . $p['categoria_slug'], true, 301);
                exit;
            }
            http_response_code(410);
            include __DIR__ . '/templates/410.php';
            break;
        }
        $historico = getHistoricoPrecos($pdo, (int) $p['id'], 30);
        $relacionados = getOfertasRelacionadas($pdo, (int) $p['categoria_id'], (int) $p['id'], 4, $p['subcategoria_slug'] ?? null);
        $conteudosRel = getConteudosRelacionados($pdo, (int) $p['categoria_id'], $p['subcategoria_slug'] ?? null, 3);
        $subInfo = !empty($p['subcategoria_slug'])
            ? $pdo->query("SELECT nome, url_path FROM subcategorias WHERE slug=" . $pdo->quote((string) $p['subcategoria_slug']) . " LIMIT 1")->fetch()
            : null;

        $idxMeta = produtoIndexacaoMeta($pdo, $p);
        $robotsMeta = $idxMeta['robots'];
        $guiaOferta = guiaContextualOferta($p);

        $title = titleOferta($p);
        $desc = descOferta($p);
        $ogImage = $p['imagem_url'] ?? '';
        $canonical = $idxMeta['canonical'];
        include __DIR__ . '/templates/oferta.php';
        break;

    case 'loja':
        $loja = getLojaBySlug($pdo, $slug);
        if (!$loja) { http_response_code(404); include __DIR__ . '/templates/404.php'; break; }
        $totalLoja = countProdutos($pdo, ['loja_id' => (int) $loja['id']]);
        if ($totalLoja < 5) {
            $robotsMeta = 'noindex, follow';
        }
        $produtos = listProdutos($pdo, ['loja_id' => (int) $loja['id']], 24, 0, 'comercial');
        $title = otimizarTitle('Ofertas Pet da Loja ' . $loja['nome'] . ' na Shopee');
        $desc = 'Ofertas pet da loja ' . $loja['nome'] . ' na Shopee Brasil com preço verificado. Avaliação da loja: ' . number_format((float) ($loja['avaliacao'] ?? 0), 1, ',', '.') . ' de 5.';
        $canonical = SITE_URL . '/loja/' . $loja['slug'];
        include __DIR__ . '/templates/loja.php';
        break;

    case 'mapa_do_site':
        $subcatsMapa = getSubcategorias($pdo);
        $guiasMapa = getConteudosEditoriais($pdo, null, 'publicado', 100);
        $prodsIdx = cacheRemember('mapa_prods_idx', 900, static fn() => getProdutosIndexaveisLista($pdo));
        $porPagMapa = 120;
        $totalMapa = count($prodsIdx);
        $totalPagMapa = max(1, (int) ceil($totalMapa / $porPagMapa));
        $pagina = min($pagina, $totalPagMapa);
        $prodsMapa = array_slice($prodsIdx, ($pagina - 1) * $porPagMapa, $porPagMapa);

        $title = $pagina > 1
            ? "Mapa do Site — Ofertas Verificadas Pág. {$pagina} | MaxPet"
            : 'Mapa do Site: Categorias, Guias e Ofertas Pet | MaxPet';
        $desc = 'Navegue por todas as categorias, subcategorias, guias de compra, comparativos e ofertas pet verificadas no MaxPet.';
        $canonical = SITE_URL . '/mapa-do-site' . ($pagina > 1 ? "/pagina/{$pagina}" : '');
        include __DIR__ . '/templates/mapa-do-site.php';
        break;

    case 'busca':
        $q = trim((string) ($_GET['q'] ?? ''));
        $catFiltro = !empty($_GET['cat']) ? (int) $_GET['cat'] : null;
        $precoMaxFiltro = !empty($_GET['preco_max']) ? (float) $_GET['preco_max'] : null;
        $ordemFiltro = (string) ($_GET['ordem'] ?? 'relevancia');
        $buscaRes = $q !== ''
            ? buscarProdutosSemantico($pdo, $q, ['categoria_id' => $catFiltro, 'preco_max' => $precoMaxFiltro], 24, 0, $ordemFiltro)
            : ['total' => 0, 'produtos' => [], 'termos_destaque' => [], 'sugestao' => null, 'corrigido_de' => null];
        $produtos = $buscaRes['produtos'];
        $title = $q !== '' ? otimizarTitle('Busca por ' . $q . ' em Ofertas Pet') : 'Buscar Ofertas Pet | MaxPet';
        $desc = 'Resultados da busca por ' . $q . ' em ofertas pet da Shopee Brasil, com preço monitorado.';
        $canonical = SITE_URL . '/busca';
        $robotsMeta = 'noindex, follow';
        include __DIR__ . '/templates/busca.php';
        break;

    case 'sobre':
    case 'como-funciona':
    case 'politica-de-privacidade':
    case 'termos-de-uso':
    case 'politica-editorial':
    case 'divulgacao-de-afiliados':
    case 'contato':
    case 'como-selecionamos-produtos':
    case 'como-atualizamos-precos':
        $instMeta = [
            'sobre' => ['Sobre o MaxPet: Ofertas Pet Verificadas na Shopee Brasil', 'O MaxPet cura diariamente ofertas pet da Shopee Brasil: ração, higiene, saúde e brinquedos com avaliação 4,5+ e histórico de preço.'],
            'como-funciona' => ['Como Funciona o MaxPet: Ofertas Pet Verificadas na Shopee', 'Entenda como o MaxPet verifica preços na Shopee, filtra ofertas por avaliação e vendas e atualiza o histórico de preços diariamente.'],
            'politica-de-privacidade' => ['Política de Privacidade do MaxPet | Ofertas Pet Shopee', 'Política de Privacidade do MaxPet: uso de cookies, medição anônima conforme LGPD e links de afiliado Shopee.'],
            'termos-de-uso' => ['Termos de Uso do Portal MaxPet | Ofertas Pet', 'Termos de Uso do MaxPet: condições de navegação, isenção sobre variação de preços na Shopee e natureza de curadoria de afiliados.'],
            'politica-editorial' => ['Política Editorial e Metodologia de Conteúdo | MaxPet', 'Conheça a política editorial do MaxPet: critérios de imparcialidade, revisão factual, atualização de guias e separação entre conteúdo e comissão.'],
            'divulgacao-de-afiliados' => ['Divulgação de Afiliados Shopee | Transparência MaxPet', 'Transparência sobre o Programa de Afiliados da Shopee no MaxPet: como somos remunerados sem custo extra para o consumidor.'],
            'contato' => ['Contato e Suporte Editorial | MaxPet', 'Entre em contato com a equipe do MaxPet para dúvidas, correções editoriais ou solicitações relacionadas à privacidade.'],
            'como-selecionamos-produtos' => ['Como Selecionamos Produtos Pet na Shopee | MaxPet', 'Critérios técnicos do MaxPet para curadoria de ofertas pet: avaliação mínima, histórico de vendas, classificação semântica e filtros anti-spam.'],
            'como-atualizamos-precos' => ['Como Atualizamos Preços e Ofertas Diariamente | MaxPet', 'Entenda a frequência das rotinas automáticas do MaxPet via Shopee Affiliate Open API, histórico de preços e inativação de itens indisponíveis.'],
        ];
        [$title, $desc] = $instMeta[$rota];
        $canonical = SITE_URL . '/' . $rota;
        $tplDedicated = __DIR__ . '/templates/' . $rota . '.php';
        if (is_file($tplDedicated)) {
            include $tplDedicated;
        } else {
            $paginaInst = $rota;
            include __DIR__ . '/templates/institucional.php';
        }
        break;

    case '410':
        http_response_code(410);
        $title = 'Oferta Encerrada | MaxPet';
        $desc = 'Esta oferta pet não está mais disponível na Shopee.';
        $canonical = SITE_URL . '/';
        $robotsMeta = 'noindex, follow';
        include __DIR__ . '/templates/410.php';
        break;

    default:
        http_response_code(404);
        $title = 'Página Não Encontrada | MaxPet';
        $desc = 'A página que você procurou não existe. Veja as ofertas pet em destaque na Home do MaxPet.';
        $canonical = SITE_URL . '/';
        $robotsMeta = 'noindex, follow';
        include __DIR__ . '/templates/404.php';
        break;
}
