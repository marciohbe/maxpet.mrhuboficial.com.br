# Relatório de SEO Técnico — MaxPet

**Data:** 2026-12-04  
**Escopo:** Arquitetura de URLs, Metadados, Canonicals, Sitemaps Segmentados, `robots.txt`, Schema.org e Core Web Vitals.

---

## 1. Arquitetura de URLs e Preservação de Legado

Todas as URLs legadas foram mantidas operacionais (`/categoria/{slug}`, `/oferta/{slug}`, `/loja/{slug}`, `/sobre`, `/como-funciona`, `/politica-de-privacidade`). Foram adicionadas as rotas semânticas via [.htaccess](file:///c:/xampp/htdocs/Sites_Daniela/portal-de-ofertas-shopee-maxpet/maxpet.mrhuboficial.com.br/.htaccess) e [index.php](file:///c:/xampp/htdocs/Sites_Daniela/portal-de-ofertas-shopee-maxpet/maxpet.mrhuboficial.com.br/index.php):

- Hubs por animal/tema: `/cachorros`, `/gatos`, `/aves`, `/aquarismo`, `/roedores`, `/tecnologia-pet`, `/higiene-e-cuidados`, `/alimentacao`.
- Subcategorias: `/cachorros/{camas|casinhas|coleiras|peitorais|brinquedos|racoes|petiscos|tapetes-higienicos}` e `/gatos/{arranhadores|areia-higienica|fontes-de-agua|caixas-de-areia|brinquedos|racoes}`.
- Coleções comerciais: `/ofertas`, `/cupons`, `/mais-vendidos`, `/achadinhos`.
- Conteúdo editorial: `/guias/{slug}`, `/comparativos/{slug}`, `/artigos/{slug}`.
- Transparência e E-E-A-T: `/termos-de-uso`, `/politica-editorial`, `/divulgacao-de-afiliados`, `/contato`, `/como-selecionamos-produtos`, `/como-atualizamos-precos`.

---

## 2. Controle de Indexação e Prevenção de Conteúdo Duplicado

- **Paginação limpa:** canonical autorreferente em páginas de categoria/hub (`/categoria/{slug}/pagina/2`, `/cachorros/camas/pagina/2`).
- **Parâmetros de filtro/ordenação/faixa (`?preco_max=`, `?avaliacao_min=`, `?ordem=`, `?pet=`, `?ate=`):** recebem automaticamente `noindex, follow`, evitando explosão de URLs duplicadas.
- **Busca interna (`/busca`):** configurada com `<meta name="robots" content="noindex, follow">` no HTML e bloqueada no `robots.txt` para evitar rastreamento de consultas arbitrárias.
- **Gate de cobertura mínima (`min_produtos_index = 3`):** hubs/subcategorias com menos de 3 produtos ativos (ex.: `/gatos/fontes-de-agua` atualmente com 2 itens) recebem `noindex, follow` e ficam fora dos sitemaps até atingirem cobertura suficiente.
- **Remoção de `<meta name="keywords">`:** removida de `seoMeta()` em [includes/seo.php](file:///c:/xampp/htdocs/Sites_Daniela/portal-de-ofertas-shopee-maxpet/maxpet.mrhuboficial.com.br/includes/seo.php).
- **Produtos indisponíveis:** continuam respondendo `301` para a categoria pai ou `410 Gone` sem soft-404.

---

## 3. Sitemap Index e Sitemaps Segmentados

Implementado em `gerarSitemapsSegmentados()` ([includes/seo.php](file:///c:/xampp/htdocs/Sites_Daniela/portal-de-ofertas-shopee-maxpet/maxpet.mrhuboficial.com.br/includes/seo.php)) com fallback dinâmico em [sitemap.php](file:///c:/xampp/htdocs/Sites_Daniela/portal-de-ofertas-shopee-maxpet/maxpet.mrhuboficial.com.br/sitemap.php):

| Arquivo | Função | Entradas Atuais (Local) |
|---|---|---|
| `/sitemap.xml` | `<sitemapindex>` | 4 shards |
| `/sitemaps/categories.xml` | Home, institucionais, categorias, hubs/subcategorias com `>= 3` produtos | 42 URLs |
| `/sitemaps/products-001.xml` | Produtos ativos canônicos (lotes de até 5.000 URLs) | 5.000 URLs |
| `/sitemaps/articles.xml` | Guias e artigos com `status = 'publicado'` | 9 URLs |
| `/sitemaps/comparisons.xml` | Comparativos com `status = 'publicado'` | 1 URL |

---

## 4. Dados Estruturados Schema.org (JSON-LD)

- `Organization` & `WebSite` (com `SearchAction`) na Home.
- `BreadcrumbList` alinhado à hierarquia real da URL em categorias, hubs, ofertas, guias e institucionais.
- `Product` + `Offer` (`BRL`, preço real, `availability` real, `seller` identificando loja + Shopee Brasil, `brand` apenas quando extraída/conhecida, `productID` = `item_id_shopee` sem GTIN inventado).
- `CollectionPage` + `ItemList` em categorias, hubs e coleções.
- `Article` / `BlogPosting` em guias, comparativos e artigos com `datePublished` e `dateModified`.

---

## 5. Performance e Core Web Vitals

- CSS e JS 100% vanilla (sem frameworks pesados), `defer` em `/assets/js/main.js`, `loading="lazy"` + `decoding="async"` + `width`/`height` explícitos nos cards para evitar CLS (`< 0.1`), `fetchpriority="high"` na imagem principal da oferta (LCP) e `content-visibility: auto` na grade de cards.
- Limite web de paginação em [index.php](file:///c:/xampp/htdocs/Sites_Daniela/portal-de-ofertas-shopee-maxpet/maxpet.mrhuboficial.com.br/index.php) (`$perPage` limitado a 24–48 cards por página mesmo quando `.env` define batch maior), reduzindo peso HTML de ~628 KB para ~51 KB por página de categoria.
