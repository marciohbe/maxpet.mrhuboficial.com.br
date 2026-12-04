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
<?php seoMeta($title ?? 'Ofertas Pet na Shopee Brasil com Desconto | MaxPet', $desc ?? 'Ofertas pet na Shopee Brasil com desconto e preço monitorado diariamente.', $canonical ?? SITE_URL, $ogImage, $robotsMeta, $keywords ?? ''); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="icon" href="/assets/img/favicon.png" type="image/png">
</head>
<body>
<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>
<div class="trust-bar" role="note">
  <div class="container">
    <span><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>Preço verificado diariamente</span>
    <span><svg class="icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.2 5.9 20.6l1.4-6.8L2.2 9.1l6.9-.8z"/></svg>Avaliação mínima 4,5</span>
    <span><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>Compra segura na Shopee</span>
  </div>
</div>
<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="/" aria-label="MaxPet — página inicial"><span class="logo-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 13.5c-2.6 0-5.5 2.1-5.5 4.3 0 1.5 1.2 2.7 2.7 2.7 1 0 1.8-.5 2.8-.5s1.8.5 2.8.5c1.5 0 2.7-1.2 2.7-2.7 0-2.2-2.9-4.3-5.5-4.3zM6.5 8.5c-1.1 0-2 1-2 2.3s.9 2.4 2 2.4 2-1 2-2.4-.9-2.3-2-2.3zm11 0c-1.1 0-2 1-2 2.3s.9 2.4 2 2.4 2-1 2-2.4-.9-2.3-2-2.3zM9 3.5c-1.2 0-2.2 1.2-2.2 2.6S7.8 8.7 9 8.7s2.2-1.2 2.2-2.6S10.2 3.5 9 3.5zm6 0c-1.2 0-2.2 1.2-2.2 2.6s1 2.6 2.2 2.6 2.2-1.2 2.2-2.6-1-2.6-2.2-2.6z"/></svg></span>Max<span>Pet</span></a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menu">
      <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <nav class="main-nav" id="menu-principal" aria-label="Categorias">
      <a href="/?pet=cao"<?= (($_GET['pet'] ?? '') === 'cao') ? ' aria-current="page"' : '' ?>>Cães</a>
      <a href="/?pet=gato"<?= (($_GET['pet'] ?? '') === 'gato') ? ' aria-current="page"' : '' ?>>Gatos</a>
      <?php foreach (($categorias ?? []) as $c): ?>
        <a href="/categoria/<?= esc($c['slug']) ?>"<?= ($currentPath === '/categoria/' . $c['slug']) ? ' aria-current="page"' : '' ?>><?= esc($c['nome']) ?></a>
      <?php endforeach; ?>
    </nav>
    <form class="search-form" action="/busca" method="get" role="search">
      <input type="search" name="q" placeholder="Buscar ração, brinquedo, cama..." aria-label="Buscar ofertas" value="<?= esc($_GET['q'] ?? '') ?>">
      <button type="submit" aria-label="Buscar"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg><span aria-hidden="true">Buscar</span></button>
    </form>
  </div>
</header>
<main class="container" id="conteudo">
