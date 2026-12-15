<?php include __DIR__ . '/header.php'; ?>
<?php
jsonLd(breadcrumbLd([
    ['name' => 'Home', 'url' => SITE_URL . '/'],
    ['name' => 'Mapa do Site', 'url' => $canonical],
]));
?>
<nav class="breadcrumb" aria-label="Você está aqui"><a href="/">Home</a> / Mapa do Site</nav>
<div class="section-head">
  <h1>Mapa do Site — Categorias, Guias e Ofertas Pet</h1>
</div>
<p class="lead">Índice navegável de categorias, hubs por animal, guias de compra, comparativos e <?= number_format($totalMapa, 0, ',', '.') ?> ofertas pet verificadas.</p>

<?php if ($pagina === 1): ?>
<section class="guia-geo" aria-labelledby="mapa-cats">
  <h2 id="mapa-cats">Categorias e Subcategorias</h2>
  <ul class="rel-links">
    <li><a href="/ofertas">Ofertas Pet do Dia</a></li>
    <li><a href="/ofertas/ate-50">Produtos Pet até R$ 50</a></li>
    <li><a href="/ofertas/ate-100">Produtos Pet até R$ 100</a></li>
    <li><a href="/ofertas/ate-200">Produtos Pet até R$ 200</a></li>
    <li><a href="/mais-vendidos">Produtos Pet Mais Vendidos</a></li>
    <li><a href="/achadinhos">Achadinhos Pet Shopee</a></li>
    <?php foreach ($categorias as $c): ?>
      <li><a href="/categoria/<?= esc($c['slug']) ?>"><?= esc($c['nome']) ?></a></li>
    <?php endforeach; ?>
    <?php foreach ($subcatsMapa as $sc): ?>
      <li><a href="<?= esc($sc['url_path']) ?>"><?= esc(($sc['parent_slug'] ? ucfirst($sc['parent_slug']) . ' — ' : '') . $sc['nome']) ?></a></li>
    <?php endforeach; ?>
  </ul>
</section>

<?php if (!empty($guiasMapa)): ?>
<section class="guia-geo" aria-labelledby="mapa-guias">
  <h2 id="mapa-guias">Guias de Compra, Comparativos e Artigos</h2>
  <ul class="rel-links">
    <?php foreach ($guiasMapa as $gm):
      $baseTipo = $gm['tipo'] === 'comparativo' ? 'comparativos' : ($gm['tipo'] === 'artigo' ? 'artigos' : 'guias');
    ?>
      <li><a href="/<?= $baseTipo ?>/<?= esc($gm['slug']) ?>"><?= esc($gm['titulo']) ?></a></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
<?php endif; ?>

<section class="guia-geo" aria-labelledby="mapa-ofertas">
  <h2 id="mapa-ofertas">Ofertas Pet Verificadas (Página <?= (int) $pagina ?> de <?= (int) $totalPagMapa ?>)</h2>
  <ul class="rel-links">
    <?php foreach ($prodsMapa as $pm): ?>
      <li><a href="/oferta/<?= esc($pm['slug']) ?>"><?= esc($pm['titulo']) ?></a> — <?= formatarPreco((float) $pm['preco_atual']) ?> (<?= number_format((int) $pm['vendas'], 0, ',', '.') ?> vendas)</li>
    <?php endforeach; ?>
  </ul>
</section>

<?php if ($totalPagMapa > 1): ?>
<nav class="pagination" aria-label="Paginação do Mapa do Site">
  <?php for ($i = 1; $i <= $totalPagMapa; $i++): ?>
    <a href="/mapa-do-site<?= $i > 1 ? '/pagina/' . $i : '' ?>" class="<?= $i === $pagina ? 'active' : '' ?>"><?= $i ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
