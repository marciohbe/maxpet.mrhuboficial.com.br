<?php include __DIR__ . '/header.php'; ?>
<?php
$titulosInst = [
    'termos-de-uso' => 'Termos de Uso',
    'politica-editorial' => 'Política Editorial',
    'divulgacao-de-afiliados' => 'Divulgação de Afiliados',
    'contato' => 'Contato',
    'como-selecionamos-produtos' => 'Como Selecionamos Produtos',
    'como-atualizamos-precos' => 'Como Atualizamos Preços e Ofertas',
];
$h1Inst = $titulosInst[$paginaInst] ?? 'Institucional';
jsonLd(breadcrumbLd([
    ['name' => 'Home', 'url' => SITE_URL . '/'],
    ['name' => $h1Inst, 'url' => $canonical],
]));
?>
<nav class="breadcrumb" aria-label="Você está aqui"><a href="/">Home</a> / <?= esc($h1Inst) ?></nav>
<article class="guia-geo">
  <h1><?= esc($h1Inst) ?></h1>

  <?php if ($paginaInst === 'termos-de-uso'): ?>
    <p>O <strong>MaxPet</strong> atua como portal informativo e de curadoria de ofertas pet disponíveis na Shopee Brasil. Não vendemos, faturamos ou entregamos produtos diretamente.</p>
    <h2>1. Variação de preços e disponibilidade</h2>
    <p>Os valores exibidos são coletados via API oficial da Shopee e podem sofrer alterações a qualquer momento pelo vendedor ou pela plataforma. Confirme sempre o preço final, frete e prazo de entrega no checkout oficial da Shopee.</p>
    <h2>2. Isenção de orientação veterinária</h2>
    <p>Guias e comparativos publicados no MaxPet têm foco exclusivamente informativo sobre especificações de produtos e critérios de compra, não substituindo diagnóstico ou prescrição de médico-veterinário.</p>

  <?php elseif ($paginaInst === 'politica-editorial'): ?>
    <p>Nossa equipe produz guias de compra e comparativos para ajudar tutores a comparar materiais, dimensões, manutenção e custo-benefício antes da compra.</p>
    <h2>Independência e transparência</h2>
    <p>Embora o portal participe do Programa de Afiliados da Shopee, não publicamos recomendações enganosas, avaliações fictícias nem selos inexistentes. Vantagens e limitações de cada tipo de produto são apresentadas de forma equilibrada.</p>
    <h2>Atualização e correções</h2>
    <p>Cada guia exibe datas explícitas de publicação e atualização. Caso identifique informação desatualizada, entre em contato pelo e-mail <a href="mailto:<?= esc(SITE_EMAIL) ?>"><?= esc(SITE_EMAIL) ?></a>.</p>

  <?php elseif ($paginaInst === 'divulgacao-de-afiliados'): ?>
    <p>O MaxPet participa do <strong>Programa de Afiliados da Shopee Brasil</strong>. Isso significa que os links de saída para produtos na Shopee possuem rastreamento de afiliação (identificados com <code>rel="sponsored"</code>).</p>
    <p>Quando você clica em uma oferta e conclui uma compra qualificada na Shopee, o MaxPet pode receber uma comissão paga pela plataforma ou vendedor parceiro — <strong>sem nenhum custo adicional no preço que você paga</strong>.</p>
    <p>A existência de comissão extra pode ajudar no desempate entre ofertas igualmente relevantes dentro do catálogo, mas não altera o valor cobrado do consumidor nem representa desconto extra.</p>

  <?php elseif ($paginaInst === 'como-selecionamos-produtos'): ?>
    <p>A curadoria do MaxPet combina coleta automatizada via Shopee Affiliate Open API com filtros determinísticos de qualidade e relevância:</p>
    <ul>
      <li><strong>Avaliação mínima:</strong> apenas anúncios com nota igual ou superior a 4,5 de 5 estrelas.</li>
      <li><strong>Histórico mínimo de vendas:</strong> exigência de vendas reais comprovadas (&gt; 10 unidades).</li>
      <li><strong>Blacklist anti-ruído:</strong> descarte automático de produtos humanos ou fora do nicho pet.</li>
      <li><strong>Classificação por animal e subcategoria:</strong> organização por cães, gatos, aves, aquarismo, roedores, higiene, alimentação e tecnologia pet.</li>
    </ul>

  <?php elseif ($paginaInst === 'como-atualizamos-precos'): ?>
    <p>As rotinas automáticas do MaxPet consultam periodicamente a API oficial de afiliados da Shopee Brasil para verificar preços atuais, descontos reais, estoque ativo e notas de avaliação.</p>
    <p>Quando há mudança de preço, o novo valor é gravado na tabela de histórico do produto. Itens que permanecem sem verificação ou indisponíveis por mais de <?= (int) INACTIVE_DAYS ?> dias são desativados automaticamente para evitar links quebrados.</p>

  <?php else: ?>
    <p>Precisa reportar uma oferta indisponível, sugerir um guia de compra ou tratar de solicitações relacionadas à LGPD e privacidade?</p>
    <p>Escreva para nossa equipe em: <a href="mailto:<?= esc(SITE_EMAIL) ?>"><strong><?= esc(SITE_EMAIL) ?></strong></a>.</p>
    <p>Portal oficial: <code><?= esc(SITE_URL) ?></code></p>
  <?php endif; ?>
</article>
<?php include __DIR__ . '/footer.php'; ?>
