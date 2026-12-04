<?php
/**
 * MaxPet — index.php — Roteador central + SEO v2
 * Titles 50-60 chars, descriptions 145-160, marca no fim, keyword no início.
 * Canonical de paginação é próprio. Busca = noindex, follow.
 */
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/seo.php';

$rota = $_GET['rota'] ?? 'home';
$slug = $_GET['slug'] ?? '';
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));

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
        if (!empty($_GET['pet'])) $filtros['tipo_pet'] = $_GET['pet'];
        $destaques = listProdutos($pdo, $filtros, 12, 0, 'desconto');
        $recentes = listProdutos($pdo, $filtros, 12, 0, 'recentes');
        // Antes: 69 caracteres, marca no início, keyword genérica.
        // Depois: 50 caracteres, keyword no início, marca no fim.
        $title = 'Ofertas Pet na Shopee Brasil com Desconto | MaxPet';
        $desc = 'Ofertas pet na Shopee Brasil com desconto e preço monitorado diariamente. Ração, petiscos, higiene, saúde, camas e brinquedos para cães e gatos. Confira!';
        $keywords = 'ofertas pet, ração cachorro oferta, ração gato oferta, brinquedos pet, Shopee Brasil';
        $canonical = SITE_URL . '/';
        include __DIR__ . '/templates/home.php';
        break;

    case 'categoria':
        $cat = getCategoriaBySlug($pdo, $slug);
        if (!$cat) { http_response_code(404); include __DIR__ . '/templates/404.php'; break; }
        $ordem = $_GET['ordem'] ?? 'desconto';
        $filtros = ['categoria_id' => (int) $cat['id']];
        if (!empty($_GET['pet'])) $filtros['tipo_pet'] = $_GET['pet'];
        if (!empty($_GET['preco_max'])) $filtros['preco_max'] = (float) $_GET['preco_max'];
        if (!empty($_GET['avaliacao_min'])) $filtros['avaliacao_min'] = (float) $_GET['avaliacao_min'];
        $total = countProdutos($pdo, $filtros);
        $totalPag = max(1, (int) ceil($total / PRODUCTS_PER_PAGE));
        $pagina = min($pagina, $totalPag);
        $produtos = listProdutos($pdo, $filtros, PRODUCTS_PER_PAGE, ($pagina - 1) * PRODUCTS_PER_PAGE, $ordem);
        $title = titleCategoria($cat, $pagina);
        $desc = $cat['descricao_seo'];
        $keywords = implode(', ', json_decode((string) $cat['keywords_api'], true) ?: []);
        $canonical = SITE_URL . '/categoria/' . $cat['slug'] . ($pagina > 1 ? "/pagina/{$pagina}" : '');
        $faq = faqPorCategoria($cat['slug']);
        include __DIR__ . '/templates/categoria.php';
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
        $relacionados = getOfertasRelacionadas($pdo, (int) $p['categoria_id'], (int) $p['id'], 4);
        // Antes: título cru da Shopee (longo, com spam) + " | MaxPet".
        // Depois: título curto + preço + desconto, máx. 60 caracteres.
        $title = titleOferta($p);
        $desc = descOferta($p);
        $keywords = $p['categoria_nome'] . ', oferta pet Shopee, ' . truncarPalavras((string) $p['titulo'], 40);
        $ogImage = $p['imagem_url'] ?? '';
        $canonical = SITE_URL . '/oferta/' . $p['slug'];
        include __DIR__ . '/templates/oferta.php';
        break;

    case 'loja':
        $loja = getLojaBySlug($pdo, $slug);
        if (!$loja) { http_response_code(404); include __DIR__ . '/templates/404.php'; break; }
        $produtos = listProdutos($pdo, ['loja_id' => (int) $loja['id']], 24, 0, 'desconto');
        $title = otimizarTitle('Ofertas Pet da Loja ' . $loja['nome'] . ' na Shopee');
        $desc = 'Ofertas pet da loja ' . $loja['nome'] . ' na Shopee Brasil com desconto e preço verificado. Avaliação da loja: ' . number_format((float) ($loja['avaliacao'] ?? 0), 1, ',', '.') . ' de 5. Confira!';
        $keywords = 'loja ' . $loja['nome'] . ', ofertas pet Shopee';
        $canonical = SITE_URL . '/loja/' . $loja['slug'];
        include __DIR__ . '/templates/loja.php';
        break;

    case 'busca':
        $q = trim((string) ($_GET['q'] ?? ''));
        $produtos = $q !== '' ? listProdutos($pdo, ['busca' => $q], 24, 0, 'avaliacao') : [];
        $title = $q !== '' ? otimizarTitle('Busca por ' . $q . ' em Ofertas Pet') : 'Buscar Ofertas Pet | MaxPet';
        $desc = 'Resultados da busca por ' . $q . ' em ofertas pet da Shopee Brasil, com preço monitorado.';
        $keywords = '';
        $canonical = SITE_URL . '/busca?q=' . urlencode($q);
        include __DIR__ . '/templates/busca.php';
        break;

    case 'sobre':
        $title = 'Sobre o MaxPet: Ofertas Pet Verificadas na Shopee Brasil';
        $desc = 'O MaxPet cura diariamente ofertas pet da Shopee Brasil: ração, higiene, saúde e brinquedos com avaliação 4,5+, preço monitorado e histórico. Conheça nossa metodologia.';
        $keywords = 'sobre MaxPet, curadoria ofertas pet, metodologia MaxPet';
        $canonical = SITE_URL . '/sobre';
        include __DIR__ . '/templates/sobre.php';
        break;

    case 'como-funciona':
        $title = 'Como Funciona o MaxPet: Ofertas Pet Verificadas na Shopee';
        $desc = 'Entenda como o MaxPet verifica preços na Shopee, filtra ofertas por avaliação e vendas, e atualiza o histórico de preços todos os dias. Sem custo para você.';
        $keywords = 'como funciona MaxPet, ofertas pet verificadas, histórico de preço pet';
        $canonical = SITE_URL . '/como-funciona';
        include __DIR__ . '/templates/como-funciona.php';
        break;

    case 'politica-de-privacidade':
        // Antes: 34 caracteres. Depois: 139, com escopo real.
        $title = 'Política de Privacidade do MaxPet | Ofertas Pet Shopee';
        $desc = 'Política de Privacidade do MaxPet: como coletamos e usamos dados, cookies e links de afiliado Shopee. Leia como protegemos sua privacidade.';
        $keywords = 'política de privacidade MaxPet';
        $canonical = SITE_URL . '/politica-de-privacidade';
        include __DIR__ . '/templates/politica-de-privacidade.php';
        break;

    case '410':
        http_response_code(410);
        $title = 'Oferta Encerrada | MaxPet';
        $desc = 'Esta oferta pet não está mais disponível na Shopee.';
        $canonical = SITE_URL . '/';
        include __DIR__ . '/templates/410.php';
        break;

    default:
        http_response_code(404);
        $title = 'Página Não Encontrada | MaxPet';
        $desc = 'A página que você procurou não existe. Veja as ofertas pet em destaque na Home do MaxPet.';
        $canonical = SITE_URL . '/';
        include __DIR__ . '/templates/404.php';
        break;
}
