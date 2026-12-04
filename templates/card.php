<?php
// templates/card.php — espera $p (produto)
$desconto = $p['desconto_percentual'] ?? null;
?>
<article class="card">
  <div class="card-media">
    <?php if (!empty($p['imagem_url'])): ?>
      <a href="/oferta/<?= esc($p['slug']) ?>" tabindex="-1" aria-hidden="true"><img src="<?= esc($p['imagem_url']) ?>" alt="" loading="lazy" width="300" height="300"></a>
    <?php endif; ?>
    <?php if ($desconto): ?><span class="badge">-<?= (int) $desconto ?>%</span><?php endif; ?>
  </div>
  <div class="card-body">
    <h3><a href="/oferta/<?= esc($p['slug']) ?>"><?= esc($p['titulo']) ?></a></h3>
    <p class="meta"><span class="star"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.2 5.9 20.6l1.4-6.8L2.2 9.1l6.9-.8z"/></svg><?= number_format((float) $p['avaliacao'], 1, ',', '.') ?></span> · <?= number_format((int) $p['vendas'], 0, ',', '.') ?> vendas</p>
    <p class="price">
      <?php if (!empty($p['preco_original']) && $p['preco_original'] > $p['preco_atual']): ?>
        <s><?= formatarPreco((float) $p['preco_original']) ?></s>
      <?php endif; ?>
      <strong><?= formatarPreco((float) $p['preco_atual']) ?></strong>
    </p>
    <a class="btn btn-secondary" href="/oferta/<?= esc($p['slug']) ?>">Ver oferta</a>
  </div>
</article>
