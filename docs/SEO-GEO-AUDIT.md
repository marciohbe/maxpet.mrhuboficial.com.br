# MaxPet — Auditoria SEO / GEO — 03/12/2026
Objetivo: ficar bem posicionado no Google (e ser citado por IAs).
Escopo: title, description, canonical, JSON-LD, GEO, performance e E-E-A-T.

## Resumo executivo
- 7 problemas encontrados, 7 corrigidos nesta entrega.
- Maior ganho: titles de oferta e de categoria agora usam palavra-chave real de busca, não nome interno nem título cru da Shopee.
- Nenhuma promessa de posição: SEO depende de conteúdo, links e tempo. O que foi feito remove os bloqueios técnicos e deixa cada página com title/description profissionais.

## 1. Title — antes / depois

| Página | Antes | Depois | Chars |
|---|---|---|---|
| Home | MaxPet — Ofertas pet verificadas da Shopee \| Ração, brinquedos e mais (69, marca no início) | Ofertas Pet na Shopee Brasil com Desconto \| MaxPet | 50 |
| Categoria Alimentação | Alimentação e Petiscos em oferta na Shopee \| MaxPet (51, genérico) | Ração para Cães e Gatos em Oferta na Shopee \| MaxPet | 52 |
| Categoria Higiene | Higiene e Cuidados em oferta na Shopee \| MaxPet | Tapete Higiênico e Areia para Gatos em Oferta \| MaxPet | 54 |
| Categoria Saúde | Saúde e Bem-Estar em oferta na Shopee \| MaxPet | Antipulgas para Cães e Gatos em Oferta na Shopee \| MaxPet | 57 |
| Categoria Camas | Conforto, Camas e Passeio em oferta na Shopee \| MaxPet | Cama para Cachorro e Gato em Oferta na Shopee \| MaxPet | 54 |
| Categoria Brinquedos | Brinquedos e Enriquecimento em oferta na Shopee \| MaxPet | Brinquedos para Cães e Gatos em Oferta na Shopee \| MaxPet | 57 |
| Oferta | Título cru da Shopee + " \| MaxPet" (muitas vezes >80, com spam) | Título curto + preço + desconto, máx. 60. Ex.: "Ração Golden 10kg por R$ 129,90 -32% \| MaxPet" | ≤60 |
| Sobre | Sobre o MaxPet \| Curadoria de ofertas pet da Shopee | Sobre o MaxPet: Ofertas Pet Verificadas na Shopee Brasil | 56 |
| Política | Política de Privacidade \| MaxPet | Política de Privacidade do MaxPet \| Ofertas Pet Shopee | 55 |

Regra aplicada em `includes/seo.php`: `otimizarTitle()` — keyword no início, marca no fim, corte por palavra, máx. 60.

## 2. Description — antes / depois

| Página | Antes | Depois |
|---|---|---|
| Home | 134 chars, sem "Brasil", sem "desconto", sem CTA | 153 chars: "Ofertas pet na Shopee Brasil com desconto e preço monitorado diariamente. Ração, petiscos, higiene, saúde, camas e brinquedos para cães e gatos. Confira!" |
| Categoria (5 seeds) | 100-115 chars, genéricas | 144-154 chars, com keyword, "Shopee Brasil", "avaliação 4,5+", "desconto real" e CTA. Ver `database.sql` e `sql/migration-seo-2026-12-03.sql` |
| Oferta | Resumo GEO cortado em 160, começando com "Indicação:" | Nova: título curto + preço + desconto + avaliação + vendas + "Preço verificado diariamente. Confira antes que esgote!" (≤155) |
| Política | 34 chars: "Política de privacidade do MaxPet." | 139 chars, com escopo real de dados, cookies e afiliado |
| Loja | Genérica, sem avaliação | Com avaliação da loja e "Shopee Brasil" |

Regra: `otimizarDesc()` — 145-160 chars, benefício + prova + CTA, corte por palavra.

## 3. Problemas técnicos corrigidos

1. **Double-escape de title** — `index.php` usava `esc()` e `seoMeta()` escapava de novo. Agora texto puro no router, escape só em `seoMeta()`.
2. **Canonical de paginação** — antes, página 2 apontava para página 1. Agora canonical próprio: `/categoria/{slug}/pagina/2`.
3. **OG sem imagem padrão e sem locale** — adicionados `og:locale pt_BR`, `og:image` padrão, `twitter:image` e `hreflang pt-BR`.
4. **Product JSON-LD incompleto** — adicionados `sku` (item_id), `priceValidUntil` (+7 dias) e `availability` real (InStock / OutOfStock). `aggregateRating.reviewCount` usa vendas como proxy — a Shopee não expõe nº de avaliações separado. Documentado aqui para não parecer dado inventado.
5. **FAQ genérico por categoria** — antes, as mesmas 3 perguntas para todas. Agora `faqPorCategoria()` em `seo.php`: 3 perguntas próprias por categoria (ex.: ração, areia, antipulgas, cama, catnip).
6. **H1 da Home vago** — antes "Ofertas pet verificadas da Shopee". Depois: "Ofertas pet na Shopee Brasil com desconto e preço verificado" + parágrafo com avaliação 4,5+.
7. **Description de categoria curta no banco** — seeds atualizados em `database.sql`. Para banco já criado, aplique `sql/migration-seo-2026-12-03.sql`.

## 4. GEO — o que já estava bom e o que melhorou

Bom: `llms.txt`, `Resumo Objetivo da Oferta`, `FAQPage`, `CollectionPage`, `WebSite` com `SearchAction`.
Melhorou: FAQ por categoria, resumo de oferta agora gera description com preço/avaliação, e `Organization` com descrição.

Para ser citado por IAs, o próximo passo de conteúdo (não de código) é publicar 1 guia por categoria com resposta direta em 40-60 palavras no início — o `texto_guia_geo` já está pronto para isso.

## 5. Checklist para ranquear (fora do código)

- [ ] Subir o site, importar `database.sql` (ou aplicar a migração), preencher `config.php`.
- [ ] Rodar o cron 1 vez e confirmar produtos ativos no admin.
- [ ] Google Search Console: enviar `sitemap.xml`, pedir indexação da Home e das 5 categorias.
- [ ] Testar 3 URLs no Rich Results Test (Home, 1 categoria, 1 oferta).
- [ ] Verificar no PageSpeed Insights: LCP < 2,5s, CLS < 0,1.
- [ ] Não comprar links. Conseguir 3-5 links reais: perfil, parceiros pet, guias.
- [ ] Publicar 1 guia por categoria e linkar internamente para ofertas.
- [ ] Revisar Search Console semanalmente: impressões, CTR e páginas com erro.

## Arquivos alterados nesta auditoria
- `includes/seo.php` — helpers, title/desc de oferta e categoria, FAQ por categoria, JSON-LD.
- `index.php` — todos os titles/descriptions reescritos, canonical de paginação.
- `templates/header.php` — passa `keywords` e `ogImage`.
- `templates/home.php` — H1 e intro otimizados.
- `templates/categoria.php` — usa FAQ por categoria.
- `database.sql` — seeds de `descricao_seo` reescritos.
- `sql/migration-seo-2026-12-03.sql` — novo, para banco já criado.
- `docs/SEO-GEO-AUDIT.md` — este arquivo.
