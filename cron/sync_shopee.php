<?php
/**
 * MaxPet — cron/sync_shopee.php
 * Sincronização Shopee Affiliate (GraphQL productOfferV2)
 * Prioriza ofertas com comissão extra (AMS / sellerCommissionRate > 0),
 * sem excluir ofertas regulares sem comissão extra.
 *
 * USO DIÁRIO NO CPANEL (HostGator):
 *   php /home/SEU_USUARIO/public_html/cron/sync_shopee.php --token=SEU_TOKEN --limit=500
 *   (A cota --limit=500 conta APENAS produtos NOVOS; não gasta vagas reatualizando existentes.)
 *   (Produtos não revisitados NÃO são mais inativados automaticamente; use --prune-days=90 somente se desejar limpeza explícita.)
 *
 * CARGA EM LOTE (CLI, ex. +20000 produtos novos distintos):
 *   php cron/sync_shopee.php --token=SEU_TOKEN --add=20000 --max-pages=15 --skip-sitemap
 *
 * Proteção: só roda via CLI, ou via HTTP com ?token=CRON_TOKEN.
 */
declare(strict_types=1);

$isCli = PHP_SAPI === 'cli';
$opts = $isCli ? getopt('', [
    'token:', 'target::', 'add::', 'start-kw::', 'start-phase::',
    'max-pages::', 'limit::', 'daily-limit::', 'prune-days::',
    'skip-sitemap', 'max-api-calls::',
]) : [];
$targetTotal = $isCli ? max(0, (int) ($opts['target'] ?? 0)) : 0;
$addCount = $isCli ? max(0, (int) ($opts['add'] ?? 0)) : 0;
$startKw = $isCli ? max(0, (int) ($opts['start-kw'] ?? 0)) : 0;
$startPhase = $isCli ? max(0, (int) ($opts['start-phase'] ?? 0)) : 0;
$dailyLimit = $isCli ? max(0, (int) ($opts['limit'] ?? ($opts['daily-limit'] ?? 0))) : 0;
$pruneDays = $isCli ? max(0, (int) ($opts['prune-days'] ?? 0)) : 0; // 0 = desativado (evita inativação em massa)
$skipSitemap = $isCli && array_key_exists('skip-sitemap', $opts);
$maxApiCalls = $isCli ? max(0, (int) ($opts['max-api-calls'] ?? ($dailyLimit > 0 ? 180 : 0))) : 40;
$isBulk = ($targetTotal > 0 || $addCount > 0);
$maxPages = $isCli ? max(1, (int) ($opts['max-pages'] ?? ($isBulk ? 15 : ($dailyLimit > 0 ? 5 : 2)))) : 1;

set_time_limit($isBulk ? 0 : ($dailyLimit > 0 ? 600 : 180));
ini_set('memory_limit', $isBulk ? '768M' : '384M');

$inicio = microtime(true);
$novos = 0;
$atualizados = 0;
$inativados = 0;
$extrasNovos = 0;
$apiCalls = 0;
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
            'leite pet filhote', 'comedouro duplo inox', 'ração magnus', 'ração farmina',
            'ração special cat', 'ração friskies', 'sachê whiskas', 'sachê pedigree',
            'sachê golden gato', 'sachê premier', 'dreamies gato', 'petisco dental cachorro',
            'bifinho cachorro', 'biscoito kelco', 'palito cachorro', 'orelha bovina cachorro',
            'traqueia bovina cachorro', 'comedouro lento cachorro', 'comedouro elevado cachorro',
            'comedouro porcelana gato', 'tigela inox cachorro', 'porta ração hermético',
            'ração hipoalergênica', 'ração renal gato', 'ração obesidade cachorro', 'ração sênior cachorro',
        ],
        'higiene-e-cuidados' => [
            'tapete higiênico 30 unidades', 'tapete higiênico super seco', 'areia pipicat',
            'areia viva verde', 'granulado higiênico gato', 'lenço umedecido pet',
            'fralda cachorro', 'perfume pet', 'desinfetante pet', 'herbalvet',
            'limpa orelha pet', 'rasqueadeira pet', 'luva tira pelos', 'cata caca cachorro',
            'pá areia gato', 'caixa areia fechada gato', 'banheiro gato', 'hidratante patinhas pet',
            'tapete higiênico 50 unidades', 'tapete higiênico 100 unidades', 'areia katbom',
            'areia meau', 'tapete higiênico lavável', 'areia biodegradável mandioca',
            'areia sílica gato', 'areia bentonita gato', 'granulado madeira gato',
            'banheiro inteligente cachorro', 'grama sintética pet', 'eliminador odor urina pet',
            'educador sanitário pet', 'xixi pode', 'xixi não pode', 'limpa lágrima pet',
            'escova dentes pet', 'creme dental cachorro', 'shampoo neutro pet', 'banho a seco pet',
            'colônia pet', 'toalha mágica pet', 'saquinho cata caca refil', 'porta saquinho pet',
            'removedor pelos roupa pet', 'rolo adesivo tira pelos', 'escova vapor pet',
            'cortador unha pet', 'lixa unha elétrica pet', 'pinça carrapato',
            'tapete coletor areia gato', 'caixa areia grande gato', 'caixa areia aberta gato',
        ],
        'saude-e-bem-estar' => [
            'simparic', 'bravecto', 'nexgard', 'antipulgas pipeta', 'coleira seresto',
            'vermífugo drontal', 'probiótico pet', 'ômega 3 pet', 'suplemento articular pet',
            'colírio pet', 'pomada cicatrizante pet', 'tapete refrescante pet',
            'antipulgas revolution', 'advocate gato', 'frontline', 'condroitina pet',
            'shampoo clorexidina pet', 'otológico pet', 'antipulgas credeli',
            'vermífugo milbemax', 'vermífugo endogard', 'vermífugo canex',
            'roupa cirúrgica cachorro', 'roupa cirúrgica gato', 'colar elizabetano gato',
            'colar elizabetano cachorro', 'floral pet ansiedade', 'calmante natural pet',
            'vitamina cachorro', 'vitamina gato', 'suplemento pelo pet', 'glicopan pet',
            'organnact', 'vetnil', 'bactrovet', 'ungueto pet', 'spray antipulgas ambiente',
            'talco antipulgas', 'shampoo cetoconazol pet', 'cicatrizante pet',
            'seringa dosadora pet', 'termômetro pet', 'bota protetora pata', 'tala ortopédica cachorro',
            'tapete térmico pet', 'gel dental pet', 'limpa tártaro cachorro', 'soro fisiológico pet',
        ],
        'camas-e-passeio' => [
            'cama pet', 'caminha cachorro grande', 'caminha gato', 'toca iglu gato',
            'arranhador torre gato', 'peitoral cachorro', 'guia retrátil', 'coleira gato',
            'rede gato janela', 'prateleira gato', 'cama ortopédica cachorro',
            'cama impermeável cachorro', 'colchonete cachorro grande', 'casinha cachorro plástico',
            'peitoral h cachorro', 'bebedouro portátil passeio', 'cama nuvem pet',
            'cama donut gato', 'cama sofa cachorro', 'edredom manta pet', 'cobertor pet',
            'casinha madeira cachorro', 'casinha gato mdf', 'arranhador parede gato',
            'arranhador poste sisal', 'arranhador cama gato', 'nicho gato parede',
            'guia unificada cachorro', 'guia corda cachorro', 'peitoral antipuxão cachorro',
            'peitoral gato guia', 'coleira peitoral filhote', 'coleira couro cachorro',
            'coleira led cachorro', 'medalha identificação pet', 'focinheira cachorro',
            'tapete gelado cachorro', 'escada rampa sofá cachorro', 'cabana toca cachorro',
        ],
        'brinquedos-pet' => [
            'brinquedo cachorro', 'brinquedo gato', 'bolinha cachorro', 'corda mordedor',
            'kong cachorro', 'pelúcia cachorro', 'arranhador papelão gato', 'laser gato',
            'ratinho brinquedo gato', 'tapete lambedor pet', 'comedouro interativo pet',
            'frisbee cachorro', 'mordedor nylon cachorro', 'bolinha cravo cachorro',
            'catnip spray', 'brinquedo pena gato', 'kit brinquedos gato', 'kit brinquedos cachorro',
            'arranhador sofá gato', 'graminha gato', 'túnel gato', 'varinha gato pena',
            'mordedor osso borracha', 'brinquedo recheável cachorro', 'brinquedo apito cachorro',
            'tapete farejador pet', 'macaco pelúcia cachorro', 'pato pelúcia cachorro',
            'torre bolinhas gato', 'bolinha catnip', 'brinquedo piscina cachorro',
            'lanzador bolinha cachorro', 'corda nó cachorro', 'osso nylon forte',
            'mordedor escova dentes', 'bola interativa led pet', 'pelúcia com catnip',
            'circuito trilha gato', 'brinquedo ventosa gato', 'pista interativa gato',
        ],
        'roupas-e-acessorios-pet' => [
            'roupa cachorro', 'roupa gato', 'moletom cachorro', 'capa de chuva cachorro',
            'vestido cachorro', 'casaco pet', 'bandana cachorro', 'laço pet banho e tosa',
            'gravata borboleta pet', 'fantasia cachorro', 'sapatinho cachorro', 'meia cachorro',
            'pijama cachorro', 'jaqueta cachorro inverno', 'suéter tricô cachorro',
            'colete acolchoado pet', 'roupinha filhote cachorro', 'camiseta cachorro verão',
            'chapéu boné pet', 'óculos sol cachorro', 'gargantilha colar pet',
            'kit laços pet atacado', 'adesivo pet', 'bico pato pet', 'presilha pelo pet',
            'roupa cachorro grande', 'roupa cachorro porte médio', 'roupa shih tzu',
            'roupa yorkshire', 'roupa pinscher', 'roupa bulldog francês', 'roupa sphynx gato',
            'capa de chuva gato', 'bota chuva cachorro', 'enfeite pet natal', 'roupa junina pet',
        ],
        'transporte-e-viagem-pet' => [
            'caixa de transporte cachorro', 'caixa de transporte gato', 'mochila transporte gato',
            'mochila panorâmica pet', 'bolsa transporte cachorro', 'bolsa transporte gato',
            'assento carro pet', 'capa banco carro pet', 'cinto segurança pet carro',
            'carrinho passeio pet', 'cercado dobrável pet', 'cercado grade cachorro',
            'grade portão pet', 'portão segurança cachorro', 'mala viagem pet',
            'bolsa passeio pet ombro', 'canguru transporte pet', 'caixa transporte aérea pet',
            'caixa transporte n1', 'caixa transporte n2', 'caixa transporte n3',
            'bolsa transporte avião pet', 'protetor porta carro pet', 'rede divisória carro pet',
            'kit viagem pet comedouro', 'mochila cápsula gato', 'barreira segurança pet',
            'cercado plástico cachorro', 'tenda portátil pet', 'piscina dobrável cachorro',
            'mochila canguru cachorro', 'bolsa transporte roedor', 'bebedouro viagem cachorro',
        ],
        'tecnologia-pet' => [
            'comedouro automático pet', 'alimentador automático cachorro', 'alimentador automático gato',
            'bebedouro automático pet', 'fonte água gato', 'fonte de água gato inox',
            'fonte bebedouro gato', 'bebedouro fonte gato 2l', 'filtro fonte água gato',
            'câmera pet wifi', 'câmera monitorar cachorro', 'rastreador gps cachorro',
            'rastreador pet bluetooth', 'tag gps pet', 'caixa areia autolimpante',
            'caixa areia automática gato', 'brinquedo eletrônico gato', 'bola robô gato',
            'secador automático pet', 'cortador unha elétrico pet', 'dispensador petiscos câmera',
            'bebedouro inteligente wifi pet', 'coleira gps cachorro', 'fonte cerâmica gato',
            'bomba reposição fonte gato', 'comedouro automático câmera', 'laser automático gato',
            'coleira anti latido', 'apito ultrassônico adestramento', 'campainha treinamento pet',
            'fonte água pet silenciosa', 'fonte bebedouro usb pet', 'tapete aquecido elétrico pet',
            'esterilizador uv bebedouro pet',
        ],
        'banho-e-tosa-profissional' => [
            'máquina tosa pet', 'máquina tosa kemei', 'máquina tosa andis', 'máquina tosa wahl',
            'lâmina máquina tosa', 'soprador secador pet', 'soprador kyklon', 'secador pet pedestal',
            'tesoura tosa reta', 'tesoura tosa curva', 'tesoura desbaste pet',
            'rasqueadeira profissional pet', 'pente aço inox pet', 'desembolador pelos pet',
            'kit banho e tosa', 'shampoo pet 5 litros', 'condicionador pet 5 litros',
            'shampoo neutralizador odor 5l', 'shampoo branqueador pet 5l', 'shampoo filhote 5l',
            'mesa tosa pet', 'guia contenção banho tosa', 'laço banho tosa', 'avental banho tosa',
            'biqueira soprador pet', 'adaptador lâmina tosa', 'óleo lubrificante máquina tosa',
            'lixa unha pet profissional', 'alicate unha cachorro profissional', 'carda pet',
            'escova pinos pet', 'pente antipulgas aço', 'pente desembaraçador pet',
            'borrifador banho pet', 'banheira pet dobrável',
        ],
        'aves-e-passaros' => [
            'gaiola calopsita', 'viveiro pássaros', 'brinquedo calopsita', 'poleiro calopsita',
            'ração calopsita', 'extrusada calopsita', 'ninho calopsita', 'comedouro pássaros',
            'bebedouro pássaros', 'banheira pássaros', 'gaiola periquito', 'gaiola canário',
            'gaiola coleiro', 'gaiola papagaio', 'gaiola trinca ferro', 'gaiola agapornis',
            'ração nutrópica calopsita', 'ração megazoo', 'mistura sementes calopsita',
            'farinhada aves', 'playground calopsita', 'escada brinquedo pássaros',
            'balanço calopsita', 'osso de siba aves', 'suplemento aves', 'vitamina pássaros',
            'ninho periquito', 'bebedouro automático pássaros', 'capa gaiola pássaros',
            'suporte pedestal gaiola', 'maleta transporte aves', 'poleiro natural madeira',
            'anel identificação aves', 'grit mineral pássaros', 'ração beija flor',
        ],
        'aquarismo-e-peixes' => [
            'filtro aquário', 'filtro hang on aquário', 'filtro canister aquário', 'bomba submersa aquário',
            'aquário betta', 'aquário completo', 'luminária led aquário', 'termostato aquário',
            'aquecedor aquário', 'ração peixe betta', 'ração peixe kinguio', 'ração peixe tropical',
            'ração alcon', 'ração sera', 'ração poytara', 'decoração aquário',
            'planta artificial aquário', 'cascalho substrato aquário', 'tronco resina aquário',
            'mídia biológica aquário', 'cerâmica filtro aquário', 'perlon aquário', 'carvão ativado aquário',
            'sifão limpeza aquário', 'condicionador água aquário', 'anticloro aquário',
            'teste ph aquário', 'teste amônia aquário', 'alimentador automático peixes',
            'compressor ar oxigenador aquário', 'pedra porosa aquário', 'mangueira silicone aquário',
            'rede pega peixe', 'termômetro adesivo aquário', 'limpador magnético vidro aquário',
            'acelerador biológico aquário', 'skimmer aquário',
        ],
        'roedores-e-pequenos-animais' => [
            'gaiola hamster', 'roda exercício hamster', 'cercado coelho', 'feno coelho',
            'feno tifton', 'ração hamster', 'ração coelho', 'ração porquinho da índia',
            'serragem hamster', 'maravalha prensada roedores', 'granulado madeira roedores',
            'bebedouro hamster', 'bebedouro coelho', 'comedouro roedores', 'toca coelho',
            'casa hamster', 'túnel hamster', 'tubo gaiola hamster', 'globo exercício hamster',
            'pó banho chinchila', 'brinquedo madeira roedores', 'pedra mineral coelho',
            'alfafa coelho', 'banheiro coelho', 'soft cama hamster', 'peitoral guia coelho',
            'escova coelho', 'gaiola porquinho da índia', 'gaiola chinchila', 'gaiola ratinho twister',
            'ração furão', 'ração tartaruga aquática', 'aquaterrário tartaruga',
            'ração jabuti', 'lâmpada uvb répteis', 'substrato répteis', 'comedouro répteis',
        ],
    ];
}

try {
    $cats = $pdo->query("SELECT * FROM categorias WHERE ativo = 1 ORDER BY ordem ASC")->fetchAll();
    $catSlugMap = [];
    foreach ($cats as $c) {
        $catSlugMap[(string) $c['slug']] = (int) $c['id'];
    }
    $totalAtivos = (int) $pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo = 1")->fetchColumn();
    if ($addCount > 0) {
        $totalBase = (int) $pdo->query("SELECT COUNT(*) FROM produtos")->fetchColumn();
        $targetTotal = $totalBase + $addCount;
    }

    // Pré-carrega TODOS os item_id_shopee já existentes para garantir 100% de itens distintos
    foreach ($pdo->query("SELECT item_id_shopee FROM produtos") as $rowEx) {
        $vistoAgora[(int) $rowEx['item_id_shopee']] = true;
    }
    $totalExistentesInicial = count($vistoAgora);
    cronLog("Base atual: {$totalExistentesInicial} produtos únicos ({$totalAtivos} ativos).");

    if ($targetTotal <= 0) {
        // --- Modo cron diário: cota --limit=500 conta APENAS PRODUTOS NOVOS ---
        $cotaNovos = $dailyLimit > 0 ? $dailyLimit : 0;
        $extrasMap = extraKeywordsPorCategoria();

        // Monta fila balanceada por categoria com rotação diária por date('z')
        $catQueues = [];
        foreach ($cats as $cat) {
            $baseKws = json_decode((string) $cat['keywords_api'], true) ?: [];
            $extraKws = $extrasMap[$cat['slug']] ?? [];
            $allKws = array_values(array_unique(array_merge($baseKws, $extraKws)));
            $offset = count($allKws) > 0 ? (((int) date('z') * 7) % count($allKws)) : 0;
            if ($offset > 0) {
                $allKws = array_merge(array_slice($allKws, $offset), array_slice($allKws, 0, $offset));
            }
            $catQueues[] = ['cat' => $cat, 'keywords' => $allKws];
        }
        $maxKws = max(array_map(fn($q) => count($q['keywords']), $catQueues));

        $fasesDia = [
            ['label' => 'AMS mais vendidos', 'ams' => true, 'sort' => 2, 'pages' => $maxPages],
            ['label' => 'Geral mais vendidos', 'ams' => null, 'sort' => 2, 'pages' => $maxPages],
            ['label' => 'Geral maior comissão', 'ams' => null, 'sort' => 5, 'pages' => min($maxPages, 3)],
            ['label' => 'Geral relevância', 'ams' => null, 'sort' => 1, 'pages' => min($maxPages, 3)],
        ];

        foreach ($fasesDia as $fase) {
            if ($cotaNovos > 0 && $novos >= $cotaNovos) break;
            if ($maxApiCalls > 0 && $apiCalls >= $maxApiCalls) break;

            for ($kwIdx = 0; $kwIdx < $maxKws; $kwIdx++) {
                if ($cotaNovos > 0 && $novos >= $cotaNovos) break;
                if ($maxApiCalls > 0 && $apiCalls >= $maxApiCalls) break;

                foreach ($catQueues as $cq) {
                    if ($cotaNovos > 0 && $novos >= $cotaNovos) break;
                    if ($maxApiCalls > 0 && $apiCalls >= $maxApiCalls) break;
                    if (!isset($cq['keywords'][$kwIdx])) continue;

                    $cat = $cq['cat'];
                    $kw = (string) $cq['keywords'][$kwIdx];

                    for ($page = 1; $page <= $fase['pages']; $page++) {
                        if ($cotaNovos > 0 && $novos >= $cotaNovos) break;
                        if ($maxApiCalls > 0 && $apiCalls >= $maxApiCalls) break;

                        $pageInfo = null;
                        $apiCalls++;
                        try {
                            $ofertas = shopeeBuscarOfertas($kw, $page, CRON_BATCH_SIZE, $fase['sort'], $fase['ams'], $pageInfo);
                        } catch (Throwable $e) {
                            $erros[] = "API [{$kw} p{$page}]: " . $e->getMessage();
                            break;
                        }

                        if (empty($ofertas)) {
                            break;
                        }

                        // Ordena lote priorizando comissão extra maior, sem excluir itens sem comissão extra
                        usort($ofertas, static function (array $a, array $b): int {
                            $cmp = ($b['comissao_extra'] <=> $a['comissao_extra']);
                            if ($cmp !== 0) return $cmp;
                            return ($b['comissao_extra_rate'] <=> $a['comissao_extra_rate']);
                        });

                        foreach ($ofertas as $o) {
                            if ($cotaNovos > 0 && $novos >= $cotaNovos) break;
                            try {
                                $r = processarOferta($pdo, $o, (int) $cat['id'], (string) $cat['slug'], $vistoAgora, $lojaCache, true);
                                if ($r === 'novo') {
                                    $novos++;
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
                        usleep(120000);
                    }
                }
            }
        }

        // Proteção contra inativação em massa: só inativa se --prune-days=N for informado explicitamente
        if ($pruneDays > 0) {
            $inativados = limparInativos($pdo, $pruneDays);
        }
    } else {
        // --- Modo carga em massa (ex. --add=20000 ou --target=31714) ---
        $totalBase = $totalExistentesInicial;
        cronLog("Modo carga em massa: base={$totalBase} -> meta={$targetTotal} (+". max(0, $targetTotal - $totalBase) ." novos) | max_pages={$maxPages}");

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

        // 8 fases em ordem de preferência para comissão extra e máxima descoberta de itens únicos
        $fases = [
            ['label' => 'AMS mais vendidos (comissão extra)', 'ams' => true,  'sort' => 2, 'max_pages' => $maxPages],
            ['label' => 'AMS maior comissão (comissão extra)', 'ams' => true,  'sort' => 5, 'max_pages' => min($maxPages, 6)],
            ['label' => 'Geral mais vendidos (inclui sem extra)', 'ams' => null, 'sort' => 2, 'max_pages' => $maxPages],
            ['label' => 'Geral maior comissão (inclui sem extra)', 'ams' => null, 'sort' => 5, 'max_pages' => min($maxPages, 6)],
            ['label' => 'Geral relevância (inclui sem extra)', 'ams' => null,  'sort' => 1, 'max_pages' => min($maxPages, 8)],
            ['label' => 'AMS relevância (comissão extra)', 'ams' => true, 'sort' => 1, 'max_pages' => min($maxPages, 6)],
            ['label' => 'Geral menor preço (inclui sem extra)', 'ams' => null, 'sort' => 4, 'max_pages' => min($maxPages, 5)],
            ['label' => 'Geral maior preço (inclui sem extra)', 'ams' => null, 'sort' => 3, 'max_pages' => min($maxPages, 5)],
        ];

        $maxKws = max(array_map(fn($q) => count($q['keywords']), $catQueues));

        foreach ($fases as $faseIdx => $fase) {
            if ($faseIdx < $startPhase) continue;
            if ($totalBase >= $targetTotal) break;
            cronLog("=== Fase {$faseIdx}: {$fase['label']} | total={$totalBase}/{$targetTotal} novos={$novos} ===");

            $kwStart = ($faseIdx === $startPhase && $startKw > 0) ? $startKw : 0;
            for ($kwIdx = $kwStart; $kwIdx < $maxKws; $kwIdx++) {
                if ($totalBase >= $targetTotal) break;

                foreach ($catQueues as $cq) {
                    if ($totalBase >= $targetTotal) break;
                    if (!isset($cq['keywords'][$kwIdx])) continue;

                    $cat = $cq['cat'];
                    $kw = (string) $cq['keywords'][$kwIdx];

                    for ($page = 1; $page <= $fase['max_pages']; $page++) {
                        if ($totalBase >= $targetTotal) break;

                        $pageInfo = null;
                        $apiCalls++;
                        try {
                            $ofertas = shopeeBuscarOfertas($kw, $page, 50, $fase['sort'], $fase['ams'], $pageInfo);
                        } catch (Throwable $e) {
                            $erros[] = "API [{$kw} p{$page}]: " . $e->getMessage();
                            break;
                        }

                        if (empty($ofertas)) {
                            break;
                        }

                        usort($ofertas, static function (array $a, array $b): int {
                            $cmp = ($b['comissao_extra'] <=> $a['comissao_extra']);
                            if ($cmp !== 0) return $cmp;
                            $cmp = ($b['comissao_extra_rate'] <=> $a['comissao_extra_rate']);
                            if ($cmp !== 0) return $cmp;
                            return ($b['vendas'] <=> $a['vendas']);
                        });

                        foreach ($ofertas as $o) {
                            if ($totalBase >= $targetTotal) break;
                            try {
                                $r = processarOferta($pdo, $o, (int) $cat['id'], (string) $cat['slug'], $vistoAgora, $lojaCache, true);
                                if ($r === 'novo') {
                                    $novos++;
                                    $totalBase++;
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
                        usleep(60000);
                    }
                }

                if ($kwIdx % 2 === 0 || $totalBase >= $targetTotal) {
                    cronLog("Progresso f{$faseIdx}/kw#{$kwIdx}: total={$totalBase}/{$targetTotal}, novos={$novos} (extra={$extrasNovos}), api={$apiCalls}, erros=" . count($erros));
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
    if (!$skipSitemap) {
        gerarSitemap($pdo);
    }

} catch (Throwable $e) {
    $erros[] = 'Geral: ' . $e->getMessage();
}

$status = empty($erros) ? 'sucesso' : (($novos + $atualizados) > 0 ? 'parcial' : 'erro');
registrarLog($pdo, $novos, $atualizados, $inativados, $erros, $inicio, $status);
cronLog("Fim: novos={$novos} (extra={$extrasNovos}) atualizados={$atualizados} inativados={$inativados} api_calls={$apiCalls} erros=" . count($erros) . " tempo=" . round(microtime(true) - $inicio, 2) . "s");

// ============================================================
// Funções
// ============================================================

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
        'categoria_slug' => $categoriaSlug,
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

function limparInativos(PDO $pdo, int $days): int
{
    if ($days <= 0) return 0;
    $st = $pdo->prepare("
        UPDATE produtos SET ativo = 0
        WHERE ativo = 1
          AND (ultima_verificacao IS NULL OR ultima_verificacao < DATE_SUB(NOW(), INTERVAL ? DAY))
    ");
    $st->execute([$days]);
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
