<?php include __DIR__ . '/header.php'; ?>
<?php
jsonLd(breadcrumbLd([
    ['name' => 'Home', 'url' => SITE_URL . '/'],
    ['name' => $cfg['h1'], 'url' => $canonical],
]));
jsonLd(['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $cfg['h1'], 'url' => $canonical, 'description' => $desc]);
if (!empty($produtos)) {
    jsonLd(itemListLd($cfg['h1'], $canonical, $produtos));
}
?>
<nav class="breadcrumb" aria-label="Você está aqui"><a href="/">Home</a> / <?= esc($cfg['h1']) ?></nav>
<div class="section-head">
  <h1><?= esc($ate ? $cfg['h1'] . ' até R$ ' . (int) $ate : $cfg['h1']) ?></h1>
</div>
<p class="lead"><?= esc($cfg['intro']) ?></p>

<div class="filters" role="navigation" aria-label="Filtrar por faixa de preço">
  <a class="chip" href="/<?= esc($col) ?>"<?= !$ate ? ' aria-current="page"' : '' ?>>Todas</a>
  <a class="chip" href="/ofertas/ate-50"<?= ($ate === 50.0) ? ' aria-current="page"' : '' ?>>Até R$ 50</a>
  <a class="chip" href="/ofertas/ate-100"<?= ($ate === 100.0) ? ' aria-current="page"' : '' ?>>Até R$ 100</a>
  <a class="chip" href="/ofertas/ate-200"<?= ($ate === 200.0) ? ' aria-current="page"' : '' ?>>Até R$ 200</a>
</div>

<p class="results-count"><?= number_format($total, 0, ',', '.') ?> ofertas disponíveis</p>
<div class="grid" data-view-list="colecao_<?= esc($col) ?>">
  <?php foreach ($produtos as $p) { include __DIR__ . '/card.php'; } ?>
  <?php if (empty($produtos)): ?><p>Nenhuma oferta encontrada nesta faixa de preço.</p><?php endif; ?>
</div>

<?php if ($totalPag > 1): ?>
<?php
$baseColPath = (!empty($faixa) && in_array((int) $faixa, [50, 100, 200], true))
    ? '/ofertas/ate-' . (int) $faixa
    : '/' . esc($col);
$qSuffix = (empty($faixa) && $ate) ? '?ate=' . (int) $ate : '';
?>
<nav class="pagination" aria-label="Paginação">
  <?php for ($i = 1; $i <= min($totalPag, 15); $i++): ?>
    <a href="<?= $baseColPath ?><?= $i > 1 ? '/pagina/' . $i : '' ?><?= $qSuffix ?>" class="<?= $i === $pagina ? 'active' : '' ?>"><?= $i ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
