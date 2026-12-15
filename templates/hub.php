<?php include __DIR__ . '/header.php'; ?>
<?php
$crumbs = [['name' => 'Home', 'url' => SITE_URL . '/']];
if (!empty($sub['parent_slug'])) {
    $crumbs[] = ['name' => ucfirst($sub['parent_slug']), 'url' => SITE_URL . '/' . $sub['parent_slug']];
}
$crumbs[] = ['name' => $sub['nome'], 'url' => $canonical];
jsonLd(breadcrumbLd($crumbs));
jsonLd(['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $sub['h1'], 'url' => $canonical, 'description' => $desc]);
if (!empty($produtos)) {
    jsonLd(itemListLd($sub['h1'], $canonical, $produtos));
}
$faq = json_decode((string) ($sub['faq_json'] ?? '[]'), true) ?: [];
if (!empty($faq)) {
    jsonLd([
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn($f) => [
            '@type' => 'Question',
            'name' => (string) $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => (string) $f['a']],
        ], $faq),
    ]);
}
?>
<nav class="breadcrumb" aria-label="Você está aqui">
  <a href="/">Home</a>
  <?php if (!empty($sub['parent_slug'])): ?>
    / <a href="/<?= esc($sub['parent_slug']) ?>"><?= esc(ucfirst($sub['parent_slug'])) ?></a>
  <?php endif; ?>
  / <?= esc($sub['nome']) ?>
</nav>

<div class="section-head">
  <h1><?= esc($sub['h1']) ?></h1>
</div>
<p class="lead"><?= esc($sub['intro_texto']) ?></p>

<?php if (!empty($subcatsIrmas)): ?>
<div class="filters subcat-pills" role="navigation" aria-label="Subcategorias relacionadas">
  <?php foreach ($subcatsIrmas as $sc): ?>
    <a class="chip" href="<?= esc($sc['url_path']) ?>"<?= ($sc['url_path'] === $sub['url_path']) ? ' aria-current="page"' : '' ?>><?= esc($sc['nome']) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<form class="filters-bar" method="get">
  <label>Preço máx. <input type="number" name="preco_max" min="0" step="0.01" value="<?= esc($_GET['preco_max'] ?? '') ?>"></label>
  <label>Avaliação mín.
    <select name="avaliacao_min">
      <option value="">Todas</option>
      <option value="4.5" <?= (($_GET['avaliacao_min'] ?? '') === '4.5') ? 'selected' : '' ?>>4,5+</option>
      <option value="4.8" <?= (($_GET['avaliacao_min'] ?? '') === '4.8') ? 'selected' : '' ?>>4,8+</option>
    </select>
  </label>
  <label>Ordenar
    <select name="ordem">
      <option value="comercial" <?= $ordem === 'comercial' ? 'selected' : '' ?>>Relevância</option>
      <option value="desconto" <?= $ordem === 'desconto' ? 'selected' : '' ?>>Maior desconto</option>
      <option value="preco-asc" <?= $ordem === 'preco-asc' ? 'selected' : '' ?>>Menor preço</option>
      <option value="avaliacao" <?= $ordem === 'avaliacao' ? 'selected' : '' ?>>Melhor avaliados</option>
      <option value="vendas" <?= $ordem === 'vendas' ? 'selected' : '' ?>>Mais vendidos</option>
    </select>
  </label>
  <button type="submit">Filtrar</button>
</form>

<p class="results-count"><?= number_format($total, 0, ',', '.') ?> ofertas encontradas</p>
<div class="grid" data-view-list="<?= esc($sub['slug']) ?>">
  <?php foreach ($produtos as $p) { include __DIR__ . '/card.php'; } ?>
  <?php if (empty($produtos)): ?><p>Ainda não há ofertas suficientes nesta seção. Veja outras opções na <a href="/">Home</a> ou em <a href="/ofertas">Ofertas do Dia</a>.</p><?php endif; ?>
</div>

<?php if ($totalPag > 1): ?>
<nav class="pagination" aria-label="Paginação">
  <?php for ($i = 1; $i <= min($totalPag, 15); $i++): ?>
    <a href="<?= esc($sub['url_path']) ?><?= $i > 1 ? '/pagina/' . $i : '' ?>" class="<?= $i === $pagina ? 'active' : '' ?>"><?= $i ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>

<section class="guia-geo">
  <h2>Guia rápido: <?= esc($sub['nome']) ?></h2>
  <p><?= esc($sub['guia_resumo']) ?></p>

  <?php if (!empty($conteudosRel)): ?>
  <h3>Guias e comparativos relacionados</h3>
  <ul class="rel-links">
    <?php foreach ($conteudosRel as $cr):
      $baseTipo = $cr['tipo'] === 'comparativo' ? 'comparativos' : ($cr['tipo'] === 'artigo' ? 'artigos' : 'guias');
    ?>
      <li><a href="/<?= $baseTipo ?>/<?= esc($cr['slug']) ?>"><?= esc($cr['titulo']) ?></a></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>

  <?php if (!empty($faq)): ?>
  <h3>Perguntas frequentes</h3>
  <?php foreach ($faq as $f): ?>
    <details><summary><?= esc($f['q']) ?></summary><p><?= esc($f['a']) ?></p></details>
  <?php endforeach; ?>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/footer.php'; ?>
