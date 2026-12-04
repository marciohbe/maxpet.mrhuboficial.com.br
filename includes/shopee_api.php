<?php
/**
 * MaxPet — includes/shopee_api.php
 * Cliente Shopee Affiliate Open API Brasil — GraphQL productOfferV2
 * Auth: Authorization: SHA256 Credential=..., Timestamp=..., Signature=...
 *
 * Assinatura (conforme doc oficial Shopee Affiliate):
 *   signature = HMAC-SHA256(appId + timestamp + payload, appSecret)
 * Se a Shopee retornar erro de assinatura, confira no painel
 * Affiliate se o AppID/Secret estão ativos e o timestamp em segundos.
 */
declare(strict_types=1);

function shopeeGraphQL(string $query, array $variables = []): array
{
    $payload = json_encode(['query' => $query, 'variables' => $variables], JSON_UNESCAPED_SLASHES);
    if ($payload === false) {
        throw new RuntimeException('Falha ao codificar payload GraphQL');
    }

    $timestamp = (string) time();
    $signature = hash_hmac('sha256', SHOPEE_APP_ID . $timestamp . $payload, SHOPEE_APP_SECRET);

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

    if ($errno !== 0) {
        throw new RuntimeException("cURL Shopee erro {$errno}: {$err}");
    }
    if ($http < 200 || $http >= 300) {
        throw new RuntimeException("Shopee HTTP {$http}: " . mb_substr((string) $raw, 0, 500));
    }
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        throw new RuntimeException('Resposta Shopee inválida (não-JSON)');
    }
    if (!empty($data['errors'])) {
        throw new RuntimeException('Shopee GraphQL: ' . json_encode($data['errors'], JSON_UNESCAPED_UNICODE));
    }
    return $data['data'] ?? [];
}

const PRODUCT_OFFER_QUERY = <<<'GQL'
query ProductOffer($keyword: String, $page: Int, $limit: Int, $sortType: Int) {
  productOfferV2(keyword: $keyword, page: $page, limit: $limit, sortType: $sortType) {
    nodes {
      itemId
      productName
      priceMin
      priceMax
      originalPrice
      commissionRate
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
      total
    }
  }
}
GQL;

/**
 * Busca ofertas por palavra-chave. Retorna lista normalizada.
 * Tolerante a variações de nome de campo da API.
 */
function shopeeBuscarOfertas(string $keyword, int $page = 1, int $limit = 20): array
{
    $data = shopeeGraphQL(PRODUCT_OFFER_QUERY, [
        'keyword' => $keyword,
        'page' => $page,
        'limit' => $limit,
        'sortType' => 1, // 1 = mais vendidos (ajuste conforme doc)
    ]);
    $nodes = $data['productOfferV2']['nodes'] ?? $data['nodes'] ?? [];
    $out = [];
    foreach ($nodes as $n) {
        $preco = (float) ($n['priceMin'] ?? $n['price'] ?? 0);
        $original = (float) ($n['originalPrice'] ?? $n['priceMax'] ?? $preco);
        $out[] = [
            'item_id' => (int) ($n['itemId'] ?? $n['item_id'] ?? 0),
            'titulo' => (string) ($n['productName'] ?? $n['title'] ?? ''),
            'preco' => $preco,
            'preco_original' => $original > $preco ? $original : $preco,
            'comissao_rate' => (float) ($n['commissionRate'] ?? 0),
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
