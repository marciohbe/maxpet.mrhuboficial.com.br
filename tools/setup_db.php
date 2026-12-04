<?php
/**
 * MaxPet — tools/setup_db.php
 * Cria (se possível) e inicializa o banco definido no .env / config.php
 * a partir de database.sql.
 *
 * Uso CLI:
 *   php tools/setup_db.php --token=SEU_TOKEN
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Execute via CLI.\n");
}

require_once __DIR__ . '/../config/config.php';

$opts = getopt('', ['token:']);
$token = $opts['token'] ?? '';
if (!hash_equals((string) CRON_TOKEN, (string) $token)) {
    fwrite(STDERR, "Token inválido. Use --token=SEU_TOKEN\n");
    exit(1);
}

$sqlFile = __DIR__ . '/../database.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "Arquivo database.sql não encontrado.\n");
    exit(1);
}

try {
    $dsnBase = sprintf('mysql:host=%s;port=%d;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
    $pdo = new PDO($dsnBase, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES ' . DB_CHARSET,
    ]);

    $dbQuoted = '`' . str_replace('`', '``', DB_NAME) . '`';
    try {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS {$dbQuoted} DEFAULT CHARACTER SET utf8mb4 DEFAULT COLLATE utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        // Em hospedagem compartilhada, o banco já deve existir no cPanel.
        echo "Aviso CREATE DATABASE (ignorado se o banco já existir): " . $e->getMessage() . "\n";
    }
    $pdo->exec("USE {$dbQuoted}");

    $raw = file_get_contents($sqlFile);
    if ($raw === false) {
        throw new RuntimeException('Não foi possível ler database.sql');
    }

    // Remove comentários de linha e blocos CREATE DATABASE / USE maxpet_db
    $lines = preg_split('/\R/', $raw) ?: [];
    $clean = [];
    foreach ($lines as $line) {
        $trim = ltrim($line);
        if (str_starts_with($trim, '--')) {
            continue;
        }
        $clean[] = $line;
    }
    $sql = implode("\n", $clean);
    $sql = preg_replace('/CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS\s+`maxpet_db`[^;]*;/i', '', $sql) ?? $sql;
    $sql = preg_replace('/USE\s+`maxpet_db`\s*;/i', '', $sql) ?? $sql;

    // Divide por ponto e vírgula ao fim da instrução
    $statements = array_filter(array_map('trim', preg_split('/;\s*(?:\R|$)/', $sql) ?: []));
    $executed = 0;
    foreach ($statements as $stmt) {
        if ($stmt === '') {
            continue;
        }
        $pdo->exec($stmt);
        $executed++;
    }

    $cats = (int) $pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn();
    $prods = (int) $pdo->query("SELECT COUNT(*) FROM produtos")->fetchColumn();
    echo "Banco '" . DB_NAME . "' pronto! Instruções executadas: {$executed}. Categorias: {$cats}. Produtos: {$prods}.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Erro ao configurar banco '" . DB_NAME . "': " . $e->getMessage() . "\n");
    exit(1);
}
