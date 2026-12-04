<?php
/**
 * MaxPet — admin/index.php — Painel simples
 * URL: https://www.maxpet.mrhuboficial.com.br/admin/
 * Login por sessão. Senha definida em config/config.php (ADMIN_PASS_HASH).
 * robots.txt já bloqueia /admin/ para o Google.
 */
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';

// --- Logout ---
if (isset($_GET['acao']) && $_GET['acao'] === 'sair') {
    session_destroy();
    header('Location: /admin/');
    exit;
}

// --- Login ---
$erroLogin = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usuario'], $_POST['senha'])) {
    $okUser = hash_equals(ADMIN_USER, (string) $_POST['usuario']);
    $okPass = ADMIN_PASS_HASH !== 'TROQUE_PELO_HASH_GERADO_COM_password_hash'
        && password_verify((string) $_POST['senha'], ADMIN_PASS_HASH);
    if ($okUser && $okPass) {
        session_regenerate_id(true);
        $_SESSION['maxpet_admin'] = true;
        header('Location: /admin/');
        exit;
    }
    $erroLogin = 'Usuário ou senha inválidos, ou hash do admin ainda não configurado.';
}

if (empty($_SESSION['maxpet_admin'])) {
    http_response_code(200);
    ?>
    <!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Login — Admin MaxPet</title>
    <link rel="stylesheet" href="/assets/css/admin.css"></head>
    <body><main class="admin login">
    <h1>🐾 Admin MaxPet</h1>
    <?php if ($erroLogin): ?><p class="alert"><?= esc($erroLogin) ?></p><?php endif; ?>
    <form method="post">
      <label>Usuário <input type="text" name="usuario" required autocomplete="username"></label>
      <label>Senha <input type="password" name="senha" required autocomplete="current-password"></label>
      <button type="submit">Entrar</button>
    </form>
    <p class="small">Configure ADMIN_PASS_HASH em config/config.php com <code>password_hash()</code>.</p>
    </main></body></html>
    <?php
    exit;
}

// --- Dashboard (só após login) ---
try {
    $pdo = getPDO();
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Erro de banco: ' . esc($e->getMessage());
    exit;
}

$stats = [
    'ativos' => (int) $pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo=1")->fetchColumn(),
    'inativos' => (int) $pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo=0")->fetchColumn(),
    'categorias' => (int) $pdo->query("SELECT COUNT(*) FROM categorias WHERE ativo=1")->fetchColumn(),
    'lojas' => (int) $pdo->query("SELECT COUNT(*) FROM lojas WHERE ativo=1")->fetchColumn(),
];
$ultimoCron = $pdo->query("SELECT * FROM cron_logs ORDER BY data_execucao DESC LIMIT 1")->fetch() ?: null;
$logs = $pdo->query("SELECT * FROM cron_logs ORDER BY data_execucao DESC LIMIT 20")->fetchAll();
$porCategoria = $pdo->query("
    SELECT c.nome, c.slug, COUNT(p.id) AS total
    FROM categorias c LEFT JOIN produtos p ON p.categoria_id=c.id AND p.ativo=1
    WHERE c.ativo=1 GROUP BY c.id ORDER BY c.ordem
")->fetchAll();
$inativos = $pdo->query("
    SELECT p.id, p.titulo, p.slug, p.preco_atual, p.ultima_verificacao, c.nome AS categoria
    FROM produtos p JOIN categorias c ON c.id=p.categoria_id
    WHERE p.ativo=0 ORDER BY p.ultima_verificacao ASC LIMIT 50
")->fetchAll();
$maioresDescontos = $pdo->query("
    SELECT titulo, slug, preco_atual, preco_original, desconto_percentual
    FROM produtos WHERE ativo=1 AND desconto_percentual IS NOT NULL
    ORDER BY desconto_percentual DESC LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Admin — MaxPet</title>
<link rel="stylesheet" href="/assets/css/admin.css"></head>
<body>
<header class="admin-top"><div class="container">
  <strong>🐾 Admin MaxPet</strong>
  <nav><a href="/admin/">Dashboard</a> · <a href="/admin/seo.php">SEO &amp; GEO</a> · <a href="/">Ver site</a> · <a href="/admin/?acao=sair">Sair</a></nav>
</div></header>
<main class="admin container">
  <h1>Dashboard</h1>

  <section class="cards">
    <div class="stat"><strong><?= $stats['ativos'] ?></strong><span>produtos ativos</span></div>
    <div class="stat"><strong><?= $stats['inativos'] ?></strong><span>produtos inativos</span></div>
    <div class="stat"><strong><?= $stats['categorias'] ?></strong><span>categorias</span></div>
    <div class="stat"><strong><?= $stats['lojas'] ?></strong><span>lojas</span></div>
  </section>

  <section>
    <h2>Último cron</h2>
    <?php if ($ultimoCron): ?>
      <p>
        <?= esc($ultimoCron['data_execucao']) ?> ·
        Status: <strong><?= esc($ultimoCron['status']) ?></strong> ·
        Novos: <?= (int) $ultimoCron['produtos_novos'] ?> ·
        Atualizados: <?= (int) $ultimoCron['produtos_atualizados'] ?> ·
        Inativados: <?= (int) $ultimoCron['produtos_inativados'] ?> ·
        Tempo: <?= esc((string) $ultimoCron['tempo_execucao']) ?>s
      </p>
      <?php if (!empty($ultimoCron['erros'])): ?><pre class="alert"><?= esc($ultimoCron['erros']) ?></pre><?php endif; ?>
    <?php else: ?>
      <p>Nenhum cron registrado ainda. Rode o cron uma vez para testar.</p>
    <?php endif; ?>
    <p class="small">Cron no cPanel: <code>php /home/SEU_USUARIO/public_html/cron/sync_shopee.php --token=SEU_TOKEN</code></p>
    <p><a class="btn" href="/tools/test_shopee.php" target="_blank">Testar API Shopee ↗</a> <span class="small">(abre em nova aba, pede token)</span></p>
  </section>

  <section>
    <h2>Produtos por categoria (ativos)</h2>
    <table><thead><tr><th>Categoria</th><th>Ativos</th></tr></thead><tbody>
      <?php foreach ($porCategoria as $c): ?><tr><td><a href="/categoria/<?= esc($c['slug']) ?>" target="_blank"><?= esc($c['nome']) ?></a></td><td><?= (int) $c['total'] ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </section>

  <section>
    <h2>Últimos 20 logs do cron</h2>
    <table><thead><tr><th>Data</th><th>Status</th><th>Novos</th><th>Atualiz.</th><th>Inativ.</th><th>Tempo</th><th>Erros</th></tr></thead><tbody>
      <?php foreach ($logs as $l): ?>
      <tr>
        <td><?= esc($l['data_execucao']) ?></td><td><?= esc($l['status']) ?></td>
        <td><?= (int) $l['produtos_novos'] ?></td><td><?= (int) $l['produtos_atualizados'] ?></td>
        <td><?= (int) $l['produtos_inativados'] ?></td><td><?= esc((string) $l['tempo_execucao']) ?>s</td>
        <td><?= $l['erros'] ? 'Sim — ver último' : '—' ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody></table>
  </section>

  <section>
    <h2>Produtos inativos (até 50 — mais antigos primeiro)</h2>
    <p class="small">Inativo = sem verificação há mais de <?= INACTIVE_DAYS ?> dias. Na web, eles fazem 301 para a categoria, não 404.</p>
    <table><thead><tr><th>Produto</th><th>Categoria</th><th>Preço</th><th>Última verificação</th><th>Ação</th></tr></thead><tbody>
      <?php foreach ($inativos as $p): ?>
      <tr>
        <td><?= esc(mb_substr($p['titulo'], 0, 80)) ?></td>
        <td><?= esc($p['categoria']) ?></td>
        <td><?= formatarPreco((float) $p['preco_atual']) ?></td>
        <td><?= esc((string) ($p['ultima_verificacao'] ?: '—')) ?></td>
        <td>
          <form method="post" action="/admin/reativar.php" style="display:inline">
            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
            <button type="submit">Reativar</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($inativos)): ?><tr><td colspan="5">Nenhum produto inativo. 🎉</td></tr><?php endif; ?>
    </tbody></table>
  </section>

  <section>
    <h2>Top 10 maiores descontos ativos</h2>
    <table><thead><tr><th>Produto</th><th>Preço</th><th>Desconto</th></tr></thead><tbody>
      <?php foreach ($maioresDescontos as $p): ?>
      <tr><td><a href="/oferta/<?= esc($p['slug']) ?>" target="_blank"><?= esc(mb_substr($p['titulo'], 0, 80)) ?></a></td>
      <td><?= formatarPreco((float) $p['preco_atual']) ?></td><td><?= (int) $p['desconto_percentual'] ?>%</td></tr>
      <?php endforeach; ?>
    </tbody></table>
  </section>
</main>
</body></html>
