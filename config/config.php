<?php
/**
 * MaxPet — config/config.php
 * Configuração central do portal.
 *
 * COMO PREENCHER NA HOSTGATOR:
 * 1. Copie este arquivo para o servidor.
 * 2. Substitua os placeholders abaixo pelos dados reais
 *    do cPanel (MySQL) e da Shopee Affiliate.
 * 3. NUNCA commite credenciais reais no Git.
 * 4. O .htaccess já bloqueia acesso web a /config/.
 *
 * PHP 8.1+ | PDO MySQL | utf8mb4
 */

declare(strict_types=1);

// ============================================================
// Carregamento opcional de .env (desenvolvimento local ou produção)
// ============================================================
$__envData = [];
$__envPath = __DIR__ . '/../.env';
if (is_file($__envPath) && is_readable($__envPath)) {
    $lines = file($__envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($lines)) {
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }
            $k = trim(substr($line, 0, $pos));
            $v = trim(substr($line, $pos + 1));
            if (strlen($v) >= 2 && (($v[0] === '"' && $v[-1] === '"') || ($v[0] === "'" && $v[-1] === "'"))) {
                $v = substr($v, 1, -1);
            }
            $__envData[$k] = $v;
        }
    }
}

$__env = static function (string $key, string $default = '') use ($__envData): string {
    if (array_key_exists($key, $__envData) && $__envData[$key] !== '') {
        return $__envData[$key];
    }
    $val = getenv($key);
    return ($val !== false && $val !== '') ? (string) $val : $default;
};

// ============================================================
// Ambiente
// ============================================================
define('APP_ENV', $__env('APP_ENV', 'production')); // 'production' | 'development'
define('APP_DEBUG', APP_ENV === 'development');      // true só em desenvolvimento local

date_default_timezone_set('America/Sao_Paulo');

// ============================================================
// Site
// ============================================================
define('SITE_NAME', 'MaxPet');
define('SITE_TAGLINE', 'Ofertas pet verificadas da Shopee');
define('SITE_DOMAIN', 'www.maxpet.mrhuboficial.com.br');
define('SITE_URL', rtrim($__env('APP_URL', 'https://www.maxpet.mrhuboficial.com.br'), '/'));
define('SITE_EMAIL', 'contato@maxpet.mrhuboficial.com.br');

// ============================================================
// Banco de dados — MySQL (.env local ou cPanel / HostGator)
// ============================================================
define('DB_HOST', $__env('DB_HOST', 'localhost'));
define('DB_NAME', $__env('DB_NAME', 'SEU_BANCO_AQUI'));
define('DB_USER', $__env('DB_USER', 'SEU_USUARIO_AQUI'));
define('DB_PASS', $__env('DB_PASS', 'SUA_SENHA_AQUI'));
define('DB_CHARSET', 'utf8mb4');
define('DB_PORT', (int) $__env('DB_PORT', '3306'));

// ============================================================
// Shopee Affiliate Open API — Brasil
// ============================================================
define('SHOPEE_APP_ID', $__env('SHOPEE_APP_ID', 'SEU_APP_ID_SHOPEE_AQUI'));
define('SHOPEE_APP_SECRET', $__env('SHOPEE_SECRET', $__env('SHOPEE_APP_SECRET', 'SEU_APP_SECRET_SHOPEE_AQUI')));
define('SHOPEE_GRAPHQL_URL', $__env('SHOPEE_API_URL', 'https://open-api.affiliate.shopee.com.br/graphql'));

// Token do cron: lê SHOPEE_IMPORT_TOKEN / CRON_TOKEN do .env
define('CRON_TOKEN', $__env('CRON_TOKEN', $__env('SHOPEE_IMPORT_TOKEN', 'TROQUE_POR_UM_TOKEN_LONGO_E_ALEATORIO')));

// ============================================================
// Admin — painel simples /admin/
// ============================================================
define('ADMIN_USER', $__env('ADMIN_USER', 'admin'));
define('ADMIN_PASS_HASH', $__env('ADMIN_PASS_HASH', 'TROQUE_PELO_HASH_GERADO_COM_password_hash'));

// ============================================================
// Regras de curadoria (mesmas do cron/sync_shopee.php)
// ============================================================
define('MIN_AVALIACAO', 4.5);          // avaliação mínima
define('MIN_VENDAS', 10);              // vendas mínimas
define('MAX_SLUG_LENGTH', 65);         // máx. caracteres do slug
define('INACTIVE_DAYS', 15);           // dias sem verificação = inativo
define('CRON_BATCH_SIZE', 50);         // produtos por lote (máx. 50 por página na API)
define('CURL_TIMEOUT', 15);            // segundos — timeout do cURL
define('CURL_CONNECT_TIMEOUT', 5);     // segundos — timeout de conexão

// ============================================================
// SEO / Sitemap
// ============================================================
define('SITEMAP_MAX_URLS', 10000);     // divisão automática acima disso
define('PRODUCTS_PER_PAGE', (int) $__env('PRODUCTS_PER_PAGE', '24'));

// ============================================================
// Erros — produção não exibe erro ao visitante
// ============================================================
if (APP_DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    // Log de erros do PHP (ajuste o caminho se necessário):
    // ini_set('error_log', __DIR__ . '/../logs/php-error.log');
}

// ============================================================
// Conexão PDO — singleton
// ============================================================
/**
 * Retorna a conexão PDO compartilhada.
 *
 * @throws PDOException se a conexão falhar
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 5,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

    return $pdo;
}
