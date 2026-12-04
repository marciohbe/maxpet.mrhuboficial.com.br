<?php
/**
 * MaxPet — includes/search.php
 * Motor de busca semântica interna: sinônimos, plural/singular,
 * normalização de acentos, tolerância a erros de digitação e autocomplete.
 */
declare(strict_types=1);

require_once __DIR__ . '/classifier.php';

function dicionarioSinonimos(): array
{
    return [
        'cao' => ['cachorro', 'canino'],
        'caes' => ['cachorro', 'cachorros', 'canino'],
        'cachorro' => ['cao', 'caes', 'canino'],
        'cachorros' => ['cachorro', 'cao', 'caes'],
        'gato' => ['felino', 'gatinho'],
        'gatos' => ['gato', 'felino', 'felinos'],
        'felino' => ['gato', 'gatos'],
        'bebedouro' => ['fonte', 'fonte de agua', 'bebedouro automatico'],
        'fonte' => ['bebedouro', 'fonte de agua'],
        'tapete absorvente' => ['tapete higienico'],
        'tapete higienico' => ['tapete absorvente', 'tapete lavavel'],
        'alimentador automatico' => ['comedouro automatico'],
        'comedouro automatico' => ['alimentador automatico'],
        'areia sanitaria' => ['areia higienica', 'granulado'],
        'areia higienica' => ['areia sanitaria', 'biodegradavel', 'pipicat'],
        'arranhador' => ['arranhador para gatos', 'sisal'],
        'petisco' => ['bifinho', 'biscoito', 'ossinho', 'snack'],
        'petiscos' => ['petisco', 'bifinho', 'biscoito', 'snack'],
        'racao' => ['alimento', 'sache'],
        'racoes' => ['racao', 'sache'],
        'antipulgas' => ['simparic', 'bravecto', 'nexgard', 'frontline'],
        'passaro' => ['ave', 'calopsita', 'periquito'],
        'passaros' => ['aves', 'calopsita', 'periquito'],
        'peixe' => ['aquario', 'betta', 'aquarismo'],
        'roedor' => ['hamster', 'coelho', 'porquinho'],
    ];
}

function singularizarToken(string $tok): string
{
    if (mb_strlen($tok, 'UTF-8') <= 4) {
        return $tok;
    }
    if (str_ends_with($tok, 'oes')) {
        return substr($tok, 0, -3) . 'ao';
    }
    if (str_ends_with($tok, 'aes')) {
        return substr($tok, 0, -3) . 'ao';
    }
    if (str_ends_with($tok, 'is') && strlen($tok) > 5) {
        return substr($tok, 0, -2) . 'l';
    }
    if (str_ends_with($tok, 's') && !str_ends_with($tok, 'ss')) {
        return substr($tok, 0, -1);
    }
    return $tok;
}

function expandirTermosBusca(string $q): array
{
    $norm = normalizarTexto($q);
    if ($norm === '') {
        return [];
    }

    $stopwords = ['de', 'da', 'do', 'das', 'dos', 'para', 'com', 'sem', 'em', 'na', 'no', 'e', 'ou', 'a', 'o', 'um', 'uma'];
    $sinonimos = dicionarioSinonimos();

    $grupos = [];
    // Verifica sinônimo de frase inteira
    if (isset($sinonimos[$norm])) {
        $grupos[] = array_values(array_unique(array_merge([$norm], $sinonimos[$norm])));
    }

    $tokens = array_values(array_filter(explode(' ', $norm), fn($t) => $t !== '' && !in_array($t, $stopwords, true)));
    foreach ($tokens as $tok) {
        $sing = singularizarToken($tok);
        $variantes = [$tok];
        if ($sing !== $tok) {
            $variantes[] = $sing;
        }
        if (isset($sinonimos[$tok])) {
            $variantes = array_merge($variantes, $sinonimos[$tok]);
        }
        if (isset($sinonimos[$sing])) {
            $variantes = array_merge($variantes, $sinonimos[$sing]);
        }
        $grupos[] = array_values(array_unique($variantes));
    }
    return $grupos;
}

function encontrarSugestaoOrtografica(PDO $pdo, string $q): ?string
{
    $norm = normalizarTexto($q);
    if ($norm === '' || mb_strlen($norm) < 3) {
        return null;
    }
    $kws = $pdo->query("SELECT keyword, normalized_keyword FROM seo_keywords WHERE status='active' LIMIT 200")->fetchAll();
    $melhor = null;
    $melhorDist = 999;
    foreach ($kws as $k) {
        $cand = (string) $k['normalized_keyword'];
        $dist = levenshtein($norm, $cand);
        $limiar = max(2, (int) floor(strlen($norm) * 0.3));
        if ($dist > 0 && $dist <= $limiar && $dist < $melhorDist) {
            $melhorDist = $dist;
            $melhor = (string) $k['keyword'];
        }
        // Checa também palavra contra cada palavra-chave
        foreach (explode(' ', $cand) as $w) {
            if (strlen($w) < 4) continue;
            $dw = levenshtein($norm, $w);
            if ($dw > 0 && $dw <= 2 && $dw < $melhorDist) {
                $melhorDist = $dw;
                $melhor = (string) $k['keyword'];
            }
        }
    }
    return $melhor;
}

function buscarProdutosSemantico(PDO $pdo, string $q, array $filtros = [], int $limit = 24, int $offset = 0, string $ordem = 'relevancia'): array
{
    $grupos = expandirTermosBusca($q);
    $where = ["p.ativo = 1"];
    $params = [];

    if (!empty($filtros['categoria_id'])) {
        $where[] = "p.categoria_id = :cat_id";
        $params[':cat_id'] = (int) $filtros['categoria_id'];
    }
    if (!empty($filtros['preco_max'])) {
        $where[] = "p.preco_atual <= :pmax";
        $params[':pmax'] = (float) $filtros['preco_max'];
    }

    $cntParams = $params;
    $selParams = $params;
    $scoreParts = [];
    if (!empty($grupos)) {
        $andGroups = [];
        $idx = 0;
        foreach ($grupos as $g) {
            $orTerms = [];
            foreach ($g as $term) {
                $likeVal = '%' . $term . '%';
                $k1 = ":ta{$idx}"; $k2 = ":tb{$idx}"; $k3 = ":tc{$idx}"; $k4 = ":td{$idx}";
                $ks = ":ts{$idx}";
                $idx++;
                $orTerms[] = "(p.titulo LIKE {$k1} OR p.keyword_principal LIKE {$k2} OR p.subcategoria_slug LIKE {$k3} OR p.marca LIKE {$k4})";
                $cntParams[$k1] = $likeVal; $cntParams[$k2] = $likeVal; $cntParams[$k3] = $likeVal; $cntParams[$k4] = $likeVal;
                $selParams[$k1] = $likeVal; $selParams[$k2] = $likeVal; $selParams[$k3] = $likeVal; $selParams[$k4] = $likeVal;
                $selParams[$ks] = $likeVal;
                $scoreParts[] = "IF(p.titulo LIKE {$ks}, 2, 0)";
            }
            $andGroups[] = '(' . implode(' OR ', $orTerms) . ')';
        }
        $where[] = implode(' AND ', $andGroups);
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);
    $relExpr = $scoreParts ? '(' . implode(' + ', $scoreParts) . ')' : '0';

    $orderSql = match ($ordem) {
        'preco-asc' => 'p.preco_atual ASC',
        'preco-desc' => 'p.preco_atual DESC',
        'desconto' => 'p.desconto_percentual DESC, p.score_comercial DESC',
        'vendas' => 'p.vendas DESC',
        default => "{$relExpr} DESC, p.comissao_extra DESC, p.score_comercial DESC, p.avaliacao DESC",
    };

    $stCnt = $pdo->prepare("SELECT COUNT(*) FROM produtos p {$whereSql}");
    foreach ($cntParams as $k => $v) {
        $stCnt->bindValue($k, $v);
    }
    $stCnt->execute();
    $total = (int) $stCnt->fetchColumn();

    $sql = "
        SELECT p.*, c.nome AS categoria_nome, c.slug AS categoria_slug, l.nome AS loja_nome
        FROM produtos p
        JOIN categorias c ON c.id = p.categoria_id
        LEFT JOIN lojas l ON l.id = p.loja_id
        {$whereSql}
        ORDER BY {$orderSql}
        LIMIT :limit OFFSET :offset
    ";
    $st = $pdo->prepare($sql);
    foreach ($selParams as $k => $v) {
        $st->bindValue($k, $v);
    }
    $st->bindValue(':limit', $limit, PDO::PARAM_INT);
    $st->bindValue(':offset', $offset, PDO::PARAM_INT);
    $st->execute();
    $produtos = $st->fetchAll();

    $sugestao = null;
    if ($total === 0 && $q !== '') {
        $sugestao = encontrarSugestaoOrtografica($pdo, $q);
        // Se encontrou sugestão ortográfica, faz fallback automático mantendo transparência
        if ($sugestao !== null && normalizarTexto($sugestao) !== normalizarTexto($q)) {
            $fallback = buscarProdutosSemantico($pdo, $sugestao, $filtros, $limit, $offset, $ordem);
            if ($fallback['total'] > 0) {
                $fallback['sugestao'] = $sugestao;
                $fallback['corrigido_de'] = $q;
                return $fallback;
            }
        }
    }

    return [
        'total' => $total,
        'produtos' => $produtos,
        'termos_destaque' => array_merge(...($grupos ?: [[]])),
        'sugestao' => $sugestao,
        'corrigido_de' => null,
    ];
}

function sugerirBusca(PDO $pdo, string $q): array
{
    $norm = normalizarTexto($q);
    if (mb_strlen($norm) < 2) {
        return ['keywords' => [], 'subcategorias' => [], 'produtos' => []];
    }

    $like = '%' . $norm . '%';
    $stKw = $pdo->prepare("SELECT keyword, target_url FROM seo_keywords WHERE status='active' AND normalized_keyword LIKE ? ORDER BY commercial_priority DESC LIMIT 5");
    $stKw->execute([$like]);

    $stSub = $pdo->prepare("SELECT nome, url_path FROM subcategorias WHERE ativo=1 AND (LOWER(nome) LIKE ? OR LOWER(slug) LIKE ?) ORDER BY ordem ASC LIMIT 4");
    $stSub->execute([$like, $like]);

    $resProd = buscarProdutosSemantico($pdo, $q, [], 5, 0, 'relevancia');
    $prods = array_map(static fn($p) => [
        'titulo' => $p['titulo'],
        'slug' => $p['slug'],
        'preco' => formatarPreco((float) $p['preco_atual']),
        'imagem' => $p['imagem_url'],
    ], $resProd['produtos']);

    return [
        'keywords' => $stKw->fetchAll(),
        'subcategorias' => $stSub->fetchAll(),
        'produtos' => $prods,
    ];
}
