<?php include __DIR__ . '/header.php'; ?>
<h1>Como funciona o MaxPet</h1>
<ol>
  <li><strong>Busca na API oficial:</strong> todos os dias, o cron consulta a Shopee Affiliate Open API por palavras-chave pet, por categoria.</li>
  <li><strong>Filtro de qualidade:</strong> só entram produtos com avaliação ≥ 4,5, vendas &gt; 10 e desconto ou comissão válidos. Fora do nicho é descartado.</li>
  <li><strong>Preço monitorado:</strong> cada atualização registra o preço no histórico. Você vê menor, atual e maior preço.</li>
  <li><strong>Compra na Shopee:</strong> você clica em “Ver Oferta na Shopee” e conclui a compra lá, com segurança da Shopee.</li>
</ol>
<p>Produtos sem estoque ou sem verificação há mais de 15 dias saem do índice — sem erro 404, com redirecionamento para a categoria.</p>
<?php include __DIR__ . '/footer.php'; ?>
