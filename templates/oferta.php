<?php include __DIR__ . '/header.php'; ?>
<?php
$crumbs = [
    ['name' => 'Home', 'url' => SITE_URL . '/'],
    ['name' => $p['categoria_nome'], 'url' => SITE_URL . '/categoria/' . $p['categoria_slug']],
];
if (!empty($subInfo)) {
    $crumbs[] = ['name' => $subInfo['nome'], 'url' => SITE_URL . $subInfo['url_path']];
}
$crumbs[] = ['name' => $p['titulo'], 'url' => $canonical];
jsonLd(breadcrumbLd($crumbs));
jsonLd(productLd($p));

$menor = $historico ? min(array_column($historico, 'preco')) : (float) $p['preco_atual'];
$maior = $historico ? max(array_column($historico, 'preco')) : (float) $p['preco_atual'];
$attrs = is_string($p['atributos_json'] ?? null)
    ? (json_decode($p['atributos_json'], true) ?: [])
    : (array) ($p['atributos_json'] ?? []);
?>
<nav class="breadcrumb" aria-label="Você está aqui">
  <a href="/">Home</a> /
  <a href="/categoria/<?= esc($p['categoria_slug']) ?>"><?= esc($p['categoria_nome']) ?></a>
  <?php if (!empty($subInfo)): ?>
    / <a href="<?= esc($subInfo['url_path']) ?>"><?= esc($subInfo['nome']) ?></a>
  <?php endif; ?>
  / <?= esc(truncarPalavras($p['titulo'], 55)) ?>
</nav>

<article class="oferta" data-view-item="<?= (int) $p['id'] ?>" data-item-name="<?= esc($p['titulo']) ?>" data-item-category="<?= esc($p['categoria_nome']) ?>" data-item-price="<?= (float) $p['preco_atual'] ?>" data-item-extra="<?= !empty($p['comissao_extra']) ? '1' : '0' ?>">
  <div class="oferta-img">
    <?php if (!empty($p['imagem_url'])): ?>
      <img src="<?= esc($p['imagem_url']) ?>" alt="<?= esc($p['titulo']) ?>" width="500" height="500" fetchpriority="high" decoding="async">
    <?php endif; ?>
  </div>
  <div class="oferta-info">
    <h1><?= esc($p['titulo']) ?></h1>
    <p class="meta">
      <span class="star"><svg class="icon-sm" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.2 5.9 20.6l1.4-6.8L2.2 9.1l6.9-.8z"/></svg><?= number_format((float) $p['avaliacao'], 1, ',', '.') ?></span>
      · <?= number_format((int) $p['vendas'], 0, ',', '.') ?> vendas
      · Loja: <?php if (!empty($p['loja_slug'])): ?><a href="/loja/<?= esc($p['loja_slug']) ?>"><?= esc($p['loja_nome']) ?></a><?php else: ?><?= esc($p['loja_nome'] ?? 'Shopee') ?><?php endif; ?>
    </p>
    <div class="buy-box">
      <p class="price-big">
        <?php if (!empty($p['preco_original']) && $p['preco_original'] > $p['preco_atual']): ?>
          <s><?= formatarPreco((float) $p['preco_original']) ?></s>
        <?php endif; ?>
        <strong><?= formatarPreco((float) $p['preco_atual']) ?></strong>
        <?php if (!empty($p['desconto_percentual'])): ?><span class="badge badge-inline">-<?= (int) $p['desconto_percentual'] ?>%</span><?php endif; ?>
      </p>
      <a class="btn btn-cta"
         href="<?= esc($p['link_afiliado']) ?>"
         target="_blank"
         rel="sponsored noopener noreferrer"
         data-affiliate-click="<?= (int) $p['id'] ?>"
         data-cat-id="<?= (int) $p['categoria_id'] ?>"
         data-price="<?= (float) $p['preco_atual'] ?>"
         data-extra="<?= !empty($p['comissao_extra']) ? '1' : '0' ?>">Ver Oferta na Shopee</a>
      <ul class="trust-list">
        <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>Preço verificado em <?= esc(date('d/m/Y', strtotime((string) ($p['ultima_verificacao'] ?: $p['atualizado_em'])))) ?> — confirme o valor final na Shopee.</li>
        <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>Compra finalizada na Shopee, com a proteção ao comprador da plataforma.</li>
        <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-4.5-9.5-9C.9 8.5 2.5 5 6 5c2 0 3.5 1 4.5 2.5l1.5 2 1.5-2C14.5 6 16 5 18 5c3.5 0 5.1 3.5 3.5 7-2.5 4.5-9.5 9-9.5 9z"/></svg>Link de afiliado: podemos receber comissão, sem custo extra para você.</li>
      </ul>
    </div>

    <section class="resumo-geo" aria-label="Resumo Objetivo da Oferta">
      <h2>Resumo Objetivo da Oferta</h2>
      <ul>
        <?php foreach (explode("\n", (string) $p['resumo_geo']) as $linha): if (trim($linha) === '') continue; ?>
          <li><?= esc($linha) ?></li>
        <?php endforeach; ?>
        <?php if (!empty($guiaOferta['unit_price_text'])): ?>
          <li><?= esc($guiaOferta['unit_price_text']) ?></li>
        <?php endif; ?>
        <li>Menor preço monitorado: <?= formatarPreco($menor) ?> · Maior: <?= formatarPreco($maior) ?>.</li>
        <li>Categoria: <?= esc($p['categoria_nome']) ?> · Indicado para: <?= esc(tipoPetLabel((string) $p['tipo_pet'])) ?>.</li>
      </ul>
    </section>
  </div>
</article>

<?php if (!empty($guiaOferta['checklist'])): ?>
<section class="guia-geo" aria-labelledby="titulo-criterios-oferta">
  <h2 id="titulo-criterios-oferta">O que verificar antes de comprar</h2>
  <ul>
    <?php foreach ($guiaOferta['checklist'] as $chk): ?>
      <li><?= esc($chk) ?></li>
    <?php endforeach; ?>
  </ul>
  <p class="small">
    Veja mais opções em <a href="/categoria/<?= esc($p['categoria_slug']) ?>"><?= esc($p['categoria_nome']) ?></a><?php if (!empty($subInfo)): ?> ou em <a href="<?= esc($subInfo['url_path']) ?>"><?= esc($subInfo['nome']) ?></a><?php endif; ?>.
  </p>
</section>
<?php endif; ?>

<?php if (!empty($guiaOferta['faq'])): ?>
<section class="guia-geo" aria-labelledby="titulo-faq-oferta">
  <h2 id="titulo-faq-oferta">Dúvidas frequentes sobre esta oferta</h2>
  <?php foreach ($guiaOferta['faq'] as $f): ?>
    <details><summary><?= esc($f['q']) ?></summary><p><?= esc($f['a']) ?></p></details>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section aria-labelledby="titulo-atributos">
  <h2 id="titulo-atributos">Informações e Especificações do Produto</h2>
  <div class="table-wrap">
    <table class="price-history">
      <tbody>
        <tr><th>Marketplace</th><td>Shopee Brasil</td></tr>
        <tr><th>Vendedor</th><td><?= esc($p['loja_nome'] ?? 'Shopee') ?></td></tr>
        <?php if (!empty($p['marca'])): ?><tr><th>Marca identificada</th><td><?= esc($p['marca']) ?></td></tr><?php endif; ?>
        <?php if (!empty($attrs['capacidade_peso'])): ?><tr><th>Capacidade / Peso</th><td><?= esc((string) $attrs['capacidade_peso']) ?></td></tr><?php endif; ?>
        <?php if (!empty($attrs['quantidade'])): ?><tr><th>Quantidade na embalagem</th><td><?= (int) $attrs['quantidade'] ?> unidades</td></tr><?php endif; ?>
        <?php if (!empty($attrs['material'])): ?><tr><th>Material</th><td><?= esc((string) $attrs['material']) ?></td></tr><?php endif; ?>
        <?php if (!empty($attrs['indicacao'])): ?><tr><th>Indicação / Porte</th><td><?= esc((string) $attrs['indicacao']) ?></td></tr><?php endif; ?>
        <tr><th>Animal indicado</th><td><?= esc(tipoPetLabel((string) $p['tipo_pet'])) ?></td></tr>
        <tr><th>Última verificação</th><td><?= esc(date('d/m/Y H:i', strtotime((string) ($p['ultima_verificacao'] ?: $p['atualizado_em'])))) ?></td></tr>
      </tbody>
    </table>
  </div>
</section>

<section aria-labelledby="titulo-historico">
  <h2 id="titulo-historico">Histórico de preços</h2>
  <?php if (count($historico) > 1): ?>
    <div class="table-wrap">
      <table class="price-history">
        <thead><tr><th>Data</th><th>Preço</th></tr></thead>
        <tbody>
          <?php foreach ($historico as $h): ?>
            <tr><td><?= esc(date('d/m/Y', strtotime((string) $h['coletado_em']))) ?></td><td><?= formatarPreco((float) $h['preco']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p>Menor: <?= formatarPreco($menor) ?> · Atual: <?= formatarPreco((float) $p['preco_atual']) ?> · Maior: <?= formatarPreco($maior) ?></p>
  <?php else: ?>
    <p>Preço atual: <?= formatarPreco((float) $p['preco_atual']) ?>. O histórico cresce a cada verificação diária.</p>
  <?php endif; ?>
</section>

<?php if (!empty($conteudosRel)): ?>
<section class="guia-geo" aria-labelledby="titulo-guias-oferta">
  <h2 id="titulo-guias-oferta">Guias relacionados para ajudar na escolha</h2>
  <ul class="rel-links">
    <?php foreach ($conteudosRel as $cr):
      $baseTipo = $cr['tipo'] === 'comparativo' ? 'comparativos' : ($cr['tipo'] === 'artigo' ? 'artigos' : 'guias');
    ?>
      <li><a href="/<?= $baseTipo ?>/<?= esc($cr['slug']) ?>"><?= esc($cr['titulo']) ?></a></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section aria-labelledby="titulo-relacionados">
  <div class="section-head">
    <h2 id="titulo-relacionados">Ofertas relacionadas</h2>
  </div>
  <div class="grid">
    <?php foreach ($relacionados as $p) { include __DIR__ . '/card.php'; } ?>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
