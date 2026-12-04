-- MaxPet — Migração SEO/GEO — 03/12/2026
-- Aplique em banco JÁ criado (não reimporte database.sql inteiro).
-- No phpMyAdmin: selecione o banco > SQL > cole e execute.
USE `maxpet_db`;

UPDATE `categorias` SET `descricao_seo` = 'Ração para cães e gatos, sachê, petiscos e suplementos em oferta na Shopee Brasil. Preço verificado diariamente, avaliação 4,5+ e desconto real. Confira!' WHERE `slug` = 'alimentacao-e-petiscos';
UPDATE `categorias` SET `descricao_seo` = 'Tapete higiênico, areia sanitária, shampoo pet e higiene para cães e gatos em oferta na Shopee. Preço monitorado, avaliação 4,5+ e desconto real. Confira!' WHERE `slug` = 'higiene-e-cuidados';
UPDATE `categorias` SET `descricao_seo` = 'Antipulgas, vermífugo e coleira antipulgas para cães e gatos em oferta na Shopee Brasil. Preço verificado diariamente e avaliação 4,5+. Confira!' WHERE `slug` = 'saude-e-bem-estar';
UPDATE `categorias` SET `descricao_seo` = 'Cama para cachorro e gato, arranhador, coleira, guia e bebedouro fonte em oferta na Shopee. Preço verificado e desconto real para seu pet. Confira!' WHERE `slug` = 'camas-e-passeio';
UPDATE `categorias` SET `descricao_seo` = 'Mordedores, bolinhas interativas, catnip e brinquedos para cães e gatos em oferta na Shopee. Preço monitorado diariamente e avaliação 4,5+. Confira!' WHERE `slug` = 'brinquedos-pet';
