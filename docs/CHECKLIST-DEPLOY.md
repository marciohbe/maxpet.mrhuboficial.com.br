# Checklist de Deploy para Produção — MaxPet

> **Nota:** Conforme regra de execução, estas alterações foram implementadas e testadas no ambiente **local**. Siga este checklist quando autorizar o deploy em `https://www.maxpet.mrhuboficial.com.br`.

## Pré-Deploy
- [ ] Confirmar backup completo do banco de produção (`mysqldump mar91464_maxpet`).
- [ ] Confirmar que `.env` de produção não será sobrescrito pelo `.env` local (preservar `APP_ENV=production`, `APP_URL=https://www.maxpet.mrhuboficial.com.br`, `DB_NAME=mar91464_maxpet`, `DB_USER=mar91464_maxpet`).
- [ ] Conferir se `ADMIN_PASS_HASH` está configurado com hash real (`password_hash`) no `.env` ou `config/config.php` antes de usar `/admin/seo.php`.

## Deploy e Migração
- [ ] Enviar arquivos atualizados via SFTP/SSH (`.htaccess`, `index.php`, `sitemap.php`, `robots.txt`, `llms.txt`, `includes/`, `templates/`, `admin/`, `api/`, `cron/`, `sql/`, `tools/`, `assets/`).
- [ ] Executar `php tools/migrate_seo_v3.php --token=SEU_TOKEN` no servidor.
- [ ] Executar `php tools/classify_products.php --token=SEU_TOKEN` no servidor.
- [ ] Executar `php cron/seo_maintenance.php --token=SEU_TOKEN` para gerar `sitemap.xml` e `sitemaps/*.xml` com URLs de produção.

## Pós-Deploy
- [ ] Verificar HTTP `200` em `/`, `/cachorros`, `/gatos`, `/ofertas`, `/guias`, `/comparativos`, `/sitemap.xml` e `/sitemaps/products-001.xml`.
- [ ] Verificar HTTP `403` em `/.env` e `/config/config.php`.
- [ ] Validar 1 URL de Produto, 1 de Guia e a Home no Google Rich Results Test.
- [ ] Enviar `https://www.maxpet.mrhuboficial.com.br/sitemap.xml` no Google Search Console e Bing Webmaster Tools.
- [ ] Configurar os dois cron jobs no cPanel (`sync_shopee.php` e `seo_maintenance.php`).
