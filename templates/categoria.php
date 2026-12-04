<?php include __DIR__ . '/header.php'; ?>
<?php
jsonLd(breadcrumbLd([
    ['name' => 'Home', 'url' => SITE_URL . '/'],
    ['name' => $cat['nome'], 'url' => $canonical],
]));
// FAQ por categoria — vem do index.php via faqPorCategoria() (GEO).
// Cada categoria tem 3 perguntas próprias, não genéricas.
$faq = $faq ?? faqPorCategoria($cat['slug']);
jsonLd(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faq)]);
jsonLd(['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $cat['nome'], 'url' => $canonical, 'description' => $cat['descricao_seo']]);
?>
<nav class="breadcrumb" aria-label="Você está aqui"><a href="/">Home</a> / <?= esc($cat['nome']) ?></nav>
<div class="section-head">
  <h1><?= esc($cat['nome']) ?></h1>
</div>
<p class="lead"><?= esc($cat['descricao_seo']) ?></p>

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
      <option value="desconto" <?= $ordem === 'desconto' ? 'selected' : '' ?>>Maior desconto</option>
      <option value="preco-asc" <?= $ordem === 'preco-asc' ? 'selected' : '' ?>>Menor preço</option>
      <option value="avaliacao" <?= $ordem === 'avaliacao' ? 'selected' : '' ?>>Melhor avaliados</option>
      <option value="vendas" <?= $ordem === 'vendas' ? 'selected' : '' ?>>Mais vendidos</option>
    </select>
  </label>
  <button type="submit">Filtrar</button>
</form>

<p class="results-count"><?= $total ?> ofertas encontradas</p>
<div class="grid">
  <?php foreach ($produtos as $p) { include __DIR__ . '/card.php'; } ?>
  <?php if (empty($produtos)): ?><p>Nenhuma oferta nesta categoria ainda.</p><?php endif; ?>
</div>

<?php if ($totalPag > 1): ?>
<nav class="pagination">
  <?php for ($i = 1; $i <= $totalPag; $i++): ?>
    <a href="/categoria/<?= esc($cat['slug']) ?>/pagina/<?= $i ?>" class="<?= $i === $pagina ? 'active' : '' ?>"><?= $i ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>

<section class="guia-geo">
  <h2>Guia: <?= esc($cat['nome']) ?></h2>
  <p><?= nl2br(esc($cat['texto_guia_geo'])) ?></p>
  <h3>Perguntas frequentes</h3>
  <?php foreach ($faq as $f): ?>
    <details><summary><?= esc($f['q']) ?></summary><p><?= esc($f['a']) ?></p></details>
  <?php endforeach; ?>
</section>

<?php include __DIR__ . '/footer.php'; ?>
