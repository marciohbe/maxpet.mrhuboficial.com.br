<?php
// templates/card.php — espera $p (produto)
$desconto = $p['desconto_percentual'] ?? null;
?>
<article class="card">
  <a href="/oferta/<?= esc($p['slug']) ?>">
    <?php if (!empty($p['imagem_url'])): ?>
      <img src="<?= esc($p['imagem_url']) ?>" alt="<?= esc($p['titulo']) ?>" loading="lazy" width="300" height="300">
    <?php endif; ?>
    <?php if ($desconto): ?><span class="badge">-<?= (int) $desconto ?>%</span><?php endif; ?>
    <h3><?= esc($p['titulo']) ?></h3>
  </a>
  <p class="price">
    <?php if (!empty($p['preco_original']) && $p['preco_original'] > $p['preco_atual']): ?>
      <s><?= formatarPreco((float) $p['preco_original']) ?></s>
    <?php endif; ?>
    <strong><?= formatarPreco((float) $p['preco_atual']) ?></strong>
  </p>
  <p class="meta">⭐ <?= number_format((float) $p['avaliacao'], 1, ',', '.') ?> · <?= number_format((int) $p['vendas'], 0, ',', '.') ?> vendas</p>
  <a class="btn" href="/oferta/<?= esc($p['slug']) ?>">Ver oferta</a>
</article>
