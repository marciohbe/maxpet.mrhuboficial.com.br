<?php
$robotsMeta = 'noindex, follow';
include __DIR__ . '/header.php';
?>
<h1>Busca: <?= esc($q) ?></h1>
<?php if ($q === ''): ?>
  <p>Digite um termo na busca acima — ex.: ração gato, cama cachorro, arranhador.</p>
<?php else: ?>
  <div class="grid">
    <?php foreach ($produtos as $p) { include __DIR__ . '/card.php'; } ?>
    <?php if (empty($produtos)): ?><p>Nenhum resultado para “<?= esc($q) ?>”. Tente outro termo pet.</p><?php endif; ?>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/footer.php'; ?>
