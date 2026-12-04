# Auditoria SEO, GEO e Arquitetura — MaxPet

**Data da auditoria:** 2026-12-04  
**Domínio alvo:** `https://maxpet.mrhuboficial.com.br` (canonical atual `https://www.maxpet.mrhuboficial.com.br`)  
**Ambiente auditado:** Codebase local + banco MySQL local (`shopee_maxpet_daniela_portal`, 5.000 produtos ativos)

---

## 1. Disponibilidade das Skills Solicitadas

| Skill / Referência | Status no Ambiente | Observação |
|---|---|---|
| `agentic-seo` (`Bhanunamikaze/Agentic-SEO-Skill`) | Disponível | Lida e aplicada (regras INP, JSON-LD, E-E-A-T, AI crawlers) |
| `seo-audit` | Disponível | Lida e aplicada (SEO Health Index e severidade) |
| `programmatic-seo` | Disponível | Lida e aplicada (anti-doorway, indexation gates) |
| `schema-markup` | Disponível | Lida e aplicada (Schema Eligibility & accuracy) |
| `site-architecture` (`coreyhaines31/marketingskills`) | Disponível | Lida e aplicada (3-click rule, URL hierarchy, hub-and-spoke) |
| `ai-seo` (`coreyhaines31/marketingskills`) | Disponível | Lida e aplicada (extractability, 40-60w answers, Princeton GEO) |
| `geo-fundamentals` | Disponível | Lida e aplicada (citable data, freshness, AI bots) |
| `content-strategy` (`coreyhaines31/marketingskills`) | Disponível | Lida e aplicada (buyer journey, topic clusters) |
| `ui-ux-pro-max` | Disponível | Lida e aplicada (`MASTER.md` + `search.py`) |
| `php-pro` | Disponível | Lida e aplicada (PHP 8.2+, strict_types, prepared statements) |
| `web-performance-optimization` | Disponível | Lida e aplicada (LCP, INP, CLS, lazy loading, cache) |
| `marketing-ideas` / `marketing-plan` / `page-cro` / `analytics-tracking` | Disponível | Utilizadas como referência para CRO e eventos GA4 |
| `affiliate-skills` (`Affitor/affiliate-skills`) | Instalada e aplicada | Instalada em `.agents/skills/affiliate-skills` (53 sub-skills); aplicadas regras de `compliance-checker`, `comparison-post-writer` e `conversion-tracker` (`rel="sponsored"`, disclosure acima da dobra, separação entre clique e venda confirmada). |

---

## 2. Mapa da Arquitetura Existente (Pré-Implementação)

### Estrutura de Diretórios e Arquivos
- `index.php` — Roteador central via `$_GET['rota']`: `home`, `categoria`, `oferta`, `loja`, `busca`, `sobre`, `como-funciona`, `politica-de-privacidade`, `410`, `404`.
- `config/config.php` — Carregamento de `.env`, conexão `PDO` (`getPDO()`), constantes de curadoria e paginação.
- `includes/db.php` — Consultas de categorias, lojas, produtos, histórico de preços e relacionados.
- `includes/seo.php` — `seoMeta()`, `titleOferta()`, `descOferta()`, `titleCategoria()`, `faqPorCategoria()`, geradores JSON-LD (`breadcrumbLd`, `productLd`, `websiteLd`, `organizationLd`).
- `includes/helpers.php` — `slugify()`, `slugUnico()`, `isBlacklisted()`, `detectarTipoPet()`, `formatarPreco()`, `calcularDesconto()`.
- `includes/shopee_api.php` — Cliente GraphQL `productOfferV2` com assinatura SHA-256 e campos de comissão extra (`sellerCommissionRate`, `shopeeCommissionRate`, `isAMSOffer`).
- `cron/sync_shopee.php` — Sincronização diária e carga em lote com priorização de comissão extra.
- `templates/` — `header.php`, `footer.php`, `home.php`, `categoria.php`, `oferta.php`, `card.php`, `busca.php`, `loja.php`, `sobre.php`, `como-funciona.php`, `politica-de-privacidade.php`, `404.php`, `410.php`.
- `admin/index.php` & `admin/reativar.php` — Painel simples de estatísticas, logs de cron e reativação de inativos.
- `sitemap.php` / `sitemap.xml` / `robots.txt` / `llms.txt` / `.htaccess`.

---

## 3. Problemas Críticos e Oportunidades Encontradas

| # | Categoria | Achado (Evidência Observada) | Severidade | Ação Planejada |
|---|---|---|---|---|
| 1 | SEO Técnico / Meta | `seoMeta()` emite `<meta name="keywords">` em todas as páginas (`includes/seo.php#L84`). | Média | Remover `<meta name="keywords">` (não é fator de ranqueamento e expõe estratégia). |
| 2 | SEO Técnico / Sitemap | `sitemap.php` e `cron/sync_shopee.php` geram um único `sitemap.xml` plano com >6.000 URLs (misturando home, categorias, produtos e lojas). | Alta | Implementar `<sitemapindex>` em `/sitemap.xml` + sitemaps segmentados (`/sitemaps/categories.xml`, `/sitemaps/products-001.xml`, `/sitemaps/articles.xml`, `/sitemaps/comparisons.xml`), máx. 5.000 URLs por arquivo, apenas HTTP 200 canônicas e `lastmod` real. |
| 3 | Arquitetura / URLs | Apenas 5 categorias planas (`/categoria/{slug}`) e 0 subcategorias/hubs temáticos (`/cachorros/...`, `/gatos/...`, `/tecnologia-pet/`, `/aves/`, `/aquarismo/`, `/roedores/`). | Alta | Criar tabela `subcategorias` e rotas semânticas preservando todas as URLs antigas (`/categoria/{slug}`, `/oferta/{slug}`). Aplicar `noindex` automático em subcategorias/hubs com cobertura insuficiente (< 3 produtos). |
| 4 | Conteúdo Duplicado / Títulos | Auditoria no banco local mostrou **231 títulos de produtos repetidos** entre lojas diferentes na Shopee, gerando `<title>` e `<h1>` potencialmente idênticos quando truncados em `titleOferta()`. | Alta | Diferenciar `titleOferta()` e `descOferta()` com atributos extraídos (peso/capacidade/marca/loja) e criar detector automático de títulos e descriptions duplicados no `/admin/`. |
| 5 | Schema.org / Afiliados | `productLd()` em `includes/seo.php` usa `sku => item_id_shopee` (ID de anúncio da Shopee, não SKU fabricante) e usa `vendas` como `reviewCount` no `AggregateRating` sem indicar claramente o vendedor Shopee vs loja. Também emite `FAQPage` em páginas comerciais sem controle de elegibilidade. | Alta | Ajustar `Product` JSON-LD usando `productID` / `mpn` quando real, sem inventar GTIN/SKU; especificar `seller` real (loja na Shopee) e `MerchantReturnPolicy`/metadados reais; adicionar `ItemList` em listagens e `Article`/`BlogPosting` em guias e comparativos. |
| 6 | Classificação de Produtos | `detectarTipoPet()` apenas diferencia `cao`/`gato`/`pequenos`/`todos` por `str_contains` simples, sem extrair subcategoria, marca, capacidade, material, cluster semântico ou palavra-chave principal. | Alta | Implementar `includes/classifier.php` determinístico (taxonomia por palavra inteira/regex + extração de marca, capacidade/peso, material, cluster e subcategoria) e classificar os 5.000 produtos. |
| 7 | Banco de Dados SEO | Não existem tabelas `seo_clusters`, `seo_keywords`, `seo_page_keywords`, `seo_metadata`, `conteudos_editoriais`, `subcategorias`, `seo_config`, `tracking_events`. | Alta | Criar migração idempotente `sql/migration-seo-geo-v3.sql` com índices e FKs consistentes, sem inventar métricas de volume/CPC/KD (`NULL`). |
| 8 | Busca Interna | `includes/db.php` usa apenas `LIKE` + `MATCH(titulo)` literal, sem sinônimos (`cão=cachorro`, `bebedouro=fonte`), sem autocomplete, sem tolerância a erros de digitação, sem histórico local ou termos populares. | Média | Criar `includes/search.php` + `/api/busca-sugestoes.php` + autocomplete acessível no header + filtros combinados e `noindex, follow`. |
| 9 | Priorização Comercial | `listProdutos()` ordena apenas por `desconto_percentual` ou `atualizado_em`, sem considerar comissão extra, relevância semântica, qualidade e frescor combinados por pesos configuráveis. | Média | Implementar `score_comercial` configurável no banco (`40/20/20/10/10`) editável no `/admin/seo.php`. |
| 10 | GEO / AEO / Editorial | Não existem páginas de `/guias/`, `/comparativos/` nem `/artigos/`, limitando cobertura informacional e citabilidade por LLMs. | Alta | Criar módulo editorial (`conteudos_editoriais`) com guias/comparativos estruturados (resposta direta, tabela comparativa, critérios, FAQ, fontes, datas, autor) e plano editorial de 90 dias com os 46 tópicos priorizados. |
| 11 | E-E-A-T & Transparência | Faltam páginas `/termos-de-uso`, `/politica-editorial`, `/divulgacao-de-afiliados`, `/contato`, `/como-selecionamos-produtos`, `/como-atualizamos-precos`. | Média | Implementar todas as páginas institucionais e linká-las no rodapé e em `llms.txt`. |
| 12 | Performance / UX | `.env` define `PRODUCTS_PER_PAGE=600` (renderizando ~628 KB de HTML por página de categoria) e falta tracking GA4 (`view_item`, `affiliate_click`, `search`, `view_guide`, `view_comparison`). | Média | Adicionar paginação configurável segura para UI (`24`–`48` padrão na web se desejado, ou manter compatibilidade com `.env` + lazy-load e `content-visibility: auto`), otimizar CSS/JS e implementar camada de eventos GA4 + beacon anônimo. |
| 13 | SSL / Canonical Host | Em produção, o certificado wildcard `*.mrhuboficial.com.br` cobre `maxpet.mrhuboficial.com.br`; porém `www.maxpet.mrhuboficial.com.br` já responde com HTTP 200 via AutoSSL, devendo manter consistência única entre canonical, `SITE_URL` e `.htaccess`. | Baixa | Manter canonical e sitemaps 100% alinhados a `SITE_URL` e documentar checagem no `CHECKLIST-DEPLOY.md`. |
