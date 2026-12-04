<?php include __DIR__ . '/header.php'; ?>
<?php
jsonLd(breadcrumbLd([
    ['name' => 'Home', 'url' => SITE_URL . '/'],
    ['name' => $tm['h1'], 'url' => $canonical],
]));
jsonLd(['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $tm['h1'], 'url' => $canonical, 'description' => $desc]);
?>
<nav class="breadcrumb" aria-label="Você está aqui"><a href="/">Home</a> / <?= esc($tm['h1']) ?></nav>
<div class="section-head">
  <h1><?= esc($tm['h1']) ?></h1>
</div>
<p class="lead"><?= esc($tm['desc']) ?></p>

<div class="filters">
  <a class="chip" href="/guias"<?= $tipoPl === 'guias' ? ' aria-current="page"' : '' ?>>Guias de Compra</a>
  <a class="chip" href="/comparativos"<?= $tipoPl === 'comparativos' ? ' aria-current="page"' : '' ?>>Comparativos</a>
  <a class="chip" href="/artigos"<?= $tipoPl === 'artigos' ? ' aria-current="page"' : '' ?>>Artigos</a>
</div>

<?php if (!empty($itens)): ?>
  <div class="editorial-grid">
    <?php foreach ($itens as $g): ?>
      <article class="editorial-card">
        <span class="pill-tipo"><?= esc(ucfirst($g['tipo'])) ?></span>
        <h2><a href="/<?= esc($tipoPl) ?>/<?= esc($g['slug']) ?>"><?= esc($g['titulo']) ?></a></h2>
        <p><?= esc(truncarPalavras((string) $g['resumo_direto'], 170)) ?></p>
        <p class="small">Atualizado em <?= esc(date('d/m/Y', strtotime((string) ($g['atualizado_em'] ?: $g['criado_em'])))) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="guia-geo">
    <p>Novos conteúdos desta seção estão em revisão editorial. Enquanto isso, confira nossos <a href="/guias">Guias de Compra publicados</a> e as <a href="/ofertas">Ofertas do Dia</a>.</p>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
