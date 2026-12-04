<?php include __DIR__ . '/header.php'; ?>
<h1>Ofertas pet da loja <?= esc($loja['nome']) ?></h1>
<p>Avaliação da loja: <?= $loja['avaliacao'] ? number_format((float) $loja['avaliacao'], 1, ',', '.') . ' de 5' : '—' ?></p>
<div class="grid">
  <?php foreach ($produtos as $p) { include __DIR__ . '/card.php'; } ?>
  <?php if (empty($produtos)): ?><p>Nenhuma oferta ativa desta loja no momento.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/footer.php'; ?>
