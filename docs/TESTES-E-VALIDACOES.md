# Testes e Validações Executadas — MaxPet

**Data:** 2026-12-04  
**Ambiente testado:** Local (Windows / PHP 8.2.12 / MariaDB 10.4.32 — banco `shopee_maxpet_daniela_portal` com 10.007 produtos ativos) e Produção (`https://www.maxpet.mrhuboficial.com.br` — PHP 8.3 / MySQL `mar91464_maxpet` com 10.007 produtos ativos: `8.023` com comissão extra e `1.984` sem comissão extra).

---

## 1. Sintaxe PHP (`php -l`)
Executado recursivamente em todos os arquivos `.php` do projeto (`index.php`, `config/`, `includes/`, `templates/`, `admin/`, `api/`, `cron/`, `tools/`, `sitemap.php`):
- **Resultado:** `0` erros de sintaxe.

## 2. Migração & Classificação de Base
- `php tools/migrate_seo_v3.php`:
  - `seo_clusters`: `9` registros
  - `seo_keywords`: `131` registros
  - `subcategorias`: `22` registros
  - `conteudos_editoriais`: `47` registros (`10` publicados, `37` pendentes)
- `php tools/classify_products.php`:
  - `10.007 / 10.007` produtos classificados com sucesso (`0` pendentes em `--only-unclassified`).
  - `6.147` vínculos em `seo_page_keywords`.
- `php cron/seo_maintenance.php`:
  - Local: `processados=500, shards=6, tempo=0.45s` (sem erros).
  - Produção (`ea-php83`): `processados=500, shards=6, tempo=0.39s` (sem erros).
- `ea-php83 cron/sync_shopee.php --limit=15` (produção):
  - `novos=0 (extra=0) atualizados=15 inativados=0 erros=0 tempo=9.4s`.

## 3. Busca Semântica & Autocomplete
Testes executados em `buscarProdutosSemantico()` e `sugerirBusca()`:
- `q='cao'` → `6.633` resultados (equivalência `cão`/`cachorro`).
- `q='bebedouro'` → `75` resultados (equivalência `bebedouro`/`fonte`).
- `q='tapete absorvente'` → `100` resultados (equivalência `tapete absorvente`/`tapete higiênico`).
- `q='areia sanitaria'` → `312` resultados (equivalência `areia sanitária`/`areia higiênica`).
- `q='arranhadr'` (erro de digitação) → `266` resultados com sugestão automática `arranhador para gatos`.
- `sugerirBusca('arranhador')` → `2` keywords, `1` subcategoria, `5` produtos.

## 4. Renderização de Rotas, Robots, Meta Tags & JSON-LD
Todas as 26 rotas abaixo renderizaram com `0` erros e JSON-LD válido (`json_last_error() === JSON_ERROR_NONE`) e ausência de `<meta name="keywords">`:
- `home` (`robots: index, follow`, `3` blocos JSON-LD)
- `categoria` (`alimentacao-e-petiscos`, `index, follow`, `4` blocos JSON-LD)
- Hubs indexáveis (`index, follow`): `/cachorros`, `/cachorros/camas`, `/gatos`, `/gatos/arranhadores`, `/gatos/fontes-de-agua` (`39` produtos — promovida automaticamente de `noindex` para `index, follow`), `/tecnologia-pet`, `/aves`, `/aquarismo`, `/roedores`
- Coleções (`index, follow`): `/ofertas`, `/achadinhos`, `/mais-vendidos`
- Editorial (`index, follow`): `/guias`, `/comparativos`, `/guias/melhores-fontes-de-agua-para-gatos`, `/comparativos/comparativo-fontes-de-agua-para-gatos`
- Oferta (`index, follow`, `Product` + `BreadcrumbList` JSON-LD)
- Busca (`/busca?q=...`, `robots: noindex, follow`)
- Páginas institucionais: `/politica-editorial`, `/divulgacao-de-afiliados`, `/termos-de-uso`, `/como-selecionamos-produtos`, `/como-atualizamos-precos`, `/contato`

## 5. Validação XML dos Sitemaps
Validados via `simplexml_load_file()`:
- `sitemap.xml` — válido (`6` shards)
- `sitemaps/categories.xml` — válido (`43` URLs)
- `sitemaps/products-001.xml` — válido (`5.000` URLs)
- `sitemaps/products-002.xml` — válido (`5.000` URLs)
- `sitemaps/products-003.xml` — válido (`7` URLs)
- `sitemaps/articles.xml` — válido (`9` URLs)
- `sitemaps/comparisons.xml` — válido (`1` URL)
