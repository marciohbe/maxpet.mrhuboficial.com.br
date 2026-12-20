<?php
// templates/header.php — espera $title, $desc, $canonical, $categorias
$robotsMeta = $robotsMeta ?? 'index, follow';
$ogImage = $ogImage ?? '';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="msvalidate.01" content="EB8F20419232E616E31A624D8AEF2E15" />
<?php seoMeta($title ?? 'MaxPet | Ofertas Pet e Produtos para Cachorros e Gatos', $desc ?? 'Encontre ofertas de produtos pet, rações, brinquedos e acessórios para cachorros e gatos.', $canonical ?? SITE_URL, $ogImage, $robotsMeta); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="icon" href="/assets/img/favicon.png" type="image/png">
<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-T72F7VJM"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
</script>
<script type="text/javascript">
    (function(c,l,a,r,i,t,y){
        c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
        t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
        y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
    })(window, document, "clarity", "script", "zvzz2gefpc");
</script>
</head>
<body>
<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>
<div class="trust-bar" role="note">
  <div class="container">
    <span><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>Preços verificados diariamente</span>
    <span><svg class="icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.2 5.9 20.6l1.4-6.8L2.2 9.1l6.9-.8z"/></svg>Curadoria nota 4,5+</span>
    <span><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>Compra oficial na Shopee</span>
  </div>
</div>
<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="/" aria-label="MaxPet — página inicial"><span class="logo-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 13.5c-2.6 0-5.5 2.1-5.5 4.3 0 1.5 1.2 2.7 2.7 2.7 1 0 1.8-.5 2.8-.5s1.8.5 2.8.5c1.5 0 2.7-1.2 2.7-2.7 0-2.2-2.9-4.3-5.5-4.3zM6.5 8.5c-1.1 0-2 1-2 2.3s.9 2.4 2 2.4 2-1 2-2.4-.9-2.3-2-2.3zm11 0c-1.1 0-2 1-2 2.3s.9 2.4 2 2.4 2-1 2-2.4-.9-2.3-2-2.3zM9 3.5c-1.2 0-2.2 1.2-2.2 2.6S7.8 8.7 9 8.7s2.2-1.2 2.2-2.6S10.2 3.5 9 3.5zm6 0c-1.2 0-2.2 1.2-2.2 2.6s1 2.6 2.2 2.6 2.2-1.2 2.2-2.6-1-2.6-2.2-2.6z"/></svg></span>Max<span>Pet</span></a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menu">
      <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <nav class="main-nav" id="menu-principal" aria-label="Navegação principal">
      <a href="/cachorros"<?= str_starts_with($currentPath, '/cachorros') ? ' aria-current="page"' : '' ?>>Cachorros</a>
      <a href="/gatos"<?= str_starts_with($currentPath, '/gatos') ? ' aria-current="page"' : '' ?>>Gatos</a>
      <a href="/ofertas"<?= $currentPath === '/ofertas' ? ' aria-current="page"' : '' ?>>Ofertas</a>
      <a href="/achadinhos"<?= $currentPath === '/achadinhos' ? ' aria-current="page"' : '' ?>>Achadinhos</a>
      <a href="/tecnologia-pet"<?= $currentPath === '/tecnologia-pet' ? ' aria-current="page"' : '' ?>>Tecnologia Pet</a>
      <a href="/guias"<?= str_starts_with($currentPath, '/guias') ? ' aria-current="page"' : '' ?>>Guias</a>
      <a href="/comparativos"<?= str_starts_with($currentPath, '/comparativos') ? ' aria-current="page"' : '' ?>>Comparativos</a>
    </nav>
    <div class="search-wrap">
      <form class="search-form" action="/busca" method="get" role="search" autocomplete="off">
        <input type="search" id="campo-busca" name="q" placeholder="Buscar ração, areia, cama, fonte..." aria-label="Buscar ofertas pet" aria-autocomplete="list" aria-controls="search-suggestions" value="<?= esc($_GET['q'] ?? '') ?>">
        <button type="submit" aria-label="Buscar"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg><span aria-hidden="true">Buscar</span></button>
      </form>
      <div id="search-suggestions" class="search-suggestions" role="listbox" aria-label="Sugestões de busca" hidden></div>
    </div>
  </div>
</header>
<main class="container" id="conteudo">
