<?php include __DIR__ . '/header.php'; ?>
<?php
jsonLd(websiteLd());
jsonLd(organizationLd());
if (!empty($destaques)) {
    jsonLd(itemListLd('Ofertas Pet em Destaque no MaxPet', SITE_URL . '/', $destaques));
}
$petAtual = $_GET['pet'] ?? '';
$iconesCategoria = [
  'alimentacao-e-petiscos' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 12h16a8 8 0 01-16 0z"/><path d="M9 8c0-2 2-3 3-3"/></svg>',
  'higiene-e-cuidados' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3s6 6.5 6 11a6 6 0 01-12 0c0-4.5 6-11 6-11z"/></svg>',
  'saude-e-bem-estar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-4.5-9.5-9C.9 8.5 2.5 5 6 5c2 0 3.5 1 4.5 2.5l1.5 2 1.5-2C14.5 6 16 5 18 5c3.5 0 5.1 3.5 3.5 7-2.5 4.5-9.5 9-9.5 9z"/></svg>',
  'camas-e-passeio' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 18v-6a2 2 0 012-2h14a2 2 0 012 2v6"/><path d="M3 18h18v2H3zM6 10V7a2 2 0 012-2h8a2 2 0 012 2v3"/></svg>',
  'brinquedos-pet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3c3 3 3 15 0 18M3 12h18"/></svg>',
  'roupas-e-acessorios-pet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 4l4 2h4l4-2 3 5-3 2v9H6v-9L3 9l3-5z"/></svg>',
  'transporte-e-viagem-pet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2M7 12h10M7 16h10"/></svg>',
  'tecnologia-pet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="4" width="16" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>',
  'banho-e-tosa-profissional' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4L8.12 15.88M14.47 14.48L20 20M8.12 8.12L12 12"/></svg>',
  'aves-e-passaros' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 7h.01M3.4 18H12a8 8 0 008-8V7a4 4 0 00-7.28-2.3L2 20"/><path d="M20 7l2 .5-2 .5"/></svg>',
  'aquarismo-e-peixes' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6-10-6-10-6z"/><path d="M2 12l-1-3v6l1-3z"/><circle cx="16" cy="11" r="1"/></svg>',
  'roedores-e-pequenos-animais' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="13" r="7"/><circle cx="8" cy="7" r="2"/><circle cx="16" cy="7" r="2"/><path d="M11 14h2"/></svg>',
];
?>

<section class="hero" data-view-list="home_destaques">
  <div class="container">
    <span class="hero-eyebrow">Mais carinho. Mais economia.</span>
    <h1>Ofertas e Produtos Pet para Cuidar do Seu Melhor Amigo</h1>
    <p class="lead">Compare ofertas pet na Shopee Brasil com preços monitorados diariamente, avaliação mínima de 4,5 e guias práticos para cachorros, gatos, aves, aquarismo e roedores.</p>
    <div class="filters" role="group" aria-label="Explorar por animal ou seção">
      <a class="chip" href="/cachorros">Cachorros</a>
      <a class="chip" href="/gatos">Gatos</a>
      <a class="chip" href="/roupas-e-acessorios">Roupas</a>
      <a class="chip" href="/transporte-e-viagem">Transporte</a>
      <a class="chip" href="/tecnologia-pet">Tecnologia Pet</a>
      <a class="chip" href="/banho-e-tosa">Banho e Tosa</a>
      <a class="chip" href="/higiene-e-cuidados">Higiene</a>
      <a class="chip" href="/saude-e-bem-estar">Saúde</a>
      <a class="chip" href="/aves">Aves</a>
      <a class="chip" href="/aquarismo">Aquarismo</a>
      <a class="chip" href="/roedores">Roedores</a>
    </div>
    <div class="hero-stats">
      <div><strong><?= number_format((int) ($totalOfertasAtivas ?? 5000), 0, ',', '.') ?>+</strong><span>ofertas ativas monitoradas</span></div>
      <div><strong>4,5+</strong><span>avaliação mínima verificada</span></div>
      <div><strong>Diário</strong><span>atualização de preços</span></div>
    </div>
  </div>
</section>

<section aria-labelledby="titulo-destaques">
  <div class="section-head">
    <h2 id="titulo-destaques">Ofertas pet em destaque</h2>
    <a href="/ofertas">Ver todas as ofertas</a>
  </div>
  <p class="section-sub">Seleção com ótimo equilíbrio entre desconto real, avaliações e relevância.</p>
  <div class="grid">
    <?php foreach ($destaques as $p) { include __DIR__ . '/card.php'; } ?>
  </div>
</section>

<section aria-labelledby="titulo-caes">
  <div class="section-head">
    <h2 id="titulo-caes">Produtos para cachorros</h2>
    <a href="/cachorros">Ver tudo para cachorros</a>
  </div>
  <p class="section-sub">Camas, peitorais, coleiras, tapetes higiênicos, rações e brinquedos.</p>
  <div class="grid">
    <?php foreach ($caesDestaque as $p) { include __DIR__ . '/card.php'; } ?>
  </div>
</section>

<section aria-labelledby="titulo-gatos">
  <div class="section-head">
    <h2 id="titulo-gatos">Produtos para gatos</h2>
    <a href="/gatos">Ver tudo para gatos</a>
  </div>
  <p class="section-sub">Areias higiênicas, arranhadores, fontes de água, sachês e brinquedos interativos.</p>
  <div class="grid">
    <?php foreach ($gatosDestaque as $p) { include __DIR__ . '/card.php'; } ?>
  </div>
</section>

<section aria-labelledby="titulo-faixas" class="price-bands">
  <div class="section-head">
    <h2 id="titulo-faixas">Produtos selecionados por faixa de preço</h2>
    <a href="/achadinhos">Explorar achadinhos</a>
  </div>
  <div class="filters">
    <a class="chip" href="/ofertas/ate-50">Produtos pet até R$ 50</a>
    <a class="chip" href="/ofertas/ate-100">Produtos pet até R$ 100</a>
    <a class="chip" href="/ofertas/ate-200">Produtos pet até R$ 200</a>
    <a class="chip" href="/mais-vendidos">Mais vendidos na Shopee</a>
  </div>
  <?php if (!empty($subcatsDestaque)): ?>
  <div class="filters" aria-label="Subcategorias populares">
    <?php foreach ($subcatsDestaque as $sd): ?>
      <?php if (in_array($sd['slug'], ['cachorros', 'gatos'], true)) continue; ?>
      <a class="chip" href="<?= esc($sd['url_path']) ?>"><?= esc(($sd['parent_slug'] ? ucfirst($sd['parent_slug']) . ': ' : '') . $sd['nome']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<section aria-labelledby="titulo-achadinhos">
  <div class="section-head">
    <h2 id="titulo-achadinhos">Achadinhos pet da Shopee</h2>
    <a href="/achadinhos">Ver mais achadinhos</a>
  </div>
  <p class="section-sub">Acessórios pet baratos e úteis até R$ 60 com avaliação 4,5+.</p>
  <div class="grid">
    <?php foreach ($achadinhos as $p) { include __DIR__ . '/card.php'; } ?>
  </div>
</section>

<section aria-labelledby="titulo-mais-vendidos">
  <div class="section-head">
    <h2 id="titulo-mais-vendidos">Produtos pet mais vendidos</h2>
    <a href="/mais-vendidos">Ver ranking completo</a>
  </div>
  <div class="grid">
    <?php foreach ($maisVendidos as $p) { include __DIR__ . '/card.php'; } ?>
  </div>
</section>

<section aria-labelledby="titulo-novidades">
  <div class="section-head">
    <h2 id="titulo-novidades">Novidades monitoradas</h2>
    <a href="/categoria/alimentacao-e-petiscos">Explorar catálogo</a>
  </div>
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
      <li><a href="/categoria/<?= esc($c['slug']) ?>"><span class="cat-icon" aria-hidden="true"><?= $iconesCategoria[$c['slug']] ?? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/></svg>' ?></span><strong><?= esc($c['nome']) ?></strong><span><?= esc(truncarPalavras($c['descricao_seo'], 90)) ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</section>

<?php if (!empty($guiasHome)): ?>
<section aria-labelledby="titulo-guias">
  <div class="section-head">
    <h2 id="titulo-guias">Guias de compra e comparativos</h2>
    <a href="/guias">Ver todos os guias</a>
  </div>
  <p class="section-sub">Orientações objetivas para ajudar você a escolher produtos seguros e econômicos.</p>
  <div class="editorial-grid">
    <?php foreach ($guiasHome as $g):
      $baseTipo = $g['tipo'] === 'comparativo' ? 'comparativos' : ($g['tipo'] === 'artigo' ? 'artigos' : 'guias');
    ?>
      <article class="editorial-card">
        <span class="pill-tipo"><?= esc(ucfirst($g['tipo'])) ?></span>
        <h3><a href="/<?= $baseTipo ?>/<?= esc($g['slug']) ?>"><?= esc($g['titulo']) ?></a></h3>
        <p><?= esc(truncarPalavras((string) $g['resumo_direto'], 140)) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="guia-geo" aria-labelledby="titulo-faq-home">
  <h2 id="titulo-faq-home">Perguntas frequentes sobre o MaxPet</h2>
  <details>
    <summary>O MaxPet vende os produtos diretamente?</summary>
    <p>Não. O MaxPet pesquisa, organiza e monitora ofertas pet na Shopee Brasil. Ao clicar em “Ver Oferta na Shopee”, você conclui a compra no ambiente oficial da Shopee.</p>
  </details>
  <details>
    <summary>Como funciona a seleção das ofertas pet?</summary>
    <p>Priorizamos anúncios com avaliação mínima de 4,5 estrelas, histórico real de vendas, filtros contra produtos fora do nicho e monitoramento periódico de preços.</p>
  </details>
  <details>
    <summary>Há algum custo extra ao comprar pelos links do portal?</summary>
    <p>Não. O preço é definido pelo vendedor na Shopee. O MaxPet pode receber uma comissão de afiliado sem qualquer acréscimo para você.</p>
  </details>
</section>

<?php include __DIR__ . '/footer.php'; ?>
