<?php
/**
 * MaxPet — api/track.php
 * Registra eventos anônimos (sem PII / LGPD) de visualização e clique de afiliado.
 * Não registra venda — apenas clique de saída (affiliate_click) e visualizações.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode((string) $raw, true);
if (!is_array($data)) {
    http_response_code(400);
    exit;
}

$allowed = ['view_item', 'view_item_list', 'select_item', 'search', 'affiliate_click', 'view_guide', 'view_comparison'];
$event = (string) ($data['event_name'] ?? '');
if (!in_array($event, $allowed, true)) {
    http_response_code(400);
    exit;
}

$prodId = !empty($data['produto_id']) ? (int) $data['produto_id'] : null;
$catId = !empty($data['categoria_id']) ? (int) $data['categoria_id'] : null;
$contId = !empty($data['conteudo_id']) ? (int) $data['conteudo_id'] : null;
$price = isset($data['price']) ? (float) $data['price'] : null;
$extra = !empty($data['comissao_extra']) ? 1 : 0;
$path = mb_substr((string) ($data['page_path'] ?? ''), 0, 255);

$bucket = null;
if ($price !== null && $price > 0) {
    $bucket = $price <= 50 ? 'ate_50' : ($price <= 100 ? '51_a_100' : ($price <= 200 ? '101_a_200' : 'acima_200'));
}

try {
    $pdo = getPDO();
    $st = $pdo->prepare("
        INSERT INTO tracking_events (event_name, produto_id, categoria_id, conteudo_id, price_bucket, comissao_extra, page_path)
        VALUES (?,?,?,?,?,?,?)
    ");
    $st->execute([$event, $prodId, $catId, $contId, $bucket, $extra, $path]);
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false]);
}
