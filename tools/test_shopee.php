<?php
/**
 * MaxPet — tools/test_shopee.php
 * Teste da API Shopee Affiliate com UMA palavra-chave só.
 *
 * USO CLI (recomendado):
 *   php tools/test_shopee.php --token=SEU_TOKEN --keyword="ração gato"
 *   php tools/test_shopee.php --token=SEU_TOKEN --keyword="ração gato" --limit=5
 *
 * USO WEB (só para teste, com token):
 *   https://www.maxpet.mrhuboficial.com.br/tools/test_shopee.php?token=SEU_TOKEN&keyword=ração%20gato
 *
 * Saída: JSON com resumo do filtro + ofertas brutas (limitadas).
 * Não grava nada no banco — é só leitura da API.
 */
declare(strict_types=1);

$isCli = PHP_SAPI === 'cli';
if ($isCli) {
    $opts = getopt('', ['token:', 'keyword:', 'limit::']);
    $token = $opts['token'] ?? '';
    $keyword = $opts['keyword'] ?? '';
    $limit = max(1, min(20, (int) ($opts['limit'] ?? 5)));
} else {
    $token = $_GET['token'] ?? '';
    $keyword = (string) ($_GET['keyword'] ?? '');
    $limit = max(1, min(20, (int) ($_GET['limit'] ?? 5)));
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/shopee_api.php';

if (!hash_equals((string) CRON_TOKEN, (string) $token)) {
    http_response_code(403);
    echo "Token inválido. Use --token=SEU_TOKEN\n";
    exit(1);
}
if ($keyword === '') {
    echo "Informe --keyword=\"ração gato\"\n";
    exit(1);
}

if (!$isCli) header('Content-Type: application/json; charset=UTF-8');

try {
    $ofertas = shopeeBuscarOfertas($keyword, 1, $limit);
} catch (Throwable $e) {
    $out = ['ok' => false, 'keyword' => $keyword, 'erro' => $e->getMessage(), 'dica' => 'Confira SHOPEE_APP_ID / SHOPEE_APP_SECRET e a assinatura em includes/shopee_api.php'];
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit(1);
}

$passaram = 0;
$descartados = [];
foreach ($ofertas as $o) {
    $motivo = null;
    if (isBlacklisted($o['titulo'])) $motivo = 'blacklist';
    elseif ($o['avaliacao'] < MIN_AVALIACAO) $motivo = 'avaliacao < ' . MIN_AVALIACAO;
    elseif ($o['vendas'] <= MIN_VENDAS) $motivo = 'vendas <= ' . MIN_VENDAS;
    elseif ($o['preco'] <= 0) $motivo = 'preco invalido';
    elseif (!($o['preco_original'] > $o['preco'] || $o['comissao_rate'] > 0 || $o['comissao'] > 0)) $motivo = 'sem desconto nem comissao';
    if ($motivo) {
        $descartados[] = ['titulo' => $o['titulo'], 'motivo' => $motivo];
    } else {
        $passaram++;
    }
}

$out = [
    'ok' => true,
    'keyword' => $keyword,
    'retornados' => count($ofertas),
    'passaram_no_filtro' => $passaram,
    'descartados' => $descartados,
    'regras' => ['avaliacao_min' => MIN_AVALIACAO, 'vendas_min' => MIN_VENDAS],
    'ofertas' => $ofertas,
];
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
