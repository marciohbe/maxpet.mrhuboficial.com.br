# Configuração de Crons e Automação — MaxPet

**Objetivo:** Manter catálogo, preços, classificação semântica, pontuação comercial e sitemaps atualizados com baixo consumo em hospedagem compartilhada (HostGator cPanel).

---

## 1. Rotinas Disponíveis

### A. Sincronização Diária Shopee (`cron/sync_shopee.php`)
- **Função:** consulta Shopee Affiliate Open API (`productOfferV2`), priorizando ofertas com comissão extra (`isAMSOffer = true`), aplica blacklist/filtros (`avaliacao >= 4.5`, `vendas > 10`), classifica automaticamente cada item (`classificarProduto()`), calcula `score_comercial`, registra variação de preço em `historico_precos`, inativa itens sem verificação há mais de 15 dias e regenera os sitemaps segmentados.
- **Proteções:**
  - Autenticação obrigatória via `--token=CRON_TOKEN` (CLI) ou `?token=`.
  - Lock não bloqueante (`flock` em `maxpet_sync_shopee.lock`) evitando execuções simultâneas.
  - Backoff exponencial em `includes/shopee_api.php` (até 2 tentativas em erros transitórios `10000` / HTTP `429` / `5xx`).
  - Pausa `usleep(250000)` entre keywords.
- **Comando cPanel configurado (`crontab` em `America/Fortaleza` — janela isolada às 18:44 BRT, separada de todos os outros portais):**
  ```bash
  44 18 * * * /usr/bin/flock -n /home1/mar91464/www.maxpet.mrhuboficial.com.br/storage/locks/cron-sync.lock /usr/local/bin/ea-php83 /home1/mar91464/www.maxpet.mrhuboficial.com.br/cron/sync_shopee.php --token=SEU_SHOPEE_IMPORT_TOKEN --limit=500 >> /home1/mar91464/www.maxpet.mrhuboficial.com.br/storage/logs/cron-sync.log 2>&1
  ```

### B. Manutenção SEO & Reclassificação em Lote (`cron/seo_maintenance.php`)
- **Função:** processa até 500 produtos por execução que estejam sem classificação ou atualizados nas últimas 24h, recalcula `score_comercial` usando os pesos atuais da tabela `seo_config` e regenera `/sitemap.xml` + `/sitemaps/*.xml`.
- **Proteções:** lock não bloqueante (`maxpet_seo_maintenance.lock`), `set_time_limit(180)`, `memory_limit = 256M`.
- **Comando cPanel configurado (`crontab` em `America/Fortaleza` — janela isolada às 19:14 BRT):**
  ```bash
  14 19 * * * /usr/bin/flock -n /home1/mar91464/www.maxpet.mrhuboficial.com.br/storage/locks/cron-seo.lock /usr/local/bin/ea-php83 /home1/mar91464/www.maxpet.mrhuboficial.com.br/cron/seo_maintenance.php --token=SEU_SHOPEE_IMPORT_TOKEN >> /home1/mar91464/www.maxpet.mrhuboficial.com.br/storage/logs/cron-seo.log 2>&1
  ```

---

## 2. Scripts Utilitários CLI (`tools/`)

- `tools/migrate_seo_v3.php --token=...` — aplica migração idempotente e seeds de clusters/keywords/subcategorias/editorial.
- `tools/classify_products.php --token=...` — reclassifica toda a base ou apenas itens pendentes (`--only-unclassified`).
- `tools/test_shopee.php --token=... --keyword="ração gato" --limit=5` — testa conectividade e assinatura com a API da Shopee sem gravar no banco.
