<?php include __DIR__ . '/header.php'; ?>
<?php jsonLd(websiteLd()); ?>
<?php jsonLd(organizationLd()); ?>

<section class="hero">
  <h1>Ofertas pet na Shopee Brasil com desconto e preço verificado</h1>
  <p>Ração, petiscos, higiene, saúde, camas e brinquedos para cães e gatos — curadoria diária, avaliação mínima de 4,5 e preço monitorado todos os dias. Confira antes que esgote.</p>
  <div class="filters">
    <a class="chip" href="/">Todos</a>
    <a class="chip" href="/?pet=cao">🐶 Cães</a>
    <a class="chip" href="/?pet=gato">🐱 Gatos</a>
  </div>
</section>

<section>
  <h2>Maiores descontos</h2>
  <div class="grid">
    <?php foreach ($destaques as $p) { include __DIR__ . '/card.php'; } ?>
    <?php if (empty($destaques)): ?><p>Nenhuma oferta ativa ainda. O cron diário vai preencher o portal.</p><?php endif; ?>
  </div>
</section>

<section>
  <h2>Recentes</h2>
  <div class="grid">
    <?php foreach ($recentes as $p) { include __DIR__ . '/card.php'; } ?>
  </div>
</section>

<section class="cats">
  <h2>Comprar por categoria</h2>
  <ul>
    <?php foreach ($categorias as $c): ?>
      <li><a href="/categoria/<?= esc($c['slug']) ?>"><strong><?= esc($c['nome']) ?></strong><span><?= esc($c['descricao_seo']) ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</section>

<?php include __DIR__ . '/footer.php'; ?>
