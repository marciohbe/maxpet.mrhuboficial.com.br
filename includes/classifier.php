<?php
/**
 * MaxPet — includes/classifier.php
 * Classificador determinístico de produtos pet + algoritmo de pontuação comercial.
 * Prioriza regras por palavra inteira/taxonomia e atributos extraídos da API.
 */
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function normalizarTexto(string $s): string
{
    $s = mb_strtolower(removerAcentos($s), 'UTF-8');
    $s = preg_replace('/[^a-z0-9\s\.]/', ' ', $s) ?? $s;
    return trim(preg_replace('/\s+/', ' ', $s) ?? '');
}

function contemTermo(string $textoNorm, array $termos): bool
{
    foreach ($termos as $t) {
        $tNorm = normalizarTexto($t);
        if ($tNorm === '') continue;
        if (preg_match('/\b' . preg_quote($tNorm, '/') . '\b/u', $textoNorm) === 1) {
            return true;
        }
    }
    return false;
}

function extrairMarca(string $titulo): ?string
{
    static $marcas = [
        'Royal Canin', 'Fórmula Natural', 'Formula Natural', 'Premier Pet', 'PremieR',
        'Golden', 'GranPlus', 'Gran Plus', 'Special Dog', 'Special Cat', 'Pedigree',
        'Whiskas', 'Friskies', 'Purina', 'Pro Plan', 'Dog Chow', 'Cat Chow', 'Bonzo',
        'Magnus', 'Guabi', 'Farmina', 'Origens', 'Quatree', 'N&D', 'Churu', 'Inaba',
        'Dreamies', 'Petitos', 'Pipicat', 'Viva Verde', 'Katbom', 'Kelco', 'Sanol',
        'Pet Society', 'Ibasa', 'Simparic', 'Bravecto', 'NexGard', 'Frontline',
        'Drontal', 'Seresto', 'Revolution', 'Advocate', 'Maxxi', 'Organnact',
        'Vetnil', 'Agener', 'Ourofino', 'Kong', 'Chalesco', 'Furacão Pet',
        'Furacao Pet', 'Truqys', 'PetGames', 'Jambo', 'Ferplast', 'Zee.Dog',
        'ZeeDog', 'Kemei', 'Woof', 'The Pets Brasil', 'Savana', 'Herbalvet',
        'Meau', 'Canex', 'Endogard', 'Milbemax', 'Credeli', 'Zoetis', 'MSD',
        'Elanco', 'Bayer', 'Boehringer', 'Trixie', 'PetSafe', 'Xiaomi',
    ];
    $norm = normalizarTexto($titulo);
    foreach ($marcas as $m) {
        $mNorm = normalizarTexto($m);
        if (preg_match('/\b' . preg_quote($mNorm, '/') . '\b/u', $norm) === 1) {
            return match ($m) {
                'Formula Natural' => 'Fórmula Natural',
                'Gran Plus' => 'GranPlus',
                'PremieR', 'Premier Pet' => 'PremieR',
                'Furacao Pet' => 'Furacão Pet',
                'ZeeDog' => 'Zee.Dog',
                default => $m,
            };
        }
    }
    return null;
}

function extrairAtributosProduto(string $titulo): array
{
    $attrs = [];
    if (preg_match('/\b(\d+(?:[.,]\d+)?\s*(?:kg|g|ml|l|litros?))\b/iu', $titulo, $m)) {
        $attrs['capacidade_peso'] = trim($m[1]);
    }
    if (preg_match('/\b(?:kit\s*(?:com\s*)?|c\/\s*|com\s*)?(\d+)\s*(?:unid(?:ades)?|pe[çc]as|sach[êe]s|latas|tapetes|rolos|potes)\b/iu', $titulo, $m)) {
        $attrs['quantidade'] = (int) $m[1];
    }
    $norm = normalizarTexto($titulo);
    foreach (['inox', 'aco inox', 'ceramica', 'silicone', 'sisal', 'papelao', 'madeira', 'impermeavel', 'algodao', 'nylon', 'pelucia', 'borracha'] as $mat) {
        if (contemTermo($norm, [$mat])) {
            $attrs['material'] = match ($mat) {
                'aco inox', 'inox' => 'Aço Inox',
                'ceramica' => 'Cerâmica',
                'papelao' => 'Papelão',
                'impermeavel' => 'Impermeável',
                'algodao' => 'Algodão',
                'pelucia' => 'Pelúcia',
                default => ucfirst($mat),
            };
            break;
        }
    }
    foreach (['filhote', 'adulto', 'senior', 'idoso', 'castrado', 'pequeno porte', 'grande porte', 'medio porte', 'gg', 'xg'] as $porte) {
        if (contemTermo($norm, [$porte])) {
            $attrs['indicacao'] = ucfirst($porte);
            break;
        }
    }
    return $attrs;
}

function carregarPesosComerciais(PDO $pdo): array
{
    $defaults = [
        'relevance' => 40.0,
        'quality' => 20.0,
        'commission' => 20.0,
        'popularity' => 10.0,
        'freshness' => 10.0,
    ];
    try {
        $rows = $pdo->query("SELECT chave, valor FROM seo_config WHERE chave LIKE 'weight_%'")->fetchAll();
        foreach ($rows as $r) {
            $k = str_replace('weight_', '', (string) $r['chave']);
            if (isset($defaults[$k])) {
                $defaults[$k] = (float) $r['valor'];
            }
        }
    } catch (Throwable $e) {
        // Fallback para pesos padrão se seo_config ainda não existir
    }
    $soma = array_sum($defaults);
    if ($soma <= 0) {
        return ['relevance' => 0.4, 'quality' => 0.2, 'commission' => 0.2, 'popularity' => 0.1, 'freshness' => 0.1];
    }
    foreach ($defaults as $k => $v) {
        $defaults[$k] = $v / $soma;
    }
    return $defaults;
}

/**
 * Classifica um produto de forma determinística.
 * Retorna: tipo_pet, subcategoria_slug, cluster_slug, marca, keyword_principal, keywords_secundarias, atributos, score_comercial
 */
function classificarProduto(array $p, array $pesos): array
{
    $titulo = (string) ($p['titulo'] ?? '');
    $norm = normalizarTexto($titulo);
    $catId = (int) ($p['categoria_id'] ?? 0);

    // 1. Tipo de pet por palavra inteira (ordem específica antes de genéricos)
    $isAves = contemTermo($norm, ['calopsita', 'calopsitas', 'periquito', 'periquitos', 'passaro', 'passaros', 'ave', 'aves', 'canario', 'agapornis', 'viveiro', 'gaiola passaro', 'poleiro']);
    $isAquario = contemTermo($norm, ['aquario', 'aquarios', 'peixe', 'peixes', 'betta', 'aquarismo', 'bomba submersa', 'filtro aquario', 'termostato aquario', 'luminaria aquario']);
    $isRoedor = contemTermo($norm, ['hamster', 'hamsters', 'coelho', 'coelhos', 'porquinho da india', 'roedor', 'roedores', 'chinchila', 'furao', 'serragem', 'feno']);
    $isGato = contemTermo($norm, ['gato', 'gatos', 'gatinho', 'gatinha', 'felino', 'felinos', 'catnip', 'arranhador', 'areia sanitaria', 'areia higienica', 'pipicat', 'viva verde', 'whiskas', 'churu']);
    $isCao = contemTermo($norm, ['cachorro', 'cachorros', 'cao', 'caes', 'canino', 'caninos', 'filhote', 'pedigree', 'simparic', 'bravecto', 'nexgard', 'tapete higienico', 'bifinho']);

    $tipoPet = 'todos';
    if ($isAves && !$isCao && !$isGato) $tipoPet = 'aves';
    elseif ($isAquario && !$isCao && !$isGato) $tipoPet = 'aquarismo';
    elseif ($isRoedor && !$isCao && !$isGato) $tipoPet = 'roedores';
    elseif ($isGato && !$isCao) $tipoPet = 'gato';
    elseif ($isCao && !$isGato) $tipoPet = 'cao';

    // 2. Regras de subcategoria, cluster e palavras-chave
    $sub = null;
    $cluster = null;
    $kwMain = null;
    $kwSec = [];

    if ($isAves) {
        $sub = 'aves';
        $cluster = 'aves';
        $kwMain = contemTermo($norm, ['calopsita']) ? 'acessórios para calopsita' : (contemTermo($norm, ['gaiola', 'viveiro']) ? 'gaiolas para pássaros' : 'produtos para aves');
        $kwSec = ['produtos para aves', 'acessórios para gaiolas'];
    } elseif ($isAquario) {
        $sub = 'aquarismo';
        $cluster = 'aquarismo';
        $kwMain = contemTermo($norm, ['filtro']) ? 'filtro para aquário' : (contemTermo($norm, ['betta']) ? 'aquário para peixe betta' : 'produtos para aquário');
        $kwSec = ['acessórios para aquário', 'produtos para aquarismo'];
    } elseif ($isRoedor) {
        $sub = 'roedores';
        $cluster = 'outros-animais';
        $kwMain = contemTermo($norm, ['hamster']) ? 'produtos para hamster' : (contemTermo($norm, ['coelho']) ? 'acessórios para coelhos' : 'produtos para roedores');
        $kwSec = ['produtos para roedores'];
    } elseif (contemTermo($norm, ['fonte', 'bebedouro']) && ($isGato || contemTermo($norm, ['fonte agua', 'fonte de agua', 'fonte bebedouro', 'bebedouro fonte', 'bebedouro automatico', 'fonte inox', 'fonte eletrica', 'fonte pet']))) {
        $sub = ($tipoPet === 'cao') ? 'tecnologia-pet' : 'fontes-de-agua';
        $cluster = ($sub === 'fontes-de-agua') ? 'produtos-para-gatos' : 'tecnologia-pet';
        $kwMain = ($sub === 'fontes-de-agua') ? 'fonte de água para gatos' : 'bebedouro inteligente pet';
        $kwSec = ['fonte de água automática pet', 'bebedouro automático para gatos'];
    } elseif (contemTermo($norm, ['autolimpante', 'gps', 'rastreador', 'camera', 'wi fi', 'wifi', 'alimentador automatico', 'comedouro automatico'])) {
        $sub = 'tecnologia-pet';
        $cluster = 'tecnologia-pet';
        $kwMain = contemTermo($norm, ['comedouro automatico', 'alimentador automatico']) ? 'comedouro automático pet'
            : (contemTermo($norm, ['gps', 'rastreador']) ? 'rastreador GPS para cachorro'
            : (contemTermo($norm, ['autolimpante']) ? 'caixa de areia autolimpante' : 'câmera para monitorar pet'));
        $kwSec = ['acessórios inteligentes para pets'];
    } elseif (contemTermo($norm, ['arranhador'])) {
        $sub = 'arranhadores';
        $cluster = 'produtos-para-gatos';
        $kwMain = 'arranhador para gatos';
        $kwSec = ['arranhador para gatos barato', 'arranhador de papelão'];
        $tipoPet = ($tipoPet === 'todos') ? 'gato' : $tipoPet;
    } elseif (contemTermo($norm, ['caixa de areia', 'bandeja sanitaria', 'banheiro gato', 'banheiro para gato', 'toalete gato'])) {
        $sub = 'caixas-de-areia';
        $cluster = 'produtos-para-gatos';
        $kwMain = 'caixa de areia para gatos';
        $kwSec = ['produtos para gatos', 'areia higiênica para gatos'];
        $tipoPet = ($tipoPet === 'todos') ? 'gato' : $tipoPet;
    } elseif (contemTermo($norm, ['areia', 'granulado sanitario', 'granulado de madeira', 'silica', 'pipicat', 'viva verde', 'katbom'])) {
        $sub = 'areia-higienica';
        $cluster = 'produtos-para-gatos';
        $kwMain = contemTermo($norm, ['biodegradavel', 'mandioca', 'milho', 'viva verde', 'madeira']) ? 'areia biodegradável para gatos' : 'areia higiênica para gatos';
        $kwSec = ['areia para gatos barata', 'caixa de areia para gatos'];
        $tipoPet = ($tipoPet === 'todos') ? 'gato' : $tipoPet;
    } elseif (contemTermo($norm, ['tapete higienico', 'tapete lavavel', 'fralda', 'banheiro inteligente', 'xixi'])) {
        $sub = contemTermo($norm, ['tapete']) ? 'tapetes-higienicos' : 'higiene-e-cuidados';
        $cluster = 'higiene-e-cuidados';
        $kwMain = contemTermo($norm, ['lavavel']) ? 'tapete higiênico lavável' : 'tapete higiênico para cachorro';
        $kwSec = ['tapete higiênico para pet', 'onde comprar tapete higiênico barato'];
    } elseif (contemTermo($norm, ['shampoo', 'condicionador', 'tosa', 'maquina de tosa', 'rasqueadeira', 'tira pelos', 'removedor de pelos', 'cortador de unha', 'eliminador de odores', 'eliminador de odor', 'lenco umedecido', 'herbalvet', 'limpa lagrima', 'limpa orelha', 'perfume pet'])) {
        $sub = 'higiene-e-cuidados';
        $cluster = 'higiene-e-cuidados';
        $kwMain = contemTermo($norm, ['tosa']) ? 'máquina de tosa para cachorro'
            : (contemTermo($norm, ['pelos', 'rasqueadeira']) ? 'escova removedora de pelos'
            : (contemTermo($norm, ['odor', 'odores', 'herbalvet']) ? 'eliminador de odores pet'
            : (contemTermo($norm, ['unha']) ? 'cortador de unha pet' : 'shampoo para cachorro')));
        $kwSec = ['acessórios de higiene pet', 'produtos para limpeza pet'];
    } elseif (contemTermo($norm, ['cama', 'caminha', 'colchonete', 'almofada pet', 'toca iglu', 'rede gato'])) {
        $sub = ($tipoPet === 'gato') ? 'gatos' : 'camas';
        $cluster = ($tipoPet === 'gato') ? 'produtos-para-gatos' : 'produtos-para-cachorros';
        $kwMain = ($tipoPet === 'gato') ? 'cama para gatos' : 'cama para cachorro';
        $kwSec = ['melhores camas para cachorro custo-benefício', 'acessórios para pet'];
    } elseif (contemTermo($norm, ['casinha'])) {
        $sub = 'casinhas';
        $cluster = 'produtos-para-cachorros';
        $kwMain = 'casinha para cachorro';
        $kwSec = ['produtos para cachorro'];
    } elseif (contemTermo($norm, ['peitoral'])) {
        $sub = 'peitorais';
        $cluster = 'produtos-para-cachorros';
        $kwMain = 'peitoral para cachorro';
        $kwSec = ['coleira para cachorro', 'produtos para cachorro'];
    } elseif (contemTermo($norm, ['coleira', 'guia'])) {
        $sub = 'coleiras';
        $cluster = 'produtos-para-cachorros';
        $kwMain = 'coleira para cachorro';
        $kwSec = ['peitoral para cachorro', 'acessórios para pet'];
    } elseif (contemTermo($norm, ['petisco', 'petiscos', 'bifinho', 'biscoito', 'ossinho', 'snack', 'churu', 'pate'])) {
        $sub = ($tipoPet === 'gato') ? 'racoes' : 'petiscos';
        $cluster = 'alimentacao-pet';
        $kwMain = ($tipoPet === 'gato') ? 'sachê para gatos' : 'petiscos para cachorro';
        $kwSec = ['biscoitos para cachorro', 'ração para cachorro em promoção'];
    } elseif (contemTermo($norm, ['racao', 'racoes', 'sache', 'saches'])) {
        $sub = ($tipoPet === 'gato') ? 'racoes' : 'racoes';
        if ($tipoPet === 'gato') {
            $sub = 'racoes';
            $cluster = 'produtos-para-gatos';
            $kwMain = contemTermo($norm, ['sache', 'saches']) ? 'sachê para gatos' : 'ração para gatos castrados';
        } else {
            $sub = 'racoes';
            $cluster = 'alimentacao-pet';
            $kwMain = contemTermo($norm, ['filhote']) ? 'ração para cachorro filhote' : 'ração para cachorro em promoção';
        }
        $kwSec = ['ração para gatos barata', 'ração premium para cachorro'];
    } elseif (contemTermo($norm, ['comedouro', 'bebedouro', 'tigela', 'pote'])) {
        $sub = 'alimentacao';
        $cluster = 'alimentacao-pet';
        $kwMain = contemTermo($norm, ['lento']) ? 'comedouro lento para cachorro'
            : (contemTermo($norm, ['elevado']) ? 'comedouro elevado pet' : 'comedouro para cachorro');
        $kwSec = ['acessórios para alimentação pet'];
    } elseif (contemTermo($norm, ['brinquedo', 'brinquedos', 'mordedor', 'bolinha', 'varinha', 'catnip', 'tunel', 'pelucia', 'kong', 'frisbee', 'corda'])) {
        $sub = ($tipoPet === 'gato') ? 'brinquedos' : 'brinquedos';
        $cluster = ($tipoPet === 'gato') ? 'produtos-para-gatos' : 'produtos-para-cachorros';
        $kwMain = ($tipoPet === 'gato') ? 'brinquedos para gatos' : 'brinquedos para cachorro';
        $kwSec = ($tipoPet === 'gato') ? ['brinquedos interativos para gatos', 'túnel para gatos'] : ['brinquedos interativos para cachorro'];
    }

    // Fallback por categoria_id existente
    if ($sub === null) {
        if ($catId === 1) {
            $sub = 'alimentacao';
            $cluster = 'alimentacao-pet';
            $kwMain = 'acessórios para alimentação pet';
        } elseif ($catId === 2) {
            $sub = 'higiene-e-cuidados';
            $cluster = 'higiene-e-cuidados';
            $kwMain = 'acessórios de higiene pet';
        } elseif ($catId === 3) {
            $sub = ($tipoPet === 'gato') ? 'gatos' : 'cachorros';
            $cluster = ($tipoPet === 'gato') ? 'produtos-para-gatos' : 'produtos-para-cachorros';
            $kwMain = ($tipoPet === 'gato') ? 'produtos para gatos' : 'produtos para cachorro';
        } elseif ($catId === 4) {
            $sub = ($tipoPet === 'gato') ? 'gatos' : 'camas';
            $cluster = ($tipoPet === 'gato') ? 'produtos-para-gatos' : 'produtos-para-cachorros';
            $kwMain = ($tipoPet === 'gato') ? 'produtos para gatos' : 'cama para cachorro';
        } else {
            $sub = ($tipoPet === 'gato') ? 'brinquedos' : 'brinquedos';
            $cluster = ($tipoPet === 'gato') ? 'produtos-para-gatos' : 'produtos-para-cachorros';
            $kwMain = 'brinquedos para pet';
        }
    }

    $marca = extrairMarca($titulo);
    $atributos = extrairAtributosProduto($titulo);
    $specs = is_string($p['especificacoes_json'] ?? null)
        ? (json_decode($p['especificacoes_json'], true) ?: [])
        : (array) ($p['especificacoes_json'] ?? []);

    $comissaoExtra = !empty($p['comissao_extra']) || !empty($specs['comissao_extra']) || ((float) ($specs['comissao_extra_rate'] ?? 0) > 0);
    $comissaoRate = (float) ($p['comissao_rate'] ?? $specs['comissao_rate'] ?? 0);
    $comissaoExtraRate = (float) ($p['comissao_extra_rate'] ?? $specs['comissao_extra_rate'] ?? 0);

    // Cálculo de pontuação comercial (0 a 100)
    $relScore = ($kwMain !== 'produtos para pet' && $kwMain !== 'brinquedos para pet') ? 1.0 : 0.65;
    $aval = (float) ($p['avaliacao'] ?? 0);
    $ativo = (int) ($p['ativo'] ?? 1);
    $desc = (int) ($p['desconto_percentual'] ?? 0);
    $qualScore = min(1.0, max(0.0, ($aval - 4.0))) * 0.6
        + ($ativo === 1 ? 0.2 : 0.0)
        + (!empty($p['imagem_url']) ? 0.1 : 0.0)
        + ($desc > 0 ? 0.1 : 0.0);

    $commScore = ($comissaoExtra ? 0.55 : 0.1) + min(0.45, $comissaoRate * 2.0);
    $vendas = max(1, (int) ($p['vendas'] ?? 1));
    $popScore = min(1.0, log10((float) $vendas) / 4.0);

    $freshScore = 0.7;
    if (!empty($p['ultima_verificacao'])) {
        $dias = (time() - strtotime((string) $p['ultima_verificacao'])) / 86400;
        $freshScore = $dias <= 2 ? 1.0 : ($dias <= 7 ? 0.75 : ($dias <= 15 ? 0.45 : 0.15));
    }

    $scoreComercial = round((
        $relScore * $pesos['relevance'] +
        $qualScore * $pesos['quality'] +
        $commScore * $pesos['commission'] +
        $popScore * $pesos['popularity'] +
        $freshScore * $pesos['freshness']
    ) * 100.0, 2);

    return [
        'tipo_pet' => $tipoPet,
        'subcategoria_slug' => $sub,
        'cluster_slug' => $cluster,
        'marca' => $marca,
        'keyword_principal' => $kwMain,
        'keywords_secundarias' => $kwSec,
        'atributos' => $atributos,
        'comissao_extra' => $comissaoExtra ? 1 : 0,
        'comissao_rate' => round($comissaoRate, 4),
        'comissao_extra_rate' => round($comissaoExtraRate, 4),
        'score_comercial' => $scoreComercial,
    ];
}
