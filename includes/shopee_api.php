<?php
/**
 * MaxPet — includes/shopee_api.php
 * Cliente Shopee Affiliate Open API Brasil — GraphQL productOfferV2
 * Auth: Authorization: SHA256 Credential=..., Timestamp=..., Signature=...
 *
 * Assinatura (conforme doc oficial Shopee Affiliate):
 *   signature = SHA256(appId + timestamp + payload + appSecret)
 * Se a Shopee retornar erro de assinatura, confira no painel
 * Affiliate se o AppID/Secret estão ativos e o timestamp em segundos.
 */
declare(strict_types=1);

function shopeeGraphQL(string $query, array $variables = [], int $maxRetries = 4): array
{
    $payload = json_encode(['query' => $query, 'variables' => $variables], JSON_UNESCAPED_SLASHES);
    if ($payload === false) {
        throw new RuntimeException('Falha ao codificar payload GraphQL');
    }

    $attempt = 0;
    while (true) {
        $timestamp = (string) time();
        $signature = hash('sha256', SHOPEE_APP_ID . $timestamp . $payload . SHOPEE_APP_SECRET);

        $ch = curl_init(SHOPEE_GRAPHQL_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => CURL_TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => CURL_CONNECT_TIMEOUT,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: SHA256 Credential=' . SHOPEE_APP_ID . ', Timestamp=' . $timestamp . ', Signature=' . $signature,
            ],
        ]);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $transientErr = null;
        if ($errno !== 0) {
            $transientErr = "cURL Shopee erro {$errno}: {$err}";
        } elseif ($http === 429 || $http >= 500) {
            $transientErr = "Shopee HTTP {$http}: " . mb_substr((string) $raw, 0, 500);
        } elseif ($http < 200 || $http >= 300) {
            throw new RuntimeException("Shopee HTTP {$http}: " . mb_substr((string) $raw, 0, 500));
        } else {
            $data = json_decode((string) $raw, true);
            if (!is_array($data)) {
                throw new RuntimeException('Resposta Shopee inválida (não-JSON)');
            }
            if (!empty($data['errors'])) {
                $errJson = json_encode($data['errors'], JSON_UNESCAPED_UNICODE);
                $code = $data['errors'][0]['extensions']['code'] ?? null;
                if ($code === 10000) {
                    $transientErr = 'Shopee GraphQL: ' . $errJson;
                } else {
                    throw new RuntimeException('Shopee GraphQL: ' . $errJson);
                }
            } else {
                return $data['data'] ?? [];
            }
        }

        if ($attempt >= $maxRetries) {
            throw new RuntimeException($transientErr ?? 'Erro desconhecido Shopee');
        }
        $attempt++;
        usleep(500000 * $attempt + random_int(50000, 250000));
    }
}

const PRODUCT_OFFER_QUERY = <<<'GQL'
query ProductOffer($keyword: String, $page: Int, $limit: Int, $sortType: Int) {
  productOfferV2(keyword: $keyword, page: $page, limit: $limit, sortType: $sortType) {
    nodes {
      itemId
      productName
      priceMin
      priceMax
      priceDiscountRate
      commissionRate
      sellerCommissionRate
      shopeeCommissionRate
      commission
      ratingStar
      sales
      shopName
      shopId
      productLink
      offerLink
      imageUrl
    }
    pageInfo {
      page
      limit
      hasNextPage
    }
  }
}
GQL;

const PRODUCT_OFFER_AMS_QUERY = <<<'GQL'
query ProductOfferAMS($keyword: String, $page: Int, $limit: Int, $sortType: Int, $isAMSOffer: Boolean) {
  productOfferV2(keyword: $keyword, page: $page, limit: $limit, sortType: $sortType, isAMSOffer: $isAMSOffer) {
    nodes {
      itemId
      productName
      priceMin
      priceMax
      priceDiscountRate
      commissionRate
      sellerCommissionRate
      shopeeCommissionRate
      commission
      ratingStar
      sales
      shopName
      shopId
      productLink
      offerLink
      imageUrl
    }
    pageInfo {
      page
      limit
      hasNextPage
    }
  }
}
GQL;

/**
 * Busca ofertas por palavra-chave. Retorna lista normalizada,
 * priorizando ofertas com comissão extra (AMS / sellerCommissionRate).
 */
function shopeeBuscarOfertas(
    string $keyword,
    int $page = 1,
    int $limit = 50,
    int $sortType = 2,
    ?bool $isAMSOffer = null,
    ?array &$pageInfo = null
): array {
    $vars = [
        'keyword' => $keyword,
        'page' => $page,
        'limit' => $limit,
        'sortType' => $sortType, // 2 = mais vendidos, 5 = maior comissão
    ];
    if ($isAMSOffer !== null) {
        $vars['isAMSOffer'] = $isAMSOffer;
        $query = PRODUCT_OFFER_AMS_QUERY;
    } else {
        $query = PRODUCT_OFFER_QUERY;
    }

    $data = shopeeGraphQL($query, $vars);
    $conn = $data['productOfferV2'] ?? [];
    $pageInfo = $conn['pageInfo'] ?? ['page' => $page, 'limit' => $limit, 'hasNextPage' => false];
    $nodes = $conn['nodes'] ?? $data['nodes'] ?? [];
    $out = [];
    foreach ($nodes as $n) {
        $preco = (float) ($n['priceMin'] ?? $n['price'] ?? 0);
        $priceMax = (float) ($n['priceMax'] ?? $preco);
        $discountRate = (int) ($n['priceDiscountRate'] ?? 0);
        if ($discountRate > 0 && $discountRate < 99 && $preco > 0) {
            $original = round($preco / (1 - $discountRate / 100), 2);
        } elseif ($priceMax > $preco) {
            $original = $priceMax;
        } else {
            $original = $preco;
        }

        $sellerRate = (float) ($n['sellerCommissionRate'] ?? 0);
        $shopeeRate = (float) ($n['shopeeCommissionRate'] ?? 0);
        $out[] = [
            'item_id' => (int) ($n['itemId'] ?? $n['item_id'] ?? 0),
            'titulo' => (string) ($n['productName'] ?? $n['title'] ?? ''),
            'preco' => $preco,
            'preco_original' => $original > $preco ? $original : $preco,
            'desconto_taxa' => $discountRate,
            'comissao_rate' => (float) ($n['commissionRate'] ?? 0),
            'comissao_extra_rate' => $sellerRate,
            'comissao_shopee_rate' => $shopeeRate,
            'comissao_extra' => $sellerRate > 0,
            'comissao' => (float) ($n['commission'] ?? 0),
            'avaliacao' => (float) ($n['ratingStar'] ?? $n['rating'] ?? 0),
            'vendas' => (int) ($n['sales'] ?? 0),
            'loja_nome' => (string) ($n['shopName'] ?? ''),
            'loja_id' => (int) ($n['shopId'] ?? $n['shop_id'] ?? 0),
            'link' => (string) ($n['offerLink'] ?? $n['productLink'] ?? ''),
            'imagem' => (string) ($n['imageUrl'] ?? $n['image'] ?? ''),
        ];
    }
    return $out;
}
