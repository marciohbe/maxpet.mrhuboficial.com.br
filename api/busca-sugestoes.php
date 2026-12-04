<?php
/**
 * MaxPet — api/busca-sugestoes.php
 * Endpoint JSON leve para autocomplete da barra de busca.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/search.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: public, max-age=120');

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    echo json_encode(['keywords' => [], 'subcategorias' => [], 'produtos' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getPDO();
    echo json_encode(sugerirBusca($pdo, $q), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['keywords' => [], 'subcategorias' => [], 'produtos' => []]);
}
