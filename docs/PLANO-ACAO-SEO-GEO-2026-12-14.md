# Plano de Ação SEO + GEO + Indexação — MaxPet (14/12/2026)

## 1. Diagnóstico Verificado (GSC + GA4 + Servidor de Produção)

### Google Search Console (`sc-domain:maxpet.mrhuboficial.com.br`)
- **Sitemap submetido:** `https://www.maxpet.mrhuboficial.com.br/sitemap.xml` (enviado em `2026-12-04`, último download em `2026-12-14`, `11.144` URLs submetidas no snapshot do GSC / `11.265` URLs no XML vivo; `indexed: 0` no endpoint de sitemaps).
- **Performance (90 dias até `2026-12-12`):** `1` clique, `7` impressões, posição média `52.1`.
- **Inspeção de URLs (`batch_url_inspect` em 42 URLs):**
  - `https://www.maxpet.mrhuboficial.com.br/` e 1 `/oferta/*` com status `Submitted and indexed` (`PASS`).
  - Todas as 5 categorias (`/categoria/*`), comparativo e amostra de ofertas com **`Discovered - currently not indexed`** (`lastCrawlTime: null`).
  - Hubs (`/cachorros`, `/gatos`, `/tecnologia-pet`), coleções (`/ofertas`, `/mais-vendidos`, `/achadinhos`), `/guias`, `/comparativos`, `/artigos`, institucionais e maioria dos `/oferta/*` com **`URL is unknown to Google`** (`lastCrawlTime: null`).

### Google Analytics 4 (`properties/567259942`)
- **Tráfego (30/90 dias):** `48` sessões, `37` usuários, `61` pageviews (`45` Direct, `2` Organic Social, `1` Organic Search).
- **Tráfego Brasil real:** `16` sessões (engagement rate `38,5%` desktop e `66,7%` mobile).
- **Eventos ativos via GTM (`GTM-T72F7VJM`):** `page_view` (61), `view_item` (7), `select_item` (5), `view_item_list` (5), `affiliate_click` (4).

### Causas Raiz das 9.395 Páginas Não Indexadas
1. **Inchaço de Sitemap + Crawl Budget Starvation:** Domínio com 10 dias de vida despejou `11.212` URLs `/oferta/*` nos sitemaps (`products-001/002/003.xml`), das quais **679 são duplicatas exatas de título** (483 grupos repetidos), **5.543 têm menos de 50 vendas** e **~9.000+ eram órfãs** de linkagem interna (paginação travava na pág. 15 = máx. 360 produtos por listagem).
2. **Conteúdo raso & bugs de metadados:** `descOferta()` cortava a meta description no meio da frase (`"... Preço verificado pelo"`) e gerava pontuação quebrada (`"). por"`). Além disso, 6 dos 10 guias publicados tinham apenas 239–281 bytes de corpo HTML.
3. **Contaminação de hubs & `removerAcentos()`:** `index.php` ignorava `tipo_pet` nas subcategorias filhas (`/gatos/racoes` exibia ração de cães; `/cachorros/brinquedos` exibia itens de gatos e aquarismo).
4. **Conflito `robots.txt` vs Home + ausência de links na Home:** Home linkava para `/ofertas?ate=50|100|200` (bloqueado por `Disallow: /*?ate=` no `robots.txt`) e não renderizava `$subcatsDestaque` nem contava com mapa HTML navegável.
5. **Páginas de loja de cauda longa sem gate:** `3.067` lojas indexáveis sem mínimo de ofertas (maioria com 1 produto).

---

## 2. Plano de Ação Estruturado (Executado em Código, Banco e Deploy)

| Fase | Ação | Impacto Esperado | Status |
|---|---|---|---|
| **1. Indexation Gate & Desduplicação** | Criar `produtoIndexacaoMeta()` e `getProdutoCanonicalWinner()`: consolidar clones exatos via `<link rel="canonical">` + `noindex, follow`; aplicar gate configurável `min_sales_index = 100` (~3.506 ofertas únicas campeãs no sitemap e `index, follow`) e `noindex, follow` em lojas com `< 5` ofertas. | Elimina ~7.700 URLs duplicadas/baixa demanda do sitemap e concentra 100% do crawl budget no núcleo forte do site. | Implementado |
| **2. Correção Técnica & Taxonomia** | Substituir `iconv` em `removerAcentos()` por mapa UTF-8 determinístico; corrigir filtro `tipo_pet` em `index.php` `case 'hub'`; aprimorar `classifier.php` para aves/aquarismo/roedores e reclassificar catálogo. | Zera contaminação entre `/cachorros/*`, `/gatos/*` e `/aquarismo`. | Implementado |
| **3. Fim de Órfãos & Rotas Limpas** | Criar `/ofertas/ate-50`, `/ofertas/ate-100`, `/ofertas/ate-200` (indexáveis, no lugar de `?ate=`); renderizar `$subcatsDestaque` na Home; criar `/mapa-do-site` HTML paginado cobrindo 100% dos ~3.506 produtos indexáveis; adicionar microcache na Home (`storage/cache/`). | Reduz profundidade de clique para <= 3 cliques em todo o catálogo indexável e derruba TTFB da Home. | Implementado |
| **4. Enriquecimento GEO / On-Page** | Corrigir `descOferta()`; adicionar custo unitário/kg (`R$/kg` ou `R$/un`), checklist contextual de compra e FAQ em `/oferta/*`; adicionar `FAQPage` JSON-LD em `hub.php` e `editorial-detalhe.php`; atualizar `llms.txt`. | Elimina *thin content* nas páginas de produto e aumenta citabilidade por motores de IA (ChatGPT, Perplexity, Gemini). | Implementado |
| **5. Expansão Editorial (10 -> 25 peças)** | Enriquecer os 6 guias curtos publicados e publicar 15 guias, comparativos e artigos pendentes de alta demanda via `tools/seed_editorial_geo.php`. | Captura tráfego informacional e comercial topo/meio de funil e fortalece autoridade temática. | Implementado |
| **6. Sitemaps + IndexNow Automático** | Limpar shards antigos (`products-002/003.xml`), regenerar `sitemap.xml` e integrar `enviarIndexNow()` no `cron/seo_maintenance.php` e `/admin/seo.php`. | Acelera descoberta e recrawl em Bing / ChatGPT Search e mantém `sitemap.xml` enxuto e fiel. | Implementado |

---

## 3. Rotina Pós-Deploy & Próximos Passos (Semanas 1–4)
1. **Google Search Console (ação manual opcional na UI):** como o acesso MCP atual é `siteRestrictedUser` (somente leitura/inspeção), acessar o Search Console na web e clicar em **Solicitar indexação** para:
   - `https://www.maxpet.mrhuboficial.com.br/`
   - `https://www.maxpet.mrhuboficial.com.br/cachorros`
   - `https://www.maxpet.mrhuboficial.com.br/gatos`
   - `https://www.maxpet.mrhuboficial.com.br/ofertas`
   - `https://www.maxpet.mrhuboficial.com.br/guias`
   - `https://www.maxpet.mrhuboficial.com.br/mapa-do-site`
   e reenviar `https://www.maxpet.mrhuboficial.com.br/sitemap.xml` caso queira forçar leitura imediata.
2. **Acompanhamento de Indexação:** Após 7–14 dias, conforme o domínio ganhar autoridade e os ~3.506 produtos indexarem, reduzir gradualmente `min_sales_index` no painel `/admin/seo.php` (`100` -> `50` -> `30`).
3. **Publicação Contínua:** Publicar os 22 itens restantes do backlog editorial (2–3 por semana) e construir backlinks orgânicos reais (perfis sociais pet, Pinterest, parcerias de conteúdo).
