<?php
$robotsMeta = 'noindex, follow';
include __DIR__ . '/header.php';
?>
<h1>Página não encontrada (404)</h1>
<p>A oferta ou categoria que você procurou não existe mais. Veja as categorias em destaque:</p>
<ul>
  <?php foreach ($categorias as $c): ?>
    <li><a href="/categoria/<?= esc($c['slug']) ?>"><?= esc($c['nome']) ?></a></li>
  <?php endforeach; ?>
</ul>
<p><a href="/">Voltar para a Home</a></p>
<?php include __DIR__ . '/footer.php'; ?>
