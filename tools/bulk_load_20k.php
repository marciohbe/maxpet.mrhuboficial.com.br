<?php
/**
 * MaxPet — tools/bulk_load_20k.php
 * Carregador rápido em lote com curl_multi + transações InnoDB em lote.
 * Prioriza categorias novas e comissão extra (AMS), mas inclui também
 * ofertas regulares sem comissão extra (isAMSOffer=null) para maximizar
 * variedade e atingir +20.000 produtos 100% distintos dos já cadastrados.
 *
 * Uso CLI:
 *   php tools/bulk_load_20k.php --token=SEU_TOKEN --add=20000 [--concurrency=5] [--max-pages=12]
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Execute via CLI.\n");
}

set_time_limit(0);
ini_set('memory_limit', '768M');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/shopee_api.php';
require_once __DIR__ . '/../includes/classifier.php';

$opts = getopt('', ['token:', 'add::', 'target::', 'concurrency::', 'max-pages::', 'min-sales::']);
$token = $opts['token'] ?? '';
if (!hash_equals((string) CRON_TOKEN, (string) $token)) {
    fwrite(STDERR, "Token inválido.\n");
    exit(1);
}

$addCount = max(0, (int) ($opts['add'] ?? 20000));
$targetOpt = max(0, (int) ($opts['target'] ?? 0));
$concurrency = max(1, min(8, (int) ($opts['concurrency'] ?? 4)));
$maxPages = max(1, min(20, (int) ($opts['max-pages'] ?? 10)));
$minSales = isset($opts['min-sales']) ? max(0, (int) $opts['min-sales']) : MIN_VENDAS;

$lockFile = sys_get_temp_dir() . '/maxpet_bulk_20k.lock';
$lockFp = fopen($lockFile, 'c');
if (!$lockFp || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    exit("Outro processo bulk_load_20k já está em execução.\n");
}

function bLog(string $msg): void
{
    fwrite(STDOUT, '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n");
    fflush(STDOUT);
}

function buildGraphQLRequest(string $keyword, int $page, int $limit, int $sortType, ?bool $isAMSOffer): array
{
    $vars = [
        'keyword' => $keyword,
        'page' => $page,
        'limit' => $limit,
        'sortType' => $sortType,
    ];
    if ($isAMSOffer !== null) {
        $vars['isAMSOffer'] = $isAMSOffer;
        $query = PRODUCT_OFFER_AMS_QUERY;
    } else {
        $query = PRODUCT_OFFER_QUERY;
    }
    $payload = json_encode(['query' => $query, 'variables' => $vars], JSON_UNESCAPED_SLASHES);
    $ts = (string) time();
    $sig = hash('sha256', SHOPEE_APP_ID . $ts . $payload . SHOPEE_APP_SECRET);

    $ch = curl_init(SHOPEE_GRAPHQL_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: SHA256 Credential=' . SHOPEE_APP_ID . ', Timestamp=' . $ts . ', Signature=' . $sig,
        ],
    ]);
    return [$ch, $payload];
}

function fetchBatchMulti(array $tasks): array
{
    // $tasks: [['kw','page','sort','ams','cat_id','cat_slug'], ...]
    $mh = curl_multi_init();
    $handles = [];
    foreach ($tasks as $idx => $t) {
        [$ch] = buildGraphQLRequest($t['kw'], $t['page'], 50, $t['sort'], $t['ams']);
        curl_multi_add_handle($mh, $ch);
        $handles[$idx] = $ch;
    }

    $running = null;
    do {
        $status = curl_multi_exec($mh, $running);
        if ($running) {
            curl_multi_select($mh, 0.2);
        }
    } while ($running > 0 && $status === CURLM_OK);

    $results = [];
    foreach ($handles as $idx => $ch) {
        $raw = curl_multi_getcontent($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        $t = $tasks[$idx];
        if ($errno !== 0 || $http < 200 || $http >= 300 || !$raw) {
            $results[$idx] = ['task' => $t, 'ok' => false, 'nodes' => [], 'hasNext' => false, 'err' => $errno ? "CURL {$errno}" : "HTTP {$http}"];
            continue;
        }
        $data = json_decode((string) $raw, true);
        if (!is_array($data) || !empty($data['errors'])) {
            $code = $data['errors'][0]['extensions']['code'] ?? 'err';
            $results[$idx] = ['task' => $t, 'ok' => false, 'nodes' => [], 'hasNext' => false, 'err' => "GQL {$code}"];
            continue;
        }
        $conn = $data['data']['productOfferV2'] ?? [];
        $nodes = $conn['nodes'] ?? [];
        $hasNext = !empty($conn['pageInfo']['hasNextPage']);
        $results[$idx] = ['task' => $t, 'ok' => true, 'nodes' => $nodes, 'hasNext' => $hasNext, 'err' => null];
    }
    curl_multi_close($mh);
    return $results;
}

function getAllKeywordsOrdered(PDO $pdo): array
{
    // Reaproveita o banco expandido de sync_shopee.php? Mais seguro embutir lista limpa e colocar novas categorias primeiro!
    $cats = $pdo->query("SELECT id, slug, keywords_api FROM categorias WHERE ativo = 1 ORDER BY ordem ASC")->fetchAll();
    $catMap = [];
    foreach ($cats as $c) {
        $catMap[(string) $c['slug']] = [
            'id' => (int) $c['id'],
            'base' => json_decode((string) $c['keywords_api'], true) ?: [],
        ];
    }

    $extra = [
        'roupas-e-acessorios-pet' => [
            'roupa cachorro', 'roupa gato', 'moletom cachorro', 'capa de chuva cachorro', 'vestido cachorro',
            'casaco pet', 'bandana cachorro', 'laço pet banho e tosa', 'gravata borboleta pet', 'fantasia cachorro',
            'sapatinho cachorro', 'meia cachorro', 'pijama cachorro', 'jaqueta cachorro inverno', 'suéter tricô cachorro',
            'colete acolchoado pet', 'roupinha filhote cachorro', 'camiseta cachorro verão', 'chapéu boné pet',
            'óculos sol cachorro', 'gargantilha colar pet', 'kit laços pet atacado', 'adesivo pet', 'bico pato pet',
            'presilha pelo pet', 'roupa cachorro grande', 'roupa cachorro porte médio', 'roupa shih tzu',
            'roupa yorkshire', 'roupa pinscher', 'roupa bulldog francês', 'roupa sphynx gato', 'capa de chuva gato',
            'bota chuva cachorro', 'enfeite pet natal', 'roupa junina pet', 'roupa calor cachorro', 'vestido pet renda',
            'camisa social pet', 'colete jeans cachorro', 'poncho pet', 'cachecol cachorro', 'gorro pet',
            'laço veludo pet', 'gravata pet atacado', 'babador pet', 'saia tutu cachorro', 'macacão pet',
        ],
        'transporte-e-viagem-pet' => [
            'caixa de transporte cachorro', 'caixa de transporte gato', 'mochila transporte gato', 'mochila panorâmica pet',
            'bolsa transporte cachorro', 'bolsa transporte gato', 'assento carro pet', 'capa banco carro pet',
            'cinto segurança pet carro', 'carrinho passeio pet', 'cercado dobrável pet', 'cercado grade cachorro',
            'grade portão pet', 'portão segurança cachorro', 'mala viagem pet', 'bolsa passeio pet ombro',
            'canguru transporte pet', 'caixa transporte aérea pet', 'caixa transporte n1', 'caixa transporte n2',
            'caixa transporte n3', 'caixa transporte n4', 'bolsa transporte avião pet', 'protetor porta carro pet',
            'rede divisória carro pet', 'kit viagem pet comedouro', 'mochila cápsula gato', 'barreira segurança pet',
            'cercado plástico cachorro', 'tenda portátil pet', 'piscina dobrável cachorro', 'mochila canguru cachorro',
            'bolsa transporte roedor', 'bebedouro viagem cachorro', 'capa porta malas pet', 'rampa carro cachorro',
            'escada pet carro', 'trava cinto pet', 'peitoral carro cachorro', 'bolsa pet impermeável',
            'cercado aramado modulado', 'portão sanfonado cachorro', 'tela proteção sacada pet',
        ],
        'tecnologia-pet' => [
            'comedouro automático pet', 'alimentador automático cachorro', 'alimentador automático gato',
            'bebedouro automático pet', 'fonte água gato', 'fonte de água gato inox', 'fonte bebedouro gato',
            'bebedouro fonte gato 2l', 'filtro fonte água gato', 'câmera pet wifi', 'câmera monitorar cachorro',
            'rastreador gps cachorro', 'rastreador pet bluetooth', 'tag gps pet', 'caixa areia autolimpante',
            'caixa areia automática gato', 'brinquedo eletrônico gato', 'bola robô gato', 'secador automático pet',
            'cortador unha elétrico pet', 'dispensador petiscos câmera', 'bebedouro inteligente wifi pet',
            'coleira gps cachorro', 'fonte cerâmica gato', 'bomba reposição fonte gato', 'comedouro automático câmera',
            'laser automático gato', 'coleira anti latido', 'apito ultrassônico adestramento', 'campainha treinamento pet',
            'fonte água pet silenciosa', 'fonte bebedouro usb pet', 'tapete aquecido elétrico pet',
            'esterilizador uv bebedouro pet', 'bebedouro automático cachorro', 'alimentador temporizador pet',
            'fonte bebedouro flor gato', 'fonte 3l gato', 'refil carvão fonte pet', 'coleira recarregável led',
            'lanterna coleira pet', 'lixa elétrica unha cachorro', 'escova elétrica pelos pet',
        ],
        'banho-e-tosa-profissional' => [
            'máquina tosa pet', 'máquina tosa kemei', 'máquina tosa andis', 'máquina tosa wahl',
            'lâmina máquina tosa', 'soprador secador pet', 'soprador kyklon', 'secador pet pedestal',
            'tesoura tosa reta', 'tesoura tosa curva', 'tesoura desbaste pet', 'rasqueadeira profissional pet',
            'pente aço inox pet', 'desembolador pelos pet', 'kit banho e tosa', 'shampoo pet 5 litros',
            'condicionador pet 5 litros', 'shampoo neutralizador odor 5l', 'shampoo branqueador pet 5l',
            'shampoo filhote 5l', 'mesa tosa pet', 'guia contenção banho tosa', 'laço banho tosa',
            'avental banho tosa', 'biqueira soprador pet', 'adaptador lâmina tosa', 'óleo lubrificante máquina tosa',
            'lixa unha pet profissional', 'alicate unha cachorro profissional', 'carda pet', 'escova pinos pet',
            'pente antipulgas aço', 'pente desembaraçador pet', 'borrifador banho pet', 'banheira pet dobrável',
            'lâmina cerâmica tosa', 'máquina acabamento pata pet', 'shampoo profissional petsociety',
            'máscara hidratação pet', 'perfume profissional pet 500ml', 'secador silencioso pet', 'suporte secador tosa',
            'rasqueadeira pinos finos', 'trimmer pet', 'pente metálico 19cm pet', 'tesoura tubarão pet',
        ],
        'aves-e-passaros' => [
            'gaiola calopsita', 'viveiro pássaros', 'brinquedo calopsita', 'poleiro calopsita',
            'ração calopsita', 'extrusada calopsita', 'ninho calopsita', 'comedouro pássaros',
            'bebedouro pássaros', 'banheira pássaros', 'gaiola periquito', 'gaiola canário',
            'gaiola coleiro', 'gaiola papagaio', 'gaiola trinca ferro', 'gaiola agapornis',
            'ração nutrópica calopsita', 'ração megazoo', 'mistura sementes calopsita', 'farinhada aves',
            'playground calopsita', 'escada brinquedo pássaros', 'balanço calopsita', 'osso de siba aves',
            'suplemento aves', 'vitamina pássaros', 'ninho periquito', 'bebedouro automático pássaros',
            'capa gaiola pássaros', 'suporte pedestal gaiola', 'maleta transporte aves', 'poleiro natural madeira',
            'anel identificação aves', 'grit mineral pássaros', 'ração beija flor', 'ração canário',
            'ração periquito', 'ração agapornis', 'ração papagaio', 'ração trinca ferro',
            'bebedouro beija flor', 'comedouro porcelana aves', 'porta frutas aves', 'argola brinquedo calopsita',
            'espelho passarinho', 'corda algodão poleiro', 'gaiola criadeira', 'papa filhote aves',
        ],
        'aquarismo-e-peixes' => [
            'filtro aquário', 'filtro hang on aquário', 'filtro canister aquário', 'bomba submersa aquário',
            'aquário betta', 'aquário completo', 'luminária led aquário', 'termostato aquário',
            'aquecedor aquário', 'ração peixe betta', 'ração peixe kinguio', 'ração peixe tropical',
            'ração alcon', 'ração sera', 'ração poytara', 'decoração aquário', 'planta artificial aquário',
            'cascalho substrato aquário', 'tronco resina aquário', 'mídia biológica aquário',
            'cerâmica filtro aquário', 'perlon aquário', 'carvão ativado aquário', 'sifão limpeza aquário',
            'condicionador água aquário', 'anticloro aquário', 'teste ph aquário', 'teste amônia aquário',
            'alimentador automático peixes', 'compressor ar oxigenador aquário', 'pedra porosa aquário',
            'mangueira silicone aquário', 'rede pega peixe', 'termômetro adesivo aquário',
            'limpador magnético vidro aquário', 'acelerador biológico aquário', 'skimmer aquário',
            'filtro interno aquário', 'filtro esponja aquário', 'substrato fértil aquário', 'co2 aquário',
            'maternidade peixe', 'estufa betta', 'caverna resina aquário', 'castelo aquário',
            'ração disco peixe', 'ração ciclideos', 'ração carpa lago', 'bomba lago ornamental',
            'filtro uv aquário', 'refil filtro hang on',
        ],
        'roedores-e-pequenos-animais' => [
            'gaiola hamster', 'roda exercício hamster', 'cercado coelho', 'feno coelho', 'feno tifton',
            'ração hamster', 'ração coelho', 'ração porquinho da índia', 'serragem hamster',
            'maravalha prensada roedores', 'granulado madeira roedores', 'bebedouro hamster', 'bebedouro coelho',
            'comedouro roedores', 'toca coelho', 'casa hamster', 'túnel hamster', 'tubo gaiola hamster',
            'globo exercício hamster', 'pó banho chinchila', 'brinquedo madeira roedores', 'pedra mineral coelho',
            'alfafa coelho', 'banheiro coelho', 'soft cama hamster', 'peitoral guia coelho', 'escova coelho',
            'gaiola porquinho da índia', 'gaiola chinchila', 'gaiola ratinho twister', 'ração furão',
            'ração tartaruga aquática', 'aquaterrário tartaruga', 'ração jabuti', 'lâmpada uvb répteis',
            'substrato répteis', 'comedouro répteis', 'bebedouro tartaruga', 'terrário vidro',
            'toca hamster madeira', 'roda silenciosa hamster', 'caixa transporte hamster',
            'areia banho hamster', 'petisco coelho', 'snack hamster', 'ração gerbil', 'feno capim coelho',
            'bebedouro vidro roedores', 'cama rede rato twister', 'toca porquinho da índia',
            'kit gaiola hamster', 'alicate unha coelho', 'feno prensado coelho',
        ],
        'camas-e-passeio' => [
            'cama nuvem pet', 'cama donut gato', 'cama sofa cachorro', 'edredom manta pet', 'cobertor pet',
            'casinha madeira cachorro', 'casinha gato mdf', 'arranhador parede gato', 'arranhador poste sisal',
            'arranhador cama gato', 'nicho gato parede', 'guia unificada cachorro', 'guia corda cachorro',
            'peitoral antipuxão cachorro', 'peitoral gato guia', 'coleira peitoral filhote', 'coleira couro cachorro',
            'coleira led cachorro', 'medalha identificação pet', 'focinheira cachorro', 'tapete gelado cachorro',
            'escada rampa sofá cachorro', 'cabana toca cachorro', 'cama ortopédica cachorro', 'cama impermeável cachorro',
            'colchonete cachorro grande', 'casinha cachorro plástico', 'peitoral h cachorro', 'bebedouro portátil passeio',
            'caminha cachorro grande', 'caminha gato', 'toca iglu gato', 'arranhador torre gato',
            'rede gato janela', 'prateleira gato', 'cama cachorro lavável', 'guia retrátil 5m', 'coleira nylon cachorro',
            'tenda cabana pet', 'almofada cachorro grande', 'sofá caminha pet', 'tapete cama pet',
        ],
        'brinquedos-pet' => [
            'túnel gato', 'varinha gato pena', 'mordedor osso borracha', 'brinquedo recheável cachorro',
            'brinquedo apito cachorro', 'tapete farejador pet', 'macaco pelúcia cachorro', 'pato pelúcia cachorro',
            'torre bolinhas gato', 'bolinha catnip', 'brinquedo piscina cachorro', 'lançador bolinha cachorro',
            'corda nó cachorro', 'osso nylon forte', 'mordedor escova dentes', 'bola interativa led pet',
            'pelúcia com catnip', 'circuito trilha gato', 'brinquedo ventosa gato', 'pista interativa gato',
            'arranhador sofá gato', 'graminha gato', 'frisbee cachorro', 'mordedor nylon cachorro',
            'bolinha cravo cachorro', 'catnip spray', 'brinquedo pena gato', 'kit brinquedos gato',
            'kit brinquedos cachorro', 'tapete lambedor pet', 'comedouro interativo pet', 'kong cachorro',
            'brinquedo mordedor corda', 'bola pula pula cachorro', 'brinquedo som cachorro', 'pelúcia sem enchimento pet',
            'rato corda gato', 'bolinha guizo gato', 'brinquedo inteligente cachorro', 'mordedor filhote dentição',
        ],
        'alimentacao-e-petiscos' => [
            'ração magnus', 'ração farmina', 'ração special cat', 'ração friskies', 'sachê whiskas',
            'sachê pedigree', 'sachê golden gato', 'sachê premier', 'dreamies gato', 'petisco dental cachorro',
            'bifinho cachorro', 'biscoito kelco', 'palito cachorro', 'orelha bovina cachorro',
            'traqueia bovina cachorro', 'comedouro lento cachorro', 'comedouro elevado cachorro',
            'comedouro porcelana gato', 'tigela inox cachorro', 'porta ração hermético', 'ração hipoalergênica',
            'ração renal gato', 'ração obesidade cachorro', 'ração sênior cachorro', 'ração biofresh',
            'ração guabi natural', 'ração dog chow', 'ração cat chow', 'ração pro plan', 'ração quatree',
            'ração origens', 'pasta malte gato', 'leite pet filhote', 'comedouro duplo inox',
            'osso defumado cachorro', 'casco bovino cachorro', 'biscoito funcional pet', 'petisco natural gato',
            'ração royal canin gato', 'ração royal canin cachorro', 'ração golden especial', 'ração premier seleção',
        ],
        'higiene-e-cuidados' => [
            'tapete higiênico lavável', 'areia biodegradável mandioca', 'areia sílica gato', 'areia bentonita gato',
            'granulado madeira gato', 'banheiro inteligente cachorro', 'grama sintética pet', 'eliminador odor urina pet',
            'educador sanitário pet', 'xixi pode', 'xixi não pode', 'limpa lágrima pet', 'escova dentes pet',
            'creme dental cachorro', 'shampoo neutro pet', 'banho a seco pet', 'colônia pet', 'toalha mágica pet',
            'saquinho cata caca refil', 'porta saquinho pet', 'removedor pelos roupa pet', 'rolo adesivo tira pelos',
            'escova vapor pet', 'cortador unha pet', 'lixa unha elétrica pet', 'pinça carrapato',
            'tapete coletor areia gato', 'caixa areia grande gato', 'caixa areia aberta gato', 'areia katbom',
            'areia meau', 'tapete higiênico 50 unidades', 'tapete higiênico 100 unidades', 'fralda descartável cachorro',
            'fralda macho cachorro', 'lenço umedecido olhos pet', 'neutralizador odor areia gato', 'desinfetante canil',
        ],
        'saude-e-bem-estar' => [
            'colar elizabetano cachorro', 'floral pet ansiedade', 'calmante natural pet', 'vitamina cachorro',
            'vitamina gato', 'suplemento pelo pet', 'glicopan pet', 'organnact', 'vetnil', 'bactrovet',
            'ungueto pet', 'spray antipulgas ambiente', 'talco antipulgas', 'shampoo cetoconazol pet',
            'cicatrizante pet', 'seringa dosadora pet', 'termômetro pet', 'bota protetora pata',
            'tala ortopédica cachorro', 'tapete térmico pet', 'gel dental pet', 'limpa tártaro cachorro',
            'soro fisiológico pet', 'antipulgas credeli', 'vermífugo milbemax', 'vermífugo endogard',
            'vermífugo canex', 'roupa cirúrgica cachorro', 'roupa cirúrgica gato', 'colar elizabetano gato',
            'antipulgas revolution', 'advocate gato', 'frontline', 'condroitina pet', 'shampoo clorexidina pet',
            'otológico pet', 'probiótico cachorro', 'probiótico gato', 'antisséptico pet', 'spray cicatrizante pet',
        ],
    ];

    // Ordem: novas categorias primeiro para altíssima taxa de itens inéditos!
    $orderSlugs = [
        'roupas-e-acessorios-pet',
        'transporte-e-viagem-pet',
        'tecnologia-pet',
        'banho-e-tosa-profissional',
        'aves-e-passaros',
        'aquarismo-e-peixes',
        'roedores-e-pequenos-animais',
        'brinquedos-pet',
        'camas-e-passeio',
        'saude-e-bem-estar',
        'higiene-e-cuidados',
        'alimentacao-e-petiscos',
    ];

    $queues = [];
    foreach ($orderSlugs as $slug) {
        if (!isset($catMap[$slug])) continue;
        $kws = array_values(array_unique(array_merge($extra[$slug] ?? [], $catMap[$slug]['base'])));
        $queues[] = [
            'cat_id' => $catMap[$slug]['id'],
            'cat_slug' => $slug,
            'kws' => $kws,
        ];
    }
    return $queues;
}

$pdo = getPDO();
$pesos = carregarPesosComerciais($pdo);
$clusterCache = [];
foreach ($pdo->query("SELECT id, slug FROM seo_clusters") as $r) {
    $clusterCache[$r['slug']] = (int) $r['id'];
}

$vistoAgora = [];
foreach ($pdo->query("SELECT item_id_shopee FROM produtos") as $r) {
    $vistoAgora[(int) $r['item_id_shopee']] = true;
}
$baseCount = count($vistoAgora);
$targetTotal = $targetOpt > 0 ? $targetOpt : ($baseCount + $addCount);
bLog("Inicio bulk_load_20k: base={$baseCount} meta={$targetTotal} (+". max(0, $targetTotal - $baseCount) ." novos) concurrency={$concurrency} max_pages={$maxPages} min_sales={$minSales}");

$lojaCache = [];
foreach ($pdo->query("SELECT id, shop_id_shopee FROM lojas WHERE shop_id_shopee IS NOT NULL") as $r) {
    $lojaCache[(int) $r['shop_id_shopee']] = (int) $r['id'];
}

$slugSet = [];
foreach ($pdo->query("SELECT slug FROM produtos") as $r) {
    $slugSet[(string) $r['slug']] = true;
}

$stLojaIns = $pdo->prepare("INSERT IGNORE INTO lojas (shop_id_shopee, nome, slug, avaliacao) VALUES (?,?,?,?)");
$stLojaSel = $pdo->prepare("SELECT id FROM lojas WHERE shop_id_shopee = ? LIMIT 1");
$stProdIns = $pdo->prepare("
    INSERT IGNORE INTO produtos
    (item_id_shopee, categoria_id, subcategoria_slug, cluster_id, loja_id, titulo, marca, keyword_principal, slug,
     preco_atual, preco_original, desconto_percentual, avaliacao, vendas, comissao_extra, comissao_rate, comissao_extra_rate, score_comercial,
     imagem_url, link_afiliado, especificacoes_json, atributos_json, resumo_geo, tipo_pet, ativo, ultima_verificacao)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,NOW())
");
$stHistIns = $pdo->prepare("INSERT INTO historico_precos (produto_id, preco) VALUES (?,?)");

$queues = getAllKeywordsOrdered($pdo);

// Fases ordenadas para máxima descoberta inédita (prioriza comissão extra dentro de cada lote)
$fases = [
    ['label' => 'Geral relevância',     'ams' => null, 'sort' => 1, 'pages' => min($maxPages, 10)],
    ['label' => 'Geral maior comissão', 'ams' => null, 'sort' => 5, 'pages' => min($maxPages, 8)],
    ['label' => 'Geral menor preço',    'ams' => null, 'sort' => 4, 'pages' => min($maxPages, 8)],
    ['label' => 'Geral maior preço',    'ams' => null, 'sort' => 3, 'pages' => min($maxPages, 8)],
    ['label' => 'AMS relevância',       'ams' => true, 'sort' => 1, 'pages' => min($maxPages, 8)],
    ['label' => 'AMS maior comissão',   'ams' => true, 'sort' => 5, 'pages' => min($maxPages, 6)],
    ['label' => 'Geral mais vendidos',  'ams' => null, 'sort' => 2, 'pages' => $maxPages],
    ['label' => 'AMS mais vendidos',    'ams' => true, 'sort' => 2, 'pages' => min($maxPages, 8)],
];

$t0 = microtime(true);
$novos = 0;
$extrasNovos = 0;
$apiCalls = 0;
$apiErrors = 0;
$lastLog = time();

function inserirNodesBatch(
    PDO $pdo,
    array $nodes,
    int $catId,
    string $catSlug,
    array &$vistoAgora,
    array &$lojaCache,
    array &$slugSet,
    array $clusterCache,
    array $pesos,
    int $minSales,
    PDOStatement $stLojaIns,
    PDOStatement $stLojaSel,
    PDOStatement $stProdIns,
    PDOStatement $stHistIns,
    int &$novos,
    int &$extrasNovos,
    int $targetRemaining
): int {
    if ($targetRemaining <= 0 || empty($nodes)) return 0;

    $toInsert = [];
    foreach ($nodes as $n) {
        if (count($toInsert) >= $targetRemaining) break;
        $itemId = (int) ($n['itemId'] ?? 0);
        if ($itemId <= 0 || isset($vistoAgora[$itemId])) continue;

        $titulo = trim((string) ($n['productName'] ?? ''));
        $link = (string) ($n['offerLink'] ?? $n['productLink'] ?? '');
        $preco = (float) ($n['priceMin'] ?? 0);
        $aval = (float) ($n['ratingStar'] ?? 0);
        $vendas = (int) ($n['sales'] ?? 0);
        if ($titulo === '' || $link === '' || $preco <= 0) continue;
        if ($aval < MIN_AVALIACAO || $vendas <= $minSales) continue;
        if (isBlacklisted($titulo)) continue;

        $priceMax = (float) ($n['priceMax'] ?? $preco);
        $discountRate = (int) ($n['priceDiscountRate'] ?? 0);
        if ($discountRate > 0 && $discountRate < 99) {
            $original = round($preco / (1 - $discountRate / 100), 2);
        } elseif ($priceMax > $preco) {
            $original = $priceMax;
        } else {
            $original = $preco;
        }
        $commRate = (float) ($n['commissionRate'] ?? 0);
        $commVal = (float) ($n['commission'] ?? 0);
        if ($original <= $preco && $commRate <= 0 && $commVal <= 0) continue;

        $vistoAgora[$itemId] = true;
        $sellerRate = (float) ($n['sellerCommissionRate'] ?? 0);
        $shopeeRate = (float) ($n['shopeeCommissionRate'] ?? 0);
        $toInsert[] = [
            'item_id' => $itemId,
            'titulo' => $titulo,
            'preco' => $preco,
            'preco_original' => $original > $preco ? $original : $preco,
            'comm_rate' => $commRate,
            'seller_rate' => $sellerRate,
            'shopee_rate' => $shopeeRate,
            'extra' => $sellerRate > 0 ? 1 : 0,
            'aval' => $aval,
            'vendas' => $vendas,
            'loja_id' => (int) ($n['shopId'] ?? 0),
            'loja_nome' => (string) ($n['shopName'] ?? ''),
            'link' => $link,
            'imagem' => (string) ($n['imageUrl'] ?? ''),
        ];
    }

    if (empty($toInsert)) return 0;

    // Prioriza comissão extra dentro do lote
    usort($toInsert, static fn($a, $b) => ($b['extra'] <=> $a['extra']) ?: ($b['seller_rate'] <=> $a['seller_rate']));

    $inserted = 0;
    $pdo->beginTransaction();
    try {
        foreach ($toInsert as $o) {
            $lojaId = null;
            if ($o['loja_id'] > 0) {
                $sid = $o['loja_id'];
                if (isset($lojaCache[$sid])) {
                    $lojaId = $lojaCache[$sid];
                } else {
                    $sSlug = slugify($o['loja_nome'] ?: 'loja-' . $sid) . '-' . substr((string) $sid, -4);
                    $stLojaIns->execute([$sid, $o['loja_nome'] ?: 'Loja Shopee', $sSlug, $o['aval'] ?: null]);
                    $newLid = (int) $pdo->lastInsertId();
                    if ($newLid <= 0) {
                        $stLojaSel->execute([$sid]);
                        $newLid = (int) ($stLojaSel->fetchColumn() ?: 0);
                    }
                    if ($newLid > 0) {
                        $lojaCache[$sid] = $newLid;
                        $lojaId = $newLid;
                    }
                }
            }

            $desconto = calcularDesconto($o['preco'], $o['preco_original']);
            $specsJson = json_encode([
                'comissao_rate' => $o['comm_rate'],
                'comissao_extra_rate' => $o['seller_rate'],
                'comissao_shopee_rate' => $o['shopee_rate'],
                'comissao_extra' => (bool) $o['extra'],
            ], JSON_UNESCAPED_UNICODE);

            $cls = classificarProduto([
                'categoria_id' => $catId,
                'categoria_slug' => $catSlug,
                'titulo' => $o['titulo'],
                'avaliacao' => $o['aval'],
                'vendas' => $o['vendas'],
                'desconto_percentual' => $desconto,
                'imagem_url' => $o['imagem'],
                'especificacoes_json' => $specsJson,
                'comissao_extra' => $o['extra'],
                'comissao_rate' => $o['comm_rate'],
                'comissao_extra_rate' => $o['seller_rate'],
                'ativo' => 1,
                'ultima_verificacao' => date('Y-m-d H:i:s'),
            ], $pesos);

            $baseSlug = slugify($o['titulo']);
            if ($baseSlug === '') $baseSlug = 'produto-' . $o['item_id'];
            $slug = $baseSlug;
            if (isset($slugSet[$slug])) {
                $slug = mb_substr($baseSlug, 0, max(10, MAX_SLUG_LENGTH - 7)) . '-' . substr((string) $o['item_id'], -6);
            }
            $nTry = 2;
            while (isset($slugSet[$slug])) {
                $slug = mb_substr($baseSlug, 0, max(10, MAX_SLUG_LENGTH - 9)) . '-' . substr((string) $o['item_id'], -4) . $nTry;
                $nTry++;
            }
            $slugSet[$slug] = true;

            $resumo = "Indicação: {$o['titulo']}\n"
                . 'Preço monitorado: ' . formatarPreco($o['preco']) . ($desconto ? " ({$desconto}% off no preço original)" : '') . "\n"
                . 'Avaliação: ' . number_format($o['aval'], 1, ',', '.') . ' de 5, com ' . number_format($o['vendas'], 0, ',', '.') . " vendas.\n"
                . 'Loja: ' . ($o['loja_nome'] ?: 'Shopee') . ".\n"
                . 'Aviso: link de afiliado Shopee. O MaxPet pode receber comissão sem custo extra. Confirme o preço final na Shopee.';

            $clusterId = $clusterCache[$cls['cluster_slug']] ?? null;
            $stProdIns->execute([
                $o['item_id'], $catId, $cls['subcategoria_slug'], $clusterId, $lojaId,
                mb_substr($o['titulo'], 0, 255), $cls['marca'], $cls['keyword_principal'], $slug,
                $o['preco'], $o['preco_original'], $desconto, $o['aval'], $o['vendas'],
                $cls['comissao_extra'], $cls['comissao_rate'], $cls['comissao_extra_rate'], $cls['score_comercial'],
                mb_substr($o['imagem'], 0, 500), $o['link'],
                $specsJson, json_encode($cls['atributos'], JSON_UNESCAPED_UNICODE), $resumo, $cls['tipo_pet'],
            ]);
            if ($stProdIns->rowCount() > 0) {
                $pid = (int) $pdo->lastInsertId();
                if ($pid > 0) {
                    $stHistIns->execute([$pid, $o['preco']]);
                }
                $novos++;
                $inserted++;
                if ($o['extra']) $extrasNovos++;
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        bLog('DB err batch: ' . $e->getMessage());
    }
    return $inserted;
}

foreach ($fases as $fIdx => $fase) {
    if (($baseCount + $novos) >= $targetTotal) break;
    bLog("=== Fase {$fIdx}: {$fase['label']} | total=" . ($baseCount + $novos) . "/{$targetTotal} ===");

    // Constrói fila de tarefas da fase alternando categorias e páginas (pág 1..N)
    $tasksQueue = [];
    $maxKws = max(array_map(fn($q) => count($q['kws']), $queues));
    for ($kwIdx = 0; $kwIdx < $maxKws; $kwIdx++) {
        foreach ($queues as $q) {
            if (!isset($q['kws'][$kwIdx])) continue;
            $tasksQueue[] = [
                'kw' => $q['kws'][$kwIdx],
                'page' => 1,
                'max_p' => $fase['pages'],
                'sort' => $fase['sort'],
                'ams' => $fase['ams'],
                'cat_id' => $q['cat_id'],
                'cat_slug' => $q['cat_slug'],
            ];
        }
    }

    while (!empty($tasksQueue) && ($baseCount + $novos) < $targetTotal) {
        $batch = array_splice($tasksQueue, 0, $concurrency);
        $apiCalls += count($batch);
        $resList = fetchBatchMulti($batch);

        foreach ($resList as $res) {
            $t = $res['task'];
            if (!$res['ok']) {
                $apiErrors++;
                $tries = (int) ($t['retries'] ?? 0);
                if ($tries < 3) {
                    $tRetry = $t;
                    $tRetry['retries'] = $tries + 1;
                    $tasksQueue[] = $tRetry;
                }
                continue;
            }
            $rem = $targetTotal - ($baseCount + $novos);
            if ($rem <= 0) break;
            if (!empty($res['nodes'])) {
                inserirNodesBatch(
                    $pdo, $res['nodes'], $t['cat_id'], $t['cat_slug'],
                    $vistoAgora, $lojaCache, $slugSet, $clusterCache, $pesos, $minSales,
                    $stLojaIns, $stLojaSel, $stProdIns, $stHistIns,
                    $novos, $extrasNovos, $rem
                );
            }
            if ($res['hasNext'] && $t['page'] < $t['max_p']) {
                $tNext = $t;
                $tNext['page'] = $t['page'] + 1;
                $tasksQueue[] = $tNext;
            }
        }

        if (!empty($tasksQueue)) usleep(80000);
        if ((time() - $lastLog) >= 15 || ($baseCount + $novos) >= $targetTotal) {
            $elapsed = max(1, microtime(true) - $t0);
            $rate = round($novos / $elapsed, 1);
            bLog("f{$fIdx} novos={$novos} (extra={$extrasNovos}) total=" . ($baseCount + $novos) . "/{$targetTotal} api={$apiCalls} err={$apiErrors} fila=" . count($tasksQueue) . " rate={$rate}/s");
            $lastLog = time();
        }
    }
}

$pdo->exec("
    UPDATE lojas l
    LEFT JOIN (SELECT loja_id, COUNT(*) AS cnt FROM produtos WHERE ativo=1 AND loja_id IS NOT NULL GROUP BY loja_id) p ON p.loja_id=l.id
    SET l.total_ofertas = COALESCE(p.cnt, 0)
");

$elapsed = round(microtime(true) - $t0, 1);
bLog("FIM bulk_load_20k: novos={$novos} (extra={$extrasNovos}) total=" . ($baseCount + $novos) . "/{$targetTotal} api={$apiCalls} err={$apiErrors} tempo={$elapsed}s");
