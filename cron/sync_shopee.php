<?php
/**
 * MaxPet — cron/sync_shopee.php
 * Sincronização Shopee Affiliate (GraphQL productOfferV2)
 * Prioriza ofertas com comissão extra (AMS / sellerCommissionRate > 0).
 *
 * USO DIÁRIO NO CPANEL (HostGator):
 *   php /home/SEU_USUARIO/public_html/cron/sync_shopee.php --token=SEU_TOKEN
 *
 * CARGA EM LOTE (CLI, ex. 5000 produtos):
 *   php cron/sync_shopee.php --token=SEU_TOKEN --target=5000 --max-pages=15
 *
 * Proteção: só roda via CLI, ou via HTTP com ?token=CRON_TOKEN.
 */
declare(strict_types=1);

$isCli = PHP_SAPI === 'cli';
$opts = $isCli ? getopt('', ['token:', 'target::', 'add::', 'start-kw::', 'start-phase::', 'max-pages::', 'limit::', 'daily-limit::']) : [];
$targetTotal = $isCli ? max(0, (int) ($opts['target'] ?? 0)) : 0;
$addCount = $isCli ? max(0, (int) ($opts['add'] ?? 0)) : 0;
$startKw = $isCli ? max(0, (int) ($opts['start-kw'] ?? 0)) : 0;
$startPhase = $isCli ? max(0, (int) ($opts['start-phase'] ?? 0)) : 0;
$dailyLimit = $isCli ? max(0, (int) ($opts['limit'] ?? ($opts['daily-limit'] ?? 0))) : 0;
$isBulk = ($targetTotal > 0 || $addCount > 0);
$maxPages = $isCli ? max(1, (int) ($opts['max-pages'] ?? ($isBulk ? 12 : ($dailyLimit > 0 ? 3 : 1)))) : 1;

set_time_limit($isBulk ? 0 : ($dailyLimit > 0 ? 300 : 180));
ini_set('memory_limit', $isBulk ? '512M' : '256M');

$inicio = microtime(true);
$novos = 0;
$atualizados = 0;
$inativados = 0;
$extrasNovos = 0;
$erros = [];

// --- Autenticação ---
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/shopee_api.php';
require_once __DIR__ . '/../includes/classifier.php';
require_once __DIR__ . '/../includes/seo.php';

$lockFile = sys_get_temp_dir() . '/maxpet_sync_shopee.lock';
$lockFp = fopen($lockFile, 'c');
if (!$lockFp || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    exit("Outro processo sync_shopee já está em execução.\n");
}

function cronLog(string $msg): void
{
    $ts = date('Y-m-d H:i:s');
    fwrite(STDOUT, "[{$ts}] {$msg}\n");
    if (PHP_SAPI !== 'cli') {
        echo esc($msg) . "<br>\n";
    }
}

if (!$isCli) {
    $token = $_GET['token'] ?? '';
    if (!hash_equals((string) CRON_TOKEN, (string) $token) || CRON_TOKEN === 'TROQUE_POR_UM_TOKEN_LONGO_E_ALEATORIO') {
        http_response_code(403);
        exit('Acesso negado.');
    }
} else {
    $token = $opts['token'] ?? '';
    if (!hash_equals((string) CRON_TOKEN, (string) $token)) {
        fwrite(STDERR, "Token inválido. Use --token=SEU_TOKEN\n");
        exit(1);
    }
}

try {
    $pdo = getPDO();
} catch (Throwable $e) {
    $erros[] = 'DB: ' . $e->getMessage();
    registrarLog(null, 0, 0, 0, $erros, $inicio, 'erro');
    exit(1);
}

$vistoAgora = []; // item_id => true
$lojaCache = [];  // shop_id => loja_id

function extraKeywordsPorCategoria(): array
{
    return [
        'alimentacao-e-petiscos' => [
            'ração golden', 'ração premier', 'ração royal canin', 'ração pedigree',
            'ração whiskas', 'ração filhote', 'ração gato castrado', 'petisco gato',
            'churu gato', 'snack cachorro', 'osso natural cachorro', 'comedouro pet',
            'ração úmida gato', 'ração úmida cachorro', 'patê cachorro', 'patê gato',
            'ração granplus', 'ração formula natural', 'ração special dog', 'biscoito cachorro',
            'ração biofresh', 'ração guabi natural', 'ração dog chow', 'ração cat chow',
            'ração pro plan', 'ração quatree', 'ração origens', 'pasta malte gato',
            'leite pet filhote', 'comedouro duplo inox',
        ],
        'higiene-e-cuidados' => [
            'tapete higiênico 30 unidades', 'tapete higiênico super seco', 'areia pipicat',
            'areia viva verde', 'granulado higiênico gato', 'lenço umedecido pet',
            'fralda cachorro', 'perfume pet', 'desinfetante pet', 'herbalvet',
            'limpa orelha pet', 'rasqueadeira pet', 'luva tira pelos', 'cata caca cachorro',
            'pá areia gato', 'caixa areia fechada gato', 'banheiro gato', 'hidratante patinhas pet',
            'tapete higiênico 50 unidades', 'tapete higiênico 100 unidades', 'areia katbom',
            'areia meau', 'máquina tosa kemei', 'soprador secador pet',
            'shampoo neutro pet', 'banho a seco pet', 'creme dental cachorro', 'toalha mágica pet',
        ],
        'saude-e-bem-estar' => [
            'simparic', 'bravecto', 'nexgard', 'antipulgas pipeta', 'coleira seresto',
            'vermífugo drontal', 'probiótico pet', 'ômega 3 pet', 'suplemento articular pet',
            'colírio pet', 'pomada cicatrizante pet', 'tapete refrescante pet',
            'antipulgas revolution', 'advocate gato', 'frontline', 'condroitina pet',
            'shampoo clorexidina pet', 'otológico pet', 'antipulgas credeli',
            'vermífugo milbemax', 'vermífugo endogard', 'vermífugo canex',
            'roupa cirúrgica cachorro', 'roupa cirúrgica gato', 'colar elizabetano gato',
        ],
        'camas-e-passeio' => [
            'cama pet', 'caminha cachorro grande', 'caminha gato', 'toca iglu gato',
            'arranhador torre gato', 'peitoral cachorro', 'guia retrátil', 'coleira gato',
            'bebedouro automático pet', 'fonte água gato', 'fonte de água gato inox',
            'fonte bebedouro gato', 'bebedouro fonte gato 2l', 'comedouro automático pet',
            'alimentador automático cachorro', 'câmera pet wifi', 'rastreador gps cachorro',
            'caixa areia autolimpante', 'mochila transporte pet', 'capa banco carro pet',
            'grade portão pet', 'roupa cachorro', 'casaco pet', 'rede gato janela',
            'prateleira gato', 'comedouro elevado pet', 'cama ortopédica cachorro',
            'cama impermeável cachorro', 'colchonete cachorro grande', 'casinha cachorro plástico',
            'peitoral h cachorro', 'cinto segurança pet carro', 'bebedouro portátil passeio',
        ],
        'brinquedos-pet' => [
            'brinquedo cachorro', 'brinquedo gato', 'bolinha cachorro', 'corda mordedor',
            'kong cachorro', 'pelúcia cachorro', 'arranhador papelão gato', 'laser gato',
            'ratinho brinquedo gato', 'tapete lambedor pet', 'comedouro interativo pet',
            'frisbee cachorro', 'mordedor nylon cachorro', 'bolinha cravo cachorro',
            'catnip spray', 'brinquedo pena gato', 'kit brinquedos gato', 'kit brinquedos cachorro',
            'gaiola calopsita', 'brinquedo calopsita', 'poleiro calopsita', 'viveiro pássaros',
            'ração calopsita', 'filtro aquário', 'bomba submersa aquário',
            'luminária led aquário', 'aquário betta', 'termostato aquário', 'decoração aquário',
            'alimentador automático peixes', 'gaiola hamster', 'roda exercício hamster',
            'cercado coelho', 'bebedouro coelho', 'feno coelho porquinho',
            'arranhador sofá gato', 'graminha gato',
        ],
    ];
}

try {
    $cats = $pdo->query("SELECT * FROM categorias WHERE ativo = 1 ORDER BY ordem ASC")->fetchAll();
    $totalAtivos = (int) $pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo = 1")->fetchColumn();
    if ($addCount > 0) {
        $targetTotal = $totalAtivos + $addCount;
    }

    if ($targetTotal <= 0) {
        // --- Modo cron diário padrão (ou cota --limit=500) ---
        $processadosDia = 0;
        $cotaDia = $dailyLimit > 0 ? $dailyLimit : 0;
        $extrasMap = extraKeywordsPorCategoria();

        // Monta fila balanceada por categoria com rotação diária para cobrir novas keywords
        $catQueues = [];
        foreach ($cats as $cat) {
            $baseKws = json_decode((string) $cat['keywords_api'], true) ?: [];
            $extraKws = $extrasMap[$cat['slug']] ?? [];
            $allKws = array_values(array_unique(array_merge($baseKws, $extraKws)));
            $offset = count($allKws) > 0 ? ((int) date('z') % count($allKws)) : 0;
            if ($offset > 0) {
                $allKws = array_merge(array_slice($allKws, $offset), array_slice($allKws, 0, $offset));
            }
            $catQueues[] = ['cat' => $cat, 'keywords' => array_slice($allKws, 0, 8)];
        }
        $maxKws = max(array_map(fn($q) => count($q['keywords']), $catQueues));

        for ($kwIdx = 0; $kwIdx < $maxKws; $kwIdx++) {
            if ($cotaDia > 0 && $processadosDia >= $cotaDia) break;
            foreach ($catQueues as $cq) {
                if ($cotaDia > 0 && $processadosDia >= $cotaDia) break;
                if (!isset($cq['keywords'][$kwIdx])) continue;

                $cat = $cq['cat'];
                $kw = (string) $cq['keywords'][$kwIdx];

                for ($page = 1; $page <= $maxPages; $page++) {
                    if ($cotaDia > 0 && $processadosDia >= $cotaDia) break;
                    $pageInfo = null;
                    try {
                        // Preferência para comissão extra (AMS), mas também inclui produtos comuns sem comissão extra
                        $ofertasAms = shopeeBuscarOfertas($kw, $page, CRON_BATCH_SIZE, 2, true, $pageInfo);
                        $ofertasGeral = ($page <= 2)
                            ? shopeeBuscarOfertas($kw, $page, CRON_BATCH_SIZE, 2, null)
                            : [];
                        $ofertas = mergePreferindoExtra($ofertasAms, $ofertasGeral);
                    } catch (Throwable $e) {
                        $erros[] = "API [{$kw} p{$page}]: " . $e->getMessage();
                        break;
                    }

                    foreach ($ofertas as $o) {
                        if ($cotaDia > 0 && $processadosDia >= $cotaDia) break;
                        try {
                            $r = processarOferta($pdo, $o, (int) $cat['id'], (string) $cat['slug'], $vistoAgora, $lojaCache);
                            if ($r === 'novo') {
                                $novos++;
                                $processadosDia++;
                                if (!empty($o['comissao_extra'])) $extrasNovos++;
                            } elseif ($r === 'atualizado') {
                                $atualizados++;
                                $processadosDia++;
                            }
                        } catch (Throwable $e) {
                            $erros[] = "Produto {$o['item_id']}: " . $e->getMessage();
                        }
                    }

                    if (empty($pageInfo['hasNextPage'])) {
                        break;
                    }
                    usleep(180000);
                }
            }
        }
        $inativados = limparInativos($pdo);
    } else {
        // --- Modo carga em lote (ex.: 5000 produtos, sempre preferindo comissão extra) ---
        // Pré-carrega IDs já existentes no banco para pular duplicados sem queries repetidas
        foreach ($pdo->query("SELECT item_id_shopee FROM produtos") as $rowEx) {
            $vistoAgora[(int) $rowEx['item_id_shopee']] = true;
        }
        cronLog("Iniciando carga em lote: meta={$targetTotal} produtos ativos (atuais={$totalAtivos}, ja_no_banco=" . count($vistoAgora) . "), maxPages={$maxPages}");
        $extrasMap = extraKeywordsPorCategoria();
        $catQueues = [];
        foreach ($cats as $cat) {
            $baseKws = json_decode((string) $cat['keywords_api'], true) ?: [];
            $extraKws = $extrasMap[$cat['slug']] ?? [];
            $allKws = array_values(array_unique(array_merge($baseKws, $extraKws)));
            $catQueues[] = [
                'cat' => $cat,
                'keywords' => $allKws,
            ];
        }

        // Fases em ordem de preferência para comissão extra, sem excluir produtos sem comissão extra:
        // 1) isAMSOffer=true, sortType=2 (mais vendidos com comissão extra)
        // 2) isAMSOffer=true, sortType=5 (maior comissão extra)
        // 3) isAMSOffer=null, sortType=2 (mais vendidos geral — traz também produtos comuns sem comissão extra)
        // 4) isAMSOffer=null, sortType=5 (maior comissão geral)
        // 5) isAMSOffer=null, sortType=1 (relevância geral)
        $fases = [
            ['label' => 'AMS mais vendidos (comissão extra)', 'ams' => true,  'sort' => 2, 'max_pages' => $maxPages],
            ['label' => 'AMS maior comissão (comissão extra)', 'ams' => true,  'sort' => 5, 'max_pages' => min($maxPages, 2)],
            ['label' => 'Geral mais vendidos (inclui sem extra)', 'ams' => null, 'sort' => 2, 'max_pages' => $maxPages],
            ['label' => 'Geral maior comissão (inclui sem extra)', 'ams' => null, 'sort' => 5, 'max_pages' => min($maxPages, 4)],
            ['label' => 'Geral relevância (inclui sem extra)', 'ams' => null,  'sort' => 1, 'max_pages' => min($maxPages, 6)],
        ];

        $maxKws = max(array_map(fn($q) => count($q['keywords']), $catQueues));

        foreach ($fases as $faseIdx => $fase) {
            if ($faseIdx < $startPhase) continue;
            if ($totalAtivos >= $targetTotal) break;
            cronLog("=== Fase: {$fase['label']} | ativos={$totalAtivos}/{$targetTotal} ===");

            $kwStart = ($faseIdx === 0 && $startKw > 0) ? $startKw : 0;
            // Round-robin por keyword entre as 5 categorias para manter distribuição equilibrada
            for ($kwIdx = $kwStart; $kwIdx < $maxKws; $kwIdx++) {
                if ($totalAtivos >= $targetTotal) break;

                foreach ($catQueues as $cq) {
                    if ($totalAtivos >= $targetTotal) break;
                    if (!isset($cq['keywords'][$kwIdx])) continue;

                    $cat = $cq['cat'];
                    $kw = (string) $cq['keywords'][$kwIdx];

                    for ($page = 1; $page <= $fase['max_pages']; $page++) {
                        if ($totalAtivos >= $targetTotal) break;

                        $pageInfo = null;
                        try {
                            $ofertas = shopeeBuscarOfertas($kw, $page, 50, $fase['sort'], $fase['ams'], $pageInfo);
                        } catch (Throwable $e) {
                            $erros[] = "API [{$kw} p{$page}]: " . $e->getMessage();
                            break;
                        }

                        if (empty($ofertas)) {
                            break;
                        }

                        // Ordena lote priorizando comissão extra maior
                        usort($ofertas, static function (array $a, array $b): int {
                            $cmp = ($b['comissao_extra'] <=> $a['comissao_extra']);
                            if ($cmp !== 0) return $cmp;
                            $cmp = ($b['comissao_extra_rate'] <=> $a['comissao_extra_rate']);
                            if ($cmp !== 0) return $cmp;
                            return ($b['vendas'] <=> $a['vendas']);
                        });

                        foreach ($ofertas as $o) {
                            if ($totalAtivos >= $targetTotal) break;
                            try {
                                $r = processarOferta($pdo, $o, (int) $cat['id'], (string) $cat['slug'], $vistoAgora, $lojaCache, true);
                                if ($r === 'novo') {
                                    $novos++;
                                    $totalAtivos++;
                                    if (!empty($o['comissao_extra'])) $extrasNovos++;
                                } elseif ($r === 'atualizado') {
                                    $atualizados++;
                                }
                            } catch (Throwable $e) {
                                $erros[] = "Produto {$o['item_id']}: " . $e->getMessage();
                            }
                        }

                        if (empty($pageInfo['hasNextPage'])) {
                            break;
                        }
                        usleep(120000); // 0,12s entre páginas
                    }
                }

                if ($kwIdx % 3 === 0 || $totalAtivos >= $targetTotal) {
                    cronLog("Progresso kw#{$kwIdx}: ativos={$totalAtivos}/{$targetTotal}, novos={$novos} (comissao_extra={$extrasNovos})");
                }
            }
        }
    }

    // Atualiza contagem de ofertas por loja
    $pdo->exec("
        UPDATE lojas l
        LEFT JOIN (
            SELECT loja_id, COUNT(*) AS cnt FROM produtos WHERE ativo = 1 AND loja_id IS NOT NULL GROUP BY loja_id
        ) p ON p.loja_id = l.id
        SET l.total_ofertas = COALESCE(p.cnt, 0)
    ");

    // --- Regeneração do sitemap ---
    gerarSitemap($pdo);

} catch (Throwable $e) {
    $erros[] = 'Geral: ' . $e->getMessage();
}

$status = empty($erros) ? 'sucesso' : (($novos + $atualizados) > 0 ? 'parcial' : 'erro');
registrarLog($pdo, $novos, $atualizados, $inativados, $erros, $inicio, $status);
cronLog("Fim: novos={$novos} (extra={$extrasNovos}) atualizados={$atualizados} inativados={$inativados} erros=" . count($erros) . " tempo=" . round(microtime(true) - $inicio, 2) . "s");

// ============================================================
// Funções
// ============================================================

function mergePreferindoExtra(array $ams, array $geral): array
{
    $byId = [];
    foreach ($ams as $o) {
        if (!empty($o['item_id'])) {
            $byId[(int) $o['item_id']] = $o;
        }
    }
    foreach ($geral as $o) {
        $id = (int) ($o['item_id'] ?? 0);
        if ($id > 0 && !isset($byId[$id])) {
            $byId[$id] = $o;
        }
    }
    $lista = array_values($byId);
    usort($lista, static function (array $a, array $b): int {
        $cmp = ($b['comissao_extra'] <=> $a['comissao_extra']);
        if ($cmp !== 0) return $cmp;
        return ($b['comissao_extra_rate'] <=> $a['comissao_extra_rate']);
    });
    return $lista;
}

function processarOferta(
    PDO $pdo,
    array $o,
    int $categoriaId,
    string $categoriaSlug,
    array &$vistos,
    array &$lojaCache = [],
    bool $skipUpdateIfExists = false
): ?string {
    if (empty($o['item_id']) || empty($o['titulo']) || empty($o['link'])) {
        return null;
    }
    if (isBlacklisted($o['titulo'])) {
        return null;
    }
    // Filtro rigoroso
    if ($o['avaliacao'] < MIN_AVALIACAO) return null;
    if ($o['vendas'] <= MIN_VENDAS) return null;
    if ($o['preco'] <= 0) return null;
    $temDesconto = $o['preco_original'] > $o['preco'];
    $temComissao = $o['comissao_rate'] > 0 || $o['comissao'] > 0;
    if (!$temDesconto && !$temComissao) return null;

    $itemId = (int) $o['item_id'];
    if ($skipUpdateIfExists && isset($vistos[$itemId])) {
        return null;
    }
    $vistos[$itemId] = true;

    $st = $pdo->prepare("SELECT id, preco_atual, slug FROM produtos WHERE item_id_shopee = ? LIMIT 1");
    $st->execute([$itemId]);
    $ex = $st->fetch();

    if ($ex && $skipUpdateIfExists) {
        return null;
    }

    // Loja (upsert com cache)
    $lojaId = null;
    if (!empty($o['loja_id'])) {
        $shopId = (int) $o['loja_id'];
        if (isset($lojaCache[$shopId])) {
            $lojaId = $lojaCache[$shopId];
        } else {
            $stLoja = $pdo->prepare("SELECT id FROM lojas WHERE shop_id_shopee = ? LIMIT 1");
            $stLoja->execute([$shopId]);
            $exLoja = $stLoja->fetch();
            if ($exLoja) {
                $lojaId = (int) $exLoja['id'];
                if (!$skipUpdateIfExists) {
                    $pdo->prepare("UPDATE lojas SET nome = ?, avaliacao = ?, atualizado_em = NOW() WHERE id = ?")
                        ->execute([$o['loja_nome'], $o['avaliacao'] ?: null, $lojaId]);
                }
            } else {
                $slugLoja = slugUnico($pdo, slugify($o['loja_nome'] ?: 'loja-' . $shopId), 'lojas');
                $pdo->prepare("INSERT INTO lojas (shop_id_shopee, nome, slug, avaliacao) VALUES (?,?,?,?)")
                    ->execute([$shopId, $o['loja_nome'] ?: 'Loja Shopee', $slugLoja, $o['avaliacao'] ?: null]);
                $lojaId = (int) $pdo->lastInsertId();
            }
            $lojaCache[$shopId] = $lojaId;
        }
    }

    $desconto = calcularDesconto($o['preco'], $o['preco_original']);
    $resumo = montarResumoGeo($o, $desconto);
    $specsJson = json_encode([
        'comissao_rate' => $o['comissao_rate'],
        'comissao_extra_rate' => $o['comissao_extra_rate'] ?? 0,
        'comissao_shopee_rate' => $o['comissao_shopee_rate'] ?? 0,
        'comissao_extra' => !empty($o['comissao_extra']),
    ], JSON_UNESCAPED_UNICODE);

    static $pesosCache = null;
    static $clusterCache = null;
    if ($pesosCache === null) {
        $pesosCache = carregarPesosComerciais($pdo);
        $clusterCache = [];
        try {
            foreach ($pdo->query("SELECT id, slug FROM seo_clusters") as $cr) {
                $clusterCache[$cr['slug']] = (int) $cr['id'];
            }
        } catch (Throwable $e) {
        }
    }
    $cls = classificarProduto([
        'categoria_id' => $categoriaId,
        'titulo' => $o['titulo'],
        'avaliacao' => $o['avaliacao'],
        'vendas' => $o['vendas'],
        'desconto_percentual' => $desconto,
        'imagem_url' => $o['imagem'],
        'especificacoes_json' => $specsJson,
        'comissao_extra' => !empty($o['comissao_extra']) ? 1 : 0,
        'comissao_rate' => $o['comissao_rate'],
        'comissao_extra_rate' => $o['comissao_extra_rate'] ?? 0,
        'ativo' => 1,
        'ultima_verificacao' => date('Y-m-d H:i:s'),
    ], $pesosCache);
    $tipoPet = $cls['tipo_pet'];
    $clusterId = $clusterCache[$cls['cluster_slug']] ?? null;
    $atributosJson = json_encode($cls['atributos'], JSON_UNESCAPED_UNICODE);

    if (!$ex) {
        $slug = slugUnico($pdo, slugify($o['titulo']));
        $pdo->prepare("
            INSERT INTO produtos
            (item_id_shopee, categoria_id, subcategoria_slug, cluster_id, loja_id, titulo, marca, keyword_principal, slug,
             preco_atual, preco_original, desconto_percentual, avaliacao, vendas, comissao_extra, comissao_rate, comissao_extra_rate, score_comercial,
             imagem_url, link_afiliado, especificacoes_json, atributos_json, resumo_geo, tipo_pet, ativo, ultima_verificacao)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,NOW())
        ")->execute([
            $itemId, $categoriaId, $cls['subcategoria_slug'], $clusterId, $lojaId,
            mb_substr($o['titulo'], 0, 255), $cls['marca'], $cls['keyword_principal'], $slug,
            $o['preco'], $o['preco_original'], $desconto, $o['avaliacao'], $o['vendas'],
            $cls['comissao_extra'], $cls['comissao_rate'], $cls['comissao_extra_rate'], $cls['score_comercial'],
            mb_substr($o['imagem'], 0, 500), $o['link'],
            $specsJson, $atributosJson, $resumo, $tipoPet,
        ]);
        $pid = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO historico_precos (produto_id, preco) VALUES (?,?)")
            ->execute([$pid, $o['preco']]);
        return 'novo';
    }

    // Atualização + histórico só se o preço mudou
    $pid = (int) $ex['id'];
    if (abs((float) $ex['preco_atual'] - $o['preco']) > 0.009) {
        $pdo->prepare("INSERT INTO historico_precos (produto_id, preco) VALUES (?,?)")
            ->execute([$pid, $o['preco']]);
    }
    $pdo->prepare("
        UPDATE produtos SET
          categoria_id = ?, subcategoria_slug = ?, cluster_id = ?, loja_id = ?, titulo = ?, marca = ?, keyword_principal = ?,
          preco_atual = ?, preco_original = ?, desconto_percentual = ?, avaliacao = ?, vendas = ?,
          comissao_extra = ?, comissao_rate = ?, comissao_extra_rate = ?, score_comercial = ?,
          imagem_url = ?, link_afiliado = ?, especificacoes_json = ?, atributos_json = ?, resumo_geo = ?, tipo_pet = ?, ativo = 1, ultima_verificacao = NOW()
        WHERE id = ?
    ")->execute([
        $categoriaId, $cls['subcategoria_slug'], $clusterId, $lojaId, mb_substr($o['titulo'], 0, 255), $cls['marca'], $cls['keyword_principal'],
        $o['preco'], $o['preco_original'], $desconto, $o['avaliacao'], $o['vendas'],
        $cls['comissao_extra'], $cls['comissao_rate'], $cls['comissao_extra_rate'], $cls['score_comercial'],
        mb_substr($o['imagem'], 0, 500), $o['link'], $specsJson, $atributosJson, $resumo, $tipoPet, $pid,
    ]);
    return 'atualizado';
}

function montarResumoGeo(array $o, ?int $desconto): string
{
    $linhas = [];
    $linhas[] = 'Indicação: ' . $o['titulo'];
    $linhas[] = 'Preço monitorado: ' . formatarPreco($o['preco']) . ($desconto ? " ({$desconto}% off no preço original)" : '');
    $linhas[] = 'Avaliação: ' . number_format($o['avaliacao'], 1, ',', '.') . ' de 5, com ' . number_format($o['vendas'], 0, ',', '.') . ' vendas.';
    $linhas[] = 'Loja: ' . ($o['loja_nome'] ?: 'Shopee') . '.';
    $linhas[] = 'Aviso: link de afiliado Shopee. O MaxPet pode receber comissão sem custo extra. Confirme o preço final na Shopee.';
    return implode("\n", $linhas);
}

function limparInativos(PDO $pdo): int
{
    $st = $pdo->prepare("
        UPDATE produtos SET ativo = 0
        WHERE ativo = 1
          AND (ultima_verificacao IS NULL OR ultima_verificacao < DATE_SUB(NOW(), INTERVAL ? DAY))
    ");
    $st->execute([INACTIVE_DAYS]);
    return $st->rowCount();
}

function gerarSitemap(PDO $pdo): void
{
    gerarSitemapsSegmentados($pdo, __DIR__ . '/..');
}

function registrarLog(?PDO $pdo, int $novos, int $atual, int $inativos, array $erros, float $inicio, string $status): void
{
    if (!$pdo) return;
    $tempo = round(microtime(true) - $inicio, 2);
    $pdo->prepare("
        INSERT INTO cron_logs (produtos_novos, produtos_atualizados, produtos_inativados, erros, tempo_execucao, status)
        VALUES (?,?,?,?,?,?)
    ")->execute([$novos, $atual, $inativos, $erros ? implode("\n", array_slice($erros, 0, 20)) : null, $tempo, $status]);
}
