<?php
/**
 * MaxPet — admin/seo.php — Painel SEO, GEO, Keywords e Prioridades Comerciais
 */
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/classifier.php';
require_once __DIR__ . '/../includes/seo.php';

if (empty($_SESSION['maxpet_admin'])) {
    header('Location: /admin/');
    exit;
}

$pdo = getPDO();
$msg = '';
$err = '';

// Exportação CSV de palavras-chave
if (isset($_GET['export']) && $_GET['export'] === 'keywords') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="maxpet-keywords.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id', 'keyword', 'cluster', 'search_intent', 'search_volume', 'keyword_difficulty', 'cpc', 'metric_source', 'commercial_priority', 'target_url', 'status']);
    $rows = $pdo->query("
        SELECT k.id, k.keyword, c.slug AS cluster, k.search_intent, k.search_volume, k.keyword_difficulty, k.cpc, k.metric_source, k.commercial_priority, k.target_url, k.status
        FROM seo_keywords k LEFT JOIN seo_clusters c ON c.id = k.cluster_id
        ORDER BY k.commercial_priority DESC, k.id ASC
    ");
    foreach ($rows as $r) {
        fputcsv($out, array_values($r));
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    try {
        if ($acao === 'salvar_pesos') {
            $st = $pdo->prepare("INSERT INTO seo_config (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
            foreach (['relevance', 'quality', 'commission', 'popularity', 'freshness'] as $k) {
                $val = max(0, min(100, (int) ($_POST['weight_' . $k] ?? 0)));
                $st->execute(['weight_' . $k, (string) $val]);
            }
            $msg = 'Pesos comerciais atualizados.';
        } elseif ($acao === 'add_keyword') {
            $kw = trim((string) ($_POST['keyword'] ?? ''));
            if ($kw === '') throw new RuntimeException('Informe a palavra-chave.');
            $norm = normalizarTexto($kw);
            $cid = !empty($_POST['cluster_id']) ? (int) $_POST['cluster_id'] : null;
            $intent = (string) ($_POST['search_intent'] ?? 'commercial');
            $prio = max(1, min(100, (int) ($_POST['commercial_priority'] ?? 50)));
            $url = trim((string) ($_POST['target_url'] ?? '')) ?: null;
            $pdo->prepare("
                INSERT INTO seo_keywords (keyword, normalized_keyword, cluster_id, search_intent, commercial_priority, target_url, status)
                VALUES (?, ?, ?, ?, ?, ?, 'active')
                ON DUPLICATE KEY UPDATE cluster_id=VALUES(cluster_id), search_intent=VALUES(search_intent), commercial_priority=VALUES(commercial_priority), target_url=VALUES(target_url)
            ")->execute([$kw, $norm, $cid, $intent, $prio, $url]);
            $msg = "Palavra-chave '{$kw}' salva.";
        } elseif ($acao === 'import_csv' && !empty($_FILES['csv_file']['tmp_name'])) {
            $fh = fopen($_FILES['csv_file']['tmp_name'], 'r');
            if (!$fh) throw new RuntimeException('Não foi possível abrir o CSV.');
            $header = fgetcsv($fh);
            $header = is_array($header) ? array_map(fn($h) => strtolower(trim((string) $h)), $header) : [];
            $clusterMap = [];
            foreach ($pdo->query("SELECT id, slug FROM seo_clusters") as $c) {
                $clusterMap[$c['slug']] = (int) $c['id'];
            }
            $stImp = $pdo->prepare("
                INSERT INTO seo_keywords (keyword, normalized_keyword, cluster_id, search_intent, search_volume, keyword_difficulty, cpc, metric_source, metrics_updated_at, target_url, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
                ON DUPLICATE KEY UPDATE
                  search_volume = COALESCE(VALUES(search_volume), search_volume),
                  keyword_difficulty = COALESCE(VALUES(keyword_difficulty), keyword_difficulty),
                  cpc = COALESCE(VALUES(cpc), cpc),
                  metric_source = COALESCE(VALUES(metric_source), metric_source),
                  metrics_updated_at = COALESCE(VALUES(metrics_updated_at), metrics_updated_at),
                  target_url = COALESCE(VALUES(target_url), target_url)
            ");
            $impCount = 0;
            while (($row = fgetcsv($fh)) !== false) {
                $assoc = @array_combine($header, array_pad($row, count($header), null));
                if (!$assoc) continue;
                $kw = trim((string) ($assoc['keyword'] ?? $assoc['query'] ?? ''));
                if ($kw === '') continue;
                $norm = normalizarTexto($kw);
                $vol = isset($assoc['search_volume']) && is_numeric($assoc['search_volume']) ? (int) $assoc['search_volume'] : null;
                $kd = isset($assoc['keyword_difficulty']) && is_numeric($assoc['keyword_difficulty']) ? (float) $assoc['keyword_difficulty'] : null;
                $cpc = isset($assoc['cpc']) && is_numeric($assoc['cpc']) ? (float) $assoc['cpc'] : null;
                $src = trim((string) ($assoc['metric_source'] ?? '')) ?: null;
                $hasMetric = ($vol !== null || $kd !== null || $cpc !== null) ? date('Y-m-d H:i:s') : null;
                $cid = isset($assoc['cluster']) ? ($clusterMap[trim((string) $assoc['cluster'])] ?? null) : null;
                $intent = in_array($assoc['search_intent'] ?? '', ['informational', 'commercial', 'transactional', 'navigational'], true) ? $assoc['search_intent'] : 'commercial';
                $tUrl = trim((string) ($assoc['target_url'] ?? '')) ?: null;
                $stImp->execute([$kw, $norm, $cid, $intent, $vol, $kd, $cpc, $src, $hasMetric, $tUrl]);
                $impCount++;
            }
            fclose($fh);
            $msg = "Importadas {$impCount} palavras-chave do CSV.";
        } elseif ($acao === 'gerar_sitemaps') {
            $shards = gerarSitemapsSegmentados($pdo, __DIR__ . '/..');
            $msg = 'Sitemaps segmentados regenerados (' . count($shards) . ' shards).';
        } elseif ($acao === 'salvar_min_sales') {
            $minSales = max(0, min(5000, (int) ($_POST['min_sales_index'] ?? 100)));
            $pdo->prepare("INSERT INTO seo_config (chave, valor) VALUES ('min_sales_index', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)")
                ->execute([(string) $minSales]);
            $shards = gerarSitemapsSegmentados($pdo, __DIR__ . '/..');
            $msg = "Filtro min_sales_index atualizado para {$minSales} e sitemaps regenerados (" . count($shards) . " shards).";
        } elseif ($acao === 'enviar_indexnow') {
            $base = rtrim(SITE_URL, '/');
            $urls = ["{$base}/", "{$base}/ofertas", "{$base}/ofertas/ate-50", "{$base}/ofertas/ate-100", "{$base}/ofertas/ate-200", "{$base}/cachorros", "{$base}/gatos", "{$base}/guias", "{$base}/comparativos", "{$base}/mapa-do-site"];
            foreach ($pdo->query("SELECT slug FROM categorias WHERE ativo=1") as $c) $urls[] = "{$base}/categoria/" . $c['slug'];
            foreach ($pdo->query("SELECT url_path FROM subcategorias WHERE ativo=1") as $sc) $urls[] = $base . $sc['url_path'];
            foreach ($pdo->query("SELECT tipo, slug FROM conteudos_editoriais WHERE status='publicado'") as $ed) {
                $tp = $ed['tipo'] === 'comparativo' ? 'comparativos' : ($ed['tipo'] === 'artigo' ? 'artigos' : 'guias');
                $urls[] = "{$base}/{$tp}/" . $ed['slug'];
            }
            foreach (array_slice(getProdutosIndexaveisLista($pdo), 0, 150) as $pr) $urls[] = "{$base}/oferta/" . $pr['slug'];
            $resIn = enviarIndexNow($urls, 200);
            $msg = $resIn['ok'] ? "IndexNow enviado com sucesso ({$resIn['sent']} URLs, HTTP {$resIn['http']})." : "IndexNow retornou HTTP {$resIn['http']}: {$resIn['error']}";
        } elseif ($acao === 'salvar_meta') {
            $pt = trim((string) ($_POST['page_type'] ?? 'home'));
            $eid = (int) ($_POST['entity_id'] ?? 0);
            $mt = trim((string) ($_POST['meta_title'] ?? '')) ?: null;
            $md = trim((string) ($_POST['meta_description'] ?? '')) ?: null;
            $h1 = trim((string) ($_POST['h1'] ?? '')) ?: null;
            $rob = trim((string) ($_POST['robots'] ?? 'index, follow')) ?: 'index, follow';
            $pdo->prepare("
                INSERT INTO seo_metadata (page_type, entity_id, meta_title, meta_description, h1, robots)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE meta_title=VALUES(meta_title), meta_description=VALUES(meta_description), h1=VALUES(h1), robots=VALUES(robots)
            ")->execute([$pt, $eid, $mt, $md, $h1, $rob]);
            $msg = 'Metadado salvo.';
        }
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

$clusters = $pdo->query("SELECT * FROM seo_clusters ORDER BY priority DESC")->fetchAll();
$pesos = [];
foreach ($pdo->query("SELECT chave, valor FROM seo_config WHERE chave LIKE 'weight_%'") as $r) {
    $pesos[$r['chave']] = $r['valor'];
}
$statsSeo = [
    'keywords' => (int) $pdo->query("SELECT COUNT(*) FROM seo_keywords WHERE status='active'")->fetchColumn(),
    'clusters' => count($clusters),
    'classificados' => (int) $pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo=1 AND subcategoria_slug IS NOT NULL")->fetchColumn(),
    'sem_classif' => (int) $pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo=1 AND subcategoria_slug IS NULL")->fetchColumn(),
    'pendentes_ed' => (int) $pdo->query("SELECT COUNT(*) FROM conteudos_editoriais WHERE status='pendente'")->fetchColumn(),
    'publicados_ed' => (int) $pdo->query("SELECT COUNT(*) FROM conteudos_editoriais WHERE status='publicado'")->fetchColumn(),
];
$dupTitulos = $pdo->query("SELECT titulo, COUNT(*) AS total FROM produtos WHERE ativo=1 GROUP BY titulo HAVING total > 1 ORDER BY total DESC LIMIT 20")->fetchAll();
$keywordsTop = $pdo->query("SELECT k.*, c.name AS cluster_name FROM seo_keywords k LEFT JOIN seo_clusters c ON c.id=k.cluster_id ORDER BY k.commercial_priority DESC, k.id ASC LIMIT 40")->fetchAll();
$pendentesEd = $pdo->query("SELECT tipo, titulo, keyword_principal FROM conteudos_editoriais WHERE status='pendente' ORDER BY id ASC LIMIT 20")->fetchAll();
$cliquesPorCat = $pdo->query("
    SELECT COALESCE(c.nome, 'Sem categoria') AS categoria, COUNT(*) AS cliques, SUM(t.comissao_extra) AS cliques_extra
    FROM tracking_events t LEFT JOIN categorias c ON c.id=t.categoria_id
    WHERE t.event_name='affiliate_click'
    GROUP BY t.categoria_id ORDER BY cliques DESC
")->fetchAll();
$cliquesPorFaixa = $pdo->query("
    SELECT COALESCE(price_bucket, 'indefinido') AS faixa, COUNT(*) AS cliques
    FROM tracking_events WHERE event_name='affiliate_click' GROUP BY price_bucket ORDER BY cliques DESC
")->fetchAll();
$metasList = $pdo->query("SELECT * FROM seo_metadata ORDER BY updated_at DESC LIMIT 20")->fetchAll();
$subBaixaCobertura = $pdo->query("
    SELECT s.nome, s.url_path, s.min_produtos_index, COUNT(p.id) AS total
    FROM subcategorias s LEFT JOIN produtos p ON p.subcategoria_slug=s.slug AND p.ativo=1
    WHERE s.slug NOT IN ('cachorros','gatos')
    GROUP BY s.id HAVING total < s.min_produtos_index
")->fetchAll();
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>SEO & GEO — Admin MaxPet</title>
<link rel="stylesheet" href="/assets/css/admin.css"></head>
<body>
<header class="admin-top"><div class="container">
  <strong>Admin MaxPet — SEO, GEO & Afiliados</strong>
  <nav><a href="/admin/">Dashboard</a> · <a href="/">Ver site</a> · <a href="/admin/?acao=sair">Sair</a></nav>
</div></header>
<main class="admin container">
  <h1>Painel SEO, GEO & Prioridade Comercial</h1>
  <?php if ($msg): ?><p class="alert" style="background:#ECFDF5;border-color:#10B981;color:#064E3B"><?= esc($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><p class="alert"><?= esc($err) ?></p><?php endif; ?>

  <section class="cards">
    <div class="stat"><strong><?= $statsSeo['keywords'] ?></strong><span>keywords ativas</span></div>
    <div class="stat"><strong><?= $statsSeo['clusters'] ?></strong><span>clusters semânticos</span></div>
    <div class="stat"><strong><?= $statsSeo['classificados'] ?></strong><span>produtos classificados</span></div>
    <div class="stat"><strong><?= $statsSeo['sem_classif'] ?></strong><span>sem classificação</span></div>
    <div class="stat"><strong><?= $statsSeo['publicados_ed'] ?></strong><span>guias publicados</span></div>
    <div class="stat"><strong><?= $statsSeo['pendentes_ed'] ?></strong><span>artigos pendentes</span></div>
  </section>

  <section>
    <h2>Controle de Sitemaps Segmentados & IndexNow</h2>
    <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:12px">
      <input type="hidden" name="acao" value="gerar_sitemaps">
      <button type="submit">Regenerar Sitemap Index & Shards</button>
      <a class="btn" href="/sitemap.xml" target="_blank">Abrir /sitemap.xml</a>
    </form>
    <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:12px">
      <input type="hidden" name="acao" value="salvar_min_sales">
      <label>Vendas mínimas para indexação (/oferta/*): <input type="number" name="min_sales_index" min="0" max="5000" value="<?= (int) getMinSalesIndex($pdo) ?>"></label>
      <button type="submit">Aplicar Gate & Regenerar</button>
    </form>
    <form method="post">
      <input type="hidden" name="acao" value="enviar_indexnow">
      <button type="submit">Enviar URLs Prioritárias para IndexNow (Bing / IA)</button>
    </form>
  </section>

  <section>
    <h2>Prioridade Comercial (Pesos do Algoritmo)</h2>
    <p class="small">Padrão sugerido: Relevância 40%, Qualidade 20%, Comissão/Comissão Extra 20%, Popularidade 10%, Atualização 10%.</p>
    <form method="post" class="cards">
      <input type="hidden" name="acao" value="salvar_pesos">
      <label>Relevância (%) <input type="number" name="weight_relevance" value="<?= esc($pesos['weight_relevance'] ?? '40') ?>"></label>
      <label>Qualidade (%) <input type="number" name="weight_quality" value="<?= esc($pesos['weight_quality'] ?? '20') ?>"></label>
      <label>Comissão (%) <input type="number" name="weight_commission" value="<?= esc($pesos['weight_commission'] ?? '20') ?>"></label>
      <label>Popularidade (%) <input type="number" name="weight_popularity" value="<?= esc($pesos['weight_popularity'] ?? '10') ?>"></label>
      <label>Atualização (%) <input type="number" name="weight_freshness" value="<?= esc($pesos['weight_freshness'] ?? '10') ?>"></label>
      <button type="submit">Salvar Pesos</button>
    </form>
  </section>

  <section>
    <h2>Palavras-chave & Importação CSV (GSC / OpenSEO)</h2>
    <p><a class="btn" href="/admin/seo.php?export=keywords">Exportar Keywords CSV</a></p>
    <form method="post">
      <input type="hidden" name="acao" value="add_keyword">
      <label>Nova keyword <input type="text" name="keyword" required></label>
      <label>Cluster
        <select name="cluster_id">
          <?php foreach ($clusters as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Intenção
        <select name="search_intent">
          <option value="commercial">Comercial</option>
          <option value="transactional">Transacional</option>
          <option value="informational">Informacional</option>
          <option value="navigational">Navegacional</option>
        </select>
      </label>
      <label>Prioridade (1-100) <input type="number" name="commercial_priority" value="80"></label>
      <label>URL alvo <input type="text" name="target_url" placeholder="/gatos/arranhadores"></label>
      <button type="submit">Cadastrar Keyword</button>
    </form>

    <form method="post" enctype="multipart/form-data" style="margin-top:16px">
      <input type="hidden" name="acao" value="import_csv">
      <label>Importar CSV (colunas: keyword, search_volume, keyword_difficulty, cpc, metric_source, cluster, search_intent, target_url)
        <input type="file" name="csv_file" accept=".csv" required>
      </label>
      <button type="submit">Importar CSV</button>
    </form>

    <table>
      <thead><tr><th>Keyword</th><th>Cluster</th><th>Intenção</th><th>Volume</th><th>KD</th><th>CPC</th><th>Prioridade</th><th>URL Alvo</th></tr></thead>
      <tbody>
        <?php foreach ($keywordsTop as $k): ?>
        <tr>
          <td><?= esc($k['keyword']) ?></td>
          <td><?= esc($k['cluster_name'] ?? '—') ?></td>
          <td><?= esc($k['search_intent']) ?></td>
          <td><?= $k['search_volume'] !== null ? (int) $k['search_volume'] : 'NULL' ?></td>
          <td><?= $k['keyword_difficulty'] !== null ? esc((string) $k['keyword_difficulty']) : 'NULL' ?></td>
          <td><?= $k['cpc'] !== null ? esc((string) $k['cpc']) : 'NULL' ?></td>
          <td><?= (int) $k['commercial_priority'] ?></td>
          <td><?= esc((string) ($k['target_url'] ?: '—')) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <section>
    <h2>Cliques de Afiliado (Eventos Registrados — Sem Vendas Simuladas)</h2>
    <table>
      <thead><tr><th>Categoria</th><th>Cliques de Saída</th><th>Com Comissão Extra</th></tr></thead>
      <tbody>
        <?php foreach ($cliquesPorCat as $cc): ?>
        <tr><td><?= esc($cc['categoria']) ?></td><td><?= (int) $cc['cliques'] ?></td><td><?= (int) $cc['cliques_extra'] ?></td></tr>
        <?php endforeach; ?>
        <?php if (empty($cliquesPorCat)): ?><tr><td colspan="3">Nenhum clique registrado ainda.</td></tr><?php endif; ?>
      </tbody>
    </table>
    <?php if (!empty($cliquesPorFaixa)): ?>
    <table>
      <thead><tr><th>Faixa de Preço</th><th>Cliques</th></tr></thead>
      <tbody>
        <?php foreach ($cliquesPorFaixa as $cf): ?><tr><td><?= esc($cf['faixa']) ?></td><td><?= (int) $cf['cliques'] ?></td></tr><?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <section>
    <h2>Auditoria: Títulos Duplicados & Subcategorias em `noindex`</h2>
    <h3>Subcategorias abaixo do mínimo indexável (&lt; 3 produtos)</h3>
    <ul>
      <?php foreach ($subBaixaCobertura as $sb): ?>
        <li><code><?= esc($sb['url_path']) ?></code> — <?= (int) $sb['total'] ?> produtos (marcada como <code>noindex, follow</code>)</li>
      <?php endforeach; ?>
      <?php if (empty($subBaixaCobertura)): ?><li>Todas as subcategorias atingem o mínimo de produtos.</li><?php endif; ?>
    </ul>

    <h3>Top 20 Títulos de Produto Repetidos na Shopee</h3>
    <table>
      <thead><tr><th>Título</th><th>Ocorrências</th></tr></thead>
      <tbody>
        <?php foreach ($dupTitulos as $dt): ?><tr><td><?= esc(mb_substr($dt['titulo'], 0, 90)) ?></td><td><?= (int) $dt['total'] ?></td></tr><?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <section>
    <h2>Metadados SEO (`seo_metadata`) & Backlog Editorial Pendente</h2>
    <form method="post">
      <input type="hidden" name="acao" value="salvar_meta">
      <label>page_type <input type="text" name="page_type" value="home" required></label>
      <label>entity_id <input type="number" name="entity_id" value="0" required></label>
      <label>meta_title <input type="text" name="meta_title"></label>
      <label>meta_description <input type="text" name="meta_description"></label>
      <label>h1 <input type="text" name="h1"></label>
      <label>robots <input type="text" name="robots" value="index, follow"></label>
      <button type="submit">Salvar Metadado</button>
    </form>
    <table>
      <thead><tr><th>Tipo</th><th>ID</th><th>Meta Title</th><th>Robots</th></tr></thead>
      <tbody>
        <?php foreach ($metasList as $m): ?><tr><td><?= esc($m['page_type']) ?></td><td><?= (int) $m['entity_id'] ?></td><td><?= esc((string) $m['meta_title']) ?></td><td><?= esc($m['robots']) ?></td></tr><?php endforeach; ?>
      </tbody>
    </table>

    <h3>Próximos Artigos Pendentes no Backlog</h3>
    <ul>
      <?php foreach ($pendentesEd as $pe): ?><li>[<?= esc($pe['tipo']) ?>] <?= esc($pe['titulo']) ?> — <code><?= esc($pe['keyword_principal']) ?></code></li><?php endforeach; ?>
    </ul>
  </section>
</main>
</body></html>
