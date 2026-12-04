<?php
// templates/header.php — espera $title, $desc, $canonical, $categorias
$robotsMeta = $robotsMeta ?? 'index, follow';
$ogImage = $ogImage ?? '';
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php seoMeta($title ?? 'Ofertas Pet na Shopee Brasil com Desconto | MaxPet', $desc ?? 'Ofertas pet na Shopee Brasil com desconto e preço monitorado diariamente.', $canonical ?? SITE_URL, $ogImage, $robotsMeta, $keywords ?? ''); ?>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="icon" href="/assets/img/favicon.png" type="image/png">
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="/">🐾 Max<span>Pet</span></a>
    <nav class="main-nav" aria-label="Categorias">
      <a href="/?pet=cao">Cães</a>
      <a href="/?pet=gato">Gatos</a>
      <?php foreach (($categorias ?? []) as $c): ?>
        <a href="/categoria/<?= esc($c['slug']) ?>"><?= esc($c['nome']) ?></a>
      <?php endforeach; ?>
    </nav>
    <form class="search-form" action="/busca" method="get" role="search">
      <input type="search" name="q" placeholder="Buscar ração, brinquedo, cama..." aria-label="Buscar ofertas" value="<?= esc($_GET['q'] ?? '') ?>">
      <button type="submit">Buscar</button>
    </form>
  </div>
</header>
<main class="container">
