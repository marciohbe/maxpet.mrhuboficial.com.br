<?php include __DIR__ . '/header.php'; ?>
<?php jsonLd(websiteLd()); ?>
<?php jsonLd(organizationLd()); ?>
<?php
$petAtual = $_GET['pet'] ?? '';
$iconesCategoria = [
  'alimentacao-e-petiscos' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 12h16a8 8 0 01-16 0z"/><path d="M9 8c0-2 2-3 3-3"/></svg>',
  'higiene-e-cuidados' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3s6 6.5 6 11a6 6 0 01-12 0c0-4.5 6-11 6-11z"/></svg>',
  'saude-e-bem-estar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-4.5-9.5-9C.9 8.5 2.5 5 6 5c2 0 3.5 1 4.5 2.5l1.5 2 1.5-2C14.5 6 16 5 18 5c3.5 0 5.1 3.5 3.5 7-2.5 4.5-9.5 9-9.5 9z"/></svg>',
  'camas-e-passeio' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 18v-6a2 2 0 012-2h14a2 2 0 012 2v6"/><path d="M3 18h18v2H3zM6 10V7a2 2 0 012-2h8a2 2 0 012 2v3"/></svg>',
  'brinquedos-pet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3c3 3 3 15 0 18M3 12h18"/></svg>',
];
?>

<section class="hero">
  <div class="container">
    <span class="hero-eyebrow">Ofertas verificadas na Shopee Brasil</span>
    <h1>Ofertas pet na Shopee Brasil com desconto e preço verificado</h1>
    <p class="lead">Ração, petiscos, higiene, saúde, camas e brinquedos para cães e gatos — curadoria diária, avaliação mínima de 4,5 e preço monitorado todos os dias. Confira antes que esgote.</p>
    <div class="filters" role="group" aria-label="Filtrar por tipo de pet">
      <a class="chip" href="/"<?= $petAtual === '' ? ' aria-current="true"' : '' ?>>Todos</a>
      <a class="chip" href="/?pet=cao"<?= $petAtual === 'cao' ? ' aria-current="true"' : '' ?>>Cães</a>
      <a class="chip" href="/?pet=gato"<?= $petAtual === 'gato' ? ' aria-current="true"' : '' ?>>Gatos</a>
    </div>
    <div class="hero-stats">
      <div><strong>4,5+</strong><span>avaliação mínima</span></div>
      <div><strong>5</strong><span>categorias pet</span></div>
      <div><strong>Diário</strong><span>preço verificado</span></div>
    </div>
  </div>
</section>

<section aria-labelledby="titulo-descontos">
  <div class="section-head">
    <h2 id="titulo-descontos">Maiores descontos</h2>
    <a href="/categoria/alimentacao-e-petiscos">Ver todas as ofertas</a>
  </div>
  <p class="section-sub">Os maiores descontos reais de hoje, com avaliação 4,5 ou mais.</p>
  <div class="grid">
    <?php foreach ($destaques as $p) { include __DIR__ . '/card.php'; } ?>
    <?php if (empty($destaques)): ?><p>Nenhuma oferta ativa ainda. O cron diário vai preencher o portal.</p><?php endif; ?>
  </div>
</section>

<section aria-labelledby="titulo-recentes">
  <div class="section-head">
    <h2 id="titulo-recentes">Recentes</h2>
  </div>
  <p class="section-sub">As ofertas mais novas da curadoria.</p>
  <div class="grid">
    <?php foreach ($recentes as $p) { include __DIR__ . '/card.php'; } ?>
  </div>
</section>

<section class="cats" aria-labelledby="titulo-categorias">
  <div class="section-head">
    <h2 id="titulo-categorias">Comprar por categoria</h2>
  </div>
  <ul>
    <?php foreach ($categorias as $c): ?>
      <li><a href="/categoria/<?= esc($c['slug']) ?>"><span class="cat-icon" aria-hidden="true"><?= $iconesCategoria[$c['slug']] ?? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/></svg>' ?></span><strong><?= esc($c['nome']) ?></strong><span><?= esc($c['descricao_seo']) ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</section>

<?php include __DIR__ . '/footer.php'; ?>
