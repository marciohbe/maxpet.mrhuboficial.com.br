<?php
/**
 * MaxPet — includes/helpers.php
 * Helpers puros: slug, preço, blacklist, sanitização.
 * Sem dependência de banco.
 */
declare(strict_types=1);

// Palavras que descartam o produto — fora do nicho pet / humano
const BLACKLIST_WORDS = [
    'cama casal', 'cama solteiro', 'cama queen', 'cama king',
    'tapete sala', 'tapete banheiro', 'tapete cozinha', 'tapete quarto',
    'shampoo humano', 'shampoo cabelo', 'condicionador humano',
    'vestido', 'perfume', 'capinha celular', 'capa celular',
    'bebê', 'bebe', 'fralda bebê', 'fralda bebe', 'mamadeira',
    'pelúcia infantil', 'pelucia infantil', 'fantasia adulto',
    'fantasia infantil', 'ferramenta', 'carro', 'moto',
    'roupa humana', 'calça jeans', 'camiseta humana',
    'sapato', 'tênis', 'tenis', 'maquiagem', 'esmalte',
    'cadeira', 'mesa', 'sofá', 'sofa', 'geladeira',
];

// Palavras de spam da Shopee removidas do slug/título limpo
const SPAM_WORDS = [
    'envio imediato', 'pronta entrega', 'pronto envio',
    'original', 'promoção', 'promocao', 'barato', 'barata',
    'oferta', 'frete grátis', 'frete gratis', '100% original',
    'novo', 'lançamento', 'lancamento', 'top', 'melhor preço',
];

function removerAcentos(string $s): string
{
    static $map = [
        'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','å'=>'a',
        'Á'=>'A','À'=>'A','Ã'=>'A','Â'=>'A','Ä'=>'A','Å'=>'A',
        'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'É'=>'E','È'=>'E','Ê'=>'E','Ë'=>'E',
        'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
        'Í'=>'I','Ì'=>'I','Î'=>'I','Ï'=>'I',
        'ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o',
        'Ó'=>'O','Ò'=>'O','Õ'=>'O','Ô'=>'O','Ö'=>'O',
        'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u',
        'Ú'=>'U','Ù'=>'U','Û'=>'U','Ü'=>'U',
        'ç'=>'c','Ç'=>'C','ñ'=>'n','Ñ'=>'N',
        'ý'=>'y','ÿ'=>'y','Ý'=>'Y',
    ];
    $out = strtr($s, $map);
    if (preg_match('/[^\x00-\x7F]/', $out) === 1 && function_exists('iconv')) {
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $out);
        if ($t !== false) {
            $out = $t;
        }
    }
    return $out;
}

function normalizarTituloDedup(string $titulo): string
{
    $s = mb_strtolower(trim($titulo), 'UTF-8');
    $s = removerAcentos($s);
    return trim(preg_replace('/\s+/', ' ', $s) ?? $s);
}

/**
 * Slug limpo, curto (máx. 65), sem acentos.
 */
function slugify(string $titulo, int $max = 65): string
{
    $s = mb_strtolower($titulo, 'UTF-8');
    // remove frases de spam
    foreach (SPAM_WORDS as $spam) {
        $s = str_replace($spam, ' ', $s);
    }
    $s = removerAcentos($s);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    $s = trim($s, '-');
    $s = preg_replace('/-+/', '-', $s) ?? '';
    if (mb_strlen($s) > $max) {
        $s = mb_substr($s, 0, $max);
        $s = rtrim($s, '-');
        // não corta no meio de palavra se possível
        $pos = mb_strrpos($s, '-');
        if ($pos !== false && $pos > $max - 15) {
            $s = mb_substr($s, 0, $pos);
        }
    }
    return $s !== '' ? $s : 'oferta-pet';
}

function slugUnico(PDO $pdo, string $base, string $tabela = 'produtos', ?int $ignorarId = null): string
{
    $slug = $base;
    $i = 2;
    while (true) {
        $sql = "SELECT id FROM {$tabela} WHERE slug = ?";
        $params = [$slug];
        if ($ignorarId) {
            $sql .= " AND id != ?";
            $params[] = $ignorarId;
        }
        $st = $pdo->prepare($sql);
        $st->execute($params);
        if (!$st->fetch()) {
            return $slug;
        }
        $suffix = '-' . $i++;
        $slug = mb_substr($base, 0, MAX_SLUG_LENGTH - mb_strlen($suffix)) . $suffix;
    }
}

/** Verifica blacklist no título. True = descartar. */
function isBlacklisted(string $titulo): bool
{
    $t = ' ' . mb_strtolower(removerAcentos($titulo), 'UTF-8') . ' ';
    foreach (BLACKLIST_WORDS as $w) {
        $w2 = ' ' . mb_strtolower(removerAcentos($w), 'UTF-8') . ' ';
        if (str_contains($t, trim($w2))) {
            return true;
        }
        // checagem por palavra exata para termos curtos como "carro"
        if (in_array($w, ['carro', 'moto', 'vestido', 'perfume', 'ferramenta'], true)) {
            if (preg_match('/\b' . preg_quote($w, '/') . '\b/u', $t)) {
                return true;
            }
        }
    }
    return false;
}

function formatarPreco(float $v): string
{
    return 'R$ ' . number_format($v, 2, ',', '.');
}

function calcularDesconto(?float $atual, ?float $original): ?int
{
    if (!$original || !$atual || $original <= $atual) {
        return null;
    }
    return (int) round((1 - $atual / $original) * 100);
}

function esc(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tipoPetLabel(string $tipo): string
{
    return match ($tipo) {
        'cao' => 'Cães',
        'gato' => 'Gatos',
        'aves' => 'Aves',
        'aquarismo' => 'Aquarismo e Peixes',
        'roedores' => 'Roedores',
        'pequenos' => 'Pequenos animais',
        default => 'Cães e gatos',
    };
}

/** Detecta tipo de pet pelo título/categoria — heurística simples. */
function detectarTipoPet(string $titulo, string $categoriaSlug): string
{
    $t = mb_strtolower($titulo, 'UTF-8');
    $isGato = str_contains($t, 'gato') || str_contains($t, 'felino') || str_contains($t, 'catnip') || str_contains($t, 'arranhador') || str_contains($t, 'areia');
    $isCao = str_contains($t, 'cachorro') || str_contains($t, 'cão') || str_contains($t, 'cao') || str_contains($t, 'canino');
    if ($isGato && !$isCao) return 'gato';
    if ($isCao && !$isGato) return 'cao';
    if (str_contains($t, 'hamster') || str_contains($t, 'coelho') || str_contains($t, 'porquinho')) return 'pequenos';
    return 'todos';
}
