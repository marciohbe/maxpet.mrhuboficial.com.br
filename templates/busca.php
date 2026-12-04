<?php
$robotsMeta = 'noindex, follow';
include __DIR__ . '/header.php';
$populares = ['ração cachorro', 'areia biodegradável para gatos', 'arranhador para gatos', 'tapete higiênico', 'fonte de água para gatos', 'cama para cachorro', 'peitoral antipuxão'];
?>
<h1>Busca: <?= $q !== '' ? esc($q) : 'Encontre ofertas pet' ?></h1>

<form class="filters-bar" method="get" action="/busca">
  <label>Termo <input type="search" name="q" value="<?= esc($q) ?>" placeholder="Ex.: ração gato, areia, cama..."></label>
  <label>Categoria
    <select name="cat">
      <option value="">Todas</option>
      <?php foreach ($categorias as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= ($catFiltro === (int) $c['id']) ? 'selected' : '' ?>><?= esc($c['nome']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Preço máx. <input type="number" name="preco_max" min="0" step="0.01" value="<?= esc($_GET['preco_max'] ?? '') ?>"></label>
  <label>Ordenar
    <select name="ordem">
      <option value="relevancia" <?= $ordemFiltro === 'relevancia' ? 'selected' : '' ?>>Relevância</option>
      <option value="desconto" <?= $ordemFiltro === 'desconto' ? 'selected' : '' ?>>Maior desconto</option>
      <option value="preco-asc" <?= $ordemFiltro === 'preco-asc' ? 'selected' : '' ?>>Menor preço</option>
      <option value="vendas" <?= $ordemFiltro === 'vendas' ? 'selected' : '' ?>>Mais vendidos</option>
    </select>
  </label>
  <button type="submit">Buscar</button>
</form>

<div class="search-helpers">
  <div>
    <strong>Pesquisas populares:</strong>
    <?php foreach ($populares as $pop): ?>
      <a class="chip" href="/busca?q=<?= urlencode($pop) ?>"><?= esc($pop) ?></a>
    <?php endforeach; ?>
  </div>
  <div id="recent-searches" class="recent-searches" hidden>
    <strong>Suas buscas recentes:</strong>
    <div id="recent-searches-list" class="filters"></div>
  </div>
</div>

<?php if ($q === ''): ?>
  <p>Digite um termo acima para pesquisar ofertas verificadas por nome, marca, sinônimo ou categoria.</p>
<?php else: ?>
  <?php if (!empty($buscaRes['corrigido_de'])): ?>
    <p class="notice-box">Não encontramos resultados exatos para “<?= esc($buscaRes['corrigido_de']) ?>”. Mostrando resultados para <strong><?= esc($buscaRes['sugestao']) ?></strong>:</p>
  <?php endif; ?>

  <p class="results-count" data-search-term="<?= esc($q) ?>" data-search-count="<?= (int) $buscaRes['total'] ?>"><?= number_format((int) $buscaRes['total'], 0, ',', '.') ?> resultados encontrados</p>

  <div class="grid" data-view-list="busca">
    <?php foreach ($produtos as $p) { include __DIR__ . '/card.php'; } ?>
  </div>

  <?php if (empty($produtos)): ?>
    <div class="guia-geo">
      <h2>Nenhum resultado para “<?= esc($q) ?>”</h2>
      <p>Tente termos como <strong>ração cachorro</strong>, <strong>areia higiênica</strong>, <strong>arranhador</strong> ou navegue pelas seções principais:</p>
      <div class="filters">
        <a class="chip" href="/cachorros">Produtos para Cachorros</a>
        <a class="chip" href="/gatos">Produtos para Gatos</a>
        <a class="chip" href="/ofertas">Ofertas do Dia</a>
        <a class="chip" href="/guias">Guias de Compra</a>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
