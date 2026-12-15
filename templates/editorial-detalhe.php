<?php include __DIR__ . '/header.php'; ?>
<?php
jsonLd(breadcrumbLd([
    ['name' => 'Home', 'url' => SITE_URL . '/'],
    ['name' => ucfirst($tipoPl), 'url' => SITE_URL . '/' . $tipoPl],
    ['name' => $ed['titulo'], 'url' => $canonical],
]));
jsonLd(articleLd($ed, $canonical));

$tabela = json_decode((string) ($ed['tabela_comparativa_json'] ?? ''), true);
$faq = json_decode((string) ($ed['faq_json'] ?? '[]'), true) ?: [];
if (!empty($faq)) {
    jsonLd([
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn($f) => [
            '@type' => 'Question',
            'name' => (string) $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => (string) $f['a']],
        ], $faq),
    ]);
}
$fontes = json_decode((string) ($ed['fontes_json'] ?? '[]'), true) ?: [];
$pubFmt = !empty($ed['publicado_em']) ? date('d/m/Y', strtotime((string) $ed['publicado_em'])) : date('d/m/Y');
$updFmt = !empty($ed['atualizado_em']) ? date('d/m/Y', strtotime((string) $ed['atualizado_em'])) : $pubFmt;
?>
<nav class="breadcrumb" aria-label="Você está aqui">
  <a href="/">Home</a> / <a href="/<?= esc($tipoPl) ?>"><?= esc(ucfirst($tipoPl)) ?></a> / <?= esc($ed['titulo']) ?>
</nav>

<article class="editorial-article" data-editorial-id="<?= (int) $ed['id'] ?>" data-editorial-type="<?= esc($ed['tipo']) ?>">
  <header class="article-head">
    <span class="pill-tipo"><?= esc(ucfirst($ed['tipo'])) ?></span>
    <h1><?= esc($ed['titulo']) ?></h1>
    <p class="article-meta">
      Por <strong><?= esc($ed['autor_nome']) ?></strong> (<?= esc($ed['autor_cargo']) ?>)
      · Publicado em <time datetime="<?= esc(date('Y-m-d', strtotime((string) ($ed['publicado_em'] ?: 'now')))) ?>"><?= esc($pubFmt) ?></time>
      · Atualizado em <time datetime="<?= esc(date('Y-m-d', strtotime((string) ($ed['atualizado_em'] ?: 'now')))) ?>"><?= esc($updFmt) ?></time>
    </p>
    <p class="affiliate-notice">Transparência: este guia contém links de afiliado para a Shopee. Podemos receber comissão sem custo adicional para você.</p>
  </header>

  <section class="resumo-geo" aria-label="Resposta direta">
    <h2>Resposta direta e resumo objetivo</h2>
    <p><?= esc($ed['resumo_direto']) ?></p>
  </section>

  <div class="article-body">
    <?= $ed['conteudo_html'] ?>
  </div>

  <?php if (!empty($tabela['colunas']) && !empty($tabela['linhas'])): ?>
  <section aria-labelledby="titulo-tabela-comp">
    <h2 id="titulo-tabela-comp">Tabela comparativa</h2>
    <div class="table-wrap">
      <table class="price-history">
        <thead>
          <tr><?php foreach ($tabela['colunas'] as $col): ?><th><?= esc((string) $col) ?></th><?php endforeach; ?></tr>
        </thead>
        <tbody>
          <?php foreach ($tabela['linhas'] as $linha): ?>
            <tr><?php foreach ($linha as $cel): ?><td><?= esc((string) $cel) ?></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <?php endif; ?>

  <?php if (!empty($produtosRel)): ?>
  <section aria-labelledby="titulo-ofertas-rel">
    <div class="section-head">
      <h2 id="titulo-ofertas-rel">Ofertas relacionadas na Shopee</h2>
      <a href="/ofertas">Ver todas</a>
    </div>
    <p class="section-sub">Produtos ativos e monitorados ligados a este tema. Links de afiliado Shopee.</p>
    <div class="grid" data-view-list="editorial_<?= esc($ed['slug']) ?>">
      <?php foreach ($produtosRel as $p) { include __DIR__ . '/card.php'; } ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if (!empty($faq)): ?>
  <section class="guia-geo" aria-labelledby="titulo-faq-art">
    <h2 id="titulo-faq-art">Perguntas frequentes</h2>
    <?php foreach ($faq as $f): ?>
      <details><summary><?= esc($f['q']) ?></summary><p><?= esc($f['a']) ?></p></details>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if (!empty($fontes)): ?>
  <section class="sources-box" aria-labelledby="titulo-fontes">
    <h2 id="titulo-fontes">Fontes e referências</h2>
    <ul>
      <?php foreach ($fontes as $fn): ?><li><?= esc((string) $fn) ?></li><?php endforeach; ?>
    </ul>
    <p class="small">Aviso: este conteúdo tem caráter informativo para compra de acessórios e itens de rotina. Questões clínicas e nutricionais específicas devem ser avaliadas por um médico-veterinário.</p>
  </section>
  <?php endif; ?>
</article>

<?php include __DIR__ . '/footer.php'; ?>
