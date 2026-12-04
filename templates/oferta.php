<?php include __DIR__ . '/header.php'; ?>
<?php
jsonLd(breadcrumbLd([
    ['name' => 'Home', 'url' => SITE_URL . '/'],
    ['name' => $p['categoria_nome'], 'url' => SITE_URL . '/categoria/' . $p['categoria_slug']],
    ['name' => $p['titulo'], 'url' => $canonical],
]));
jsonLd(productLd($p));
$menor = $historico ? min(array_column($historico, 'preco')) : (float) $p['preco_atual'];
$maior = $historico ? max(array_column($historico, 'preco')) : (float) $p['preco_atual'];
?>
<nav class="breadcrumb"><a href="/">Home</a> / <a href="/categoria/<?= esc($p['categoria_slug']) ?>"><?= esc($p['categoria_nome']) ?></a> / <?= esc($p['titulo']) ?></nav>

<article class="oferta">
  <div class="oferta-img">
    <?php if (!empty($p['imagem_url'])): ?>
      <img src="<?= esc($p['imagem_url']) ?>" alt="<?= esc($p['titulo']) ?>" width="500" height="500" fetchpriority="high">
    <?php endif; ?>
  </div>
  <div class="oferta-info">
    <h1><?= esc($p['titulo']) ?></h1>
    <p class="meta">⭐ <?= number_format((float) $p['avaliacao'], 1, ',', '.') ?> · <?= number_format((int) $p['vendas'], 0, ',', '.') ?> vendas · Loja: <?php if (!empty($p['loja_slug'])): ?><a href="/loja/<?= esc($p['loja_slug']) ?>"><?= esc($p['loja_nome']) ?></a><?php else: ?><?= esc($p['loja_nome'] ?? 'Shopee') ?><?php endif; ?></p>
    <p class="price-big">
      <?php if (!empty($p['preco_original']) && $p['preco_original'] > $p['preco_atual']): ?>
        <s><?= formatarPreco((float) $p['preco_original']) ?></s>
      <?php endif; ?>
      <strong><?= formatarPreco((float) $p['preco_atual']) ?></strong>
      <?php if (!empty($p['desconto_percentual'])): ?><span class="badge">-<?= (int) $p['desconto_percentual'] ?>%</span><?php endif; ?>
    </p>
    <a class="btn btn-cta" href="<?= esc($p['link_afiliado']) ?>" target="_blank" rel="sponsored noopener noreferrer">Ver Oferta na Shopee</a>
    <p class="affiliate-notice">Link de afiliado: podemos receber comissão, sem custo extra para você. Preço verificado em <?= esc(date('d/m/Y', strtotime((string) ($p['ultima_verificacao'] ?: $p['atualizado_em'])))) ?> — confirme o valor final na Shopee.</p>

    <section class="resumo-geo" aria-label="Resumo Objetivo da Oferta">
      <h2>Resumo Objetivo da Oferta</h2>
      <ul>
        <?php foreach (explode("\n", (string) $p['resumo_geo']) as $linha): if (trim($linha) === '') continue; ?>
          <li><?= esc($linha) ?></li>
        <?php endforeach; ?>
        <li>Menor preço monitorado: <?= formatarPreco($menor) ?> · Maior: <?= formatarPreco($maior) ?>.</li>
        <li>Categoria: <?= esc($p['categoria_nome']) ?> · Indicado para: <?= esc(tipoPetLabel($p['tipo_pet'])) ?>.</li>
      </ul>
    </section>
  </div>
</article>

<section>
  <h2>Histórico de preços</h2>
  <?php if (count($historico) > 1): ?>
    <table class="price-history">
      <thead><tr><th>Data</th><th>Preço</th></tr></thead>
      <tbody>
        <?php foreach ($historico as $h): ?>
          <tr><td><?= esc(date('d/m/Y', strtotime((string) $h['coletado_em']))) ?></td><td><?= formatarPreco((float) $h['preco']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p>Menor: <?= formatarPreco($menor) ?> · Atual: <?= formatarPreco((float) $p['preco_atual']) ?> · Maior: <?= formatarPreco($maior) ?></p>
  <?php else: ?>
    <p>Preço atual: <?= formatarPreco((float) $p['preco_atual']) ?>. O histórico cresce a cada verificação diária.</p>
  <?php endif; ?>
</section>

<?php if (!empty($p['especificacoes_json'])): ?>
<section>
  <h2>Especificações</h2>
  <pre><?= esc((string) $p['especificacoes_json']) ?></pre>
</section>
<?php endif; ?>

<section>
  <h2>Você também pode gostar</h2>
  <div class="grid">
    <?php foreach ($relacionados as $p) { include __DIR__ . '/card.php'; } ?>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
