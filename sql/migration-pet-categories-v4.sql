-- ============================================================
-- MaxPet — Migração Categorias & Hubs Pet v4 (2026-12-20)
-- Idempotente: segura para executar múltiplas vezes em MySQL 8+ / MariaDB 10.4+
-- Adiciona 7 novas categorias principais (total 12), 4 clusters (total 13)
-- e 12 novas subcategorias/hubs semânticos (total 34).
-- ============================================================

SET NAMES utf8mb4;

-- 1. Novas categorias principais (7 categorias)
INSERT INTO `categorias` (`nome`, `slug`, `descricao_seo`, `texto_guia_geo`, `keywords_api`, `ordem`, `ativo`)
VALUES
(
  'Roupas e Acessórios Pet',
  'roupas-e-acessorios-pet',
  'Roupas para cachorro e gato, moletons, capas de chuva, bandanas, laços, sapatinhos e acessórios pet em oferta na Shopee Brasil. Preço verificado diariamente.',
  'Escolha roupas e acessórios pet considerando as medidas reais do tórax, pescoço e comprimento do dorso. Tecidos respiráveis como algodão e moletom leve garantem conforto em passeios e dias frios, enquanto capas impermeáveis protegem na chuva sem limitar o movimento do animal.',
  '["roupa cachorro","roupa gato","moletom cachorro","capa de chuva pet","bandana pet","laço pet","sapatinho cachorro","vestido cachorro","fantasia pet","gravata pet"]',
  6,
  1
),
(
  'Transporte e Viagem Pet',
  'transporte-e-viagem-pet',
  'Caixa de transporte para cachorro e gato, mochila espacial, bolsa de viagem, assento e capa de carro, cercado e carrinho pet em oferta na Shopee.',
  'Para transportar seu pet com segurança, priorize caixas ventiladas com travas firmes e tamanho adequado para o animal girar confortavelmente dentro. Em viagens de carro, combine capa impermeável para banco com cinto de segurança pet preso ao peitoral.',
  '["caixa de transporte pet","mochila transporte gato","bolsa transporte cachorro","assento carro pet","capa banco carro pet","cinto segurança pet","carrinho pet","cercado dobrável pet","grade portão pet","mala viagem pet"]',
  7,
  1
),
(
  'Tecnologia Pet',
  'tecnologia-pet',
  'Comedouro automático, fonte de água inteligente, câmera Wi-Fi, rastreador GPS, caixa de areia autolimpante e brinquedos eletrônicos pet na Shopee.',
  'Dispositivos inteligentes para pets ajudam a manter a rotina de alimentação, hidratação e monitoramento mesmo quando o tutor está fora de casa. Compare capacidade do reservatório, alimentação USB/bateria de reserva, facilidade de limpeza e disponibilidade de filtros refil.',
  '["comedouro automático pet","bebedouro automático gato","fonte água gato inox","câmera pet wifi","rastreador gps cachorro","caixa areia autolimpante","brinquedo eletrônico gato","alimentador automático cachorro","secador silencioso pet","cortador unha elétrico pet"]',
  8,
  1
),
(
  'Banho e Tosa Profissional',
  'banho-e-tosa-profissional',
  'Máquina de tosa profissional, soprador e secador pet, tesouras de tosa, rasqueadeira, mesa de tosa e shampoos galão 5L em oferta na Shopee.',
  'Equipamentos de banho e tosa em casa ou para groomers exigem lâminas afiadas de cerâmica ou aço inox, motor silencioso e secagem controlada para não assustar o animal. Shampoos diluíveis em galão e escovas desemboladoras reduzem o custo por banho.',
  '["máquina tosa pet","soprador secador pet","tesoura tosa pet","rasqueadeira profissional pet","desembolador pelos pet","kit banho e tosa","shampoo pet 5 litros","mesa tosa pet","pente aço inox pet","escova tira pelos pet"]',
  9,
  1
),
(
  'Aves e Pássaros',
  'aves-e-passaros',
  'Gaiolas para calopsita e periquito, viveiros, poleiros naturais, brinquedos, comedouros, ninhos e ração extrusada para aves na Shopee.',
  'Aves precisam de gaiolas ou viveiros espaçosos com espaçamento de barras seguro para cada espécie, poleiros de espessuras variadas e enriquecimento ambiental para evitar estresse. Priorize rações extrusadas balanceadas e higienização diária de comedouros e bebedouros.',
  '["gaiola calopsita","viveiro pássaros","brinquedo calopsita","poleiro pássaros","ração calopsita","extrusada calopsita","ninho calopsita","comedouro pássaros","bebedouro pássaros","banheira pássaros"]',
  10,
  1
),
(
  'Aquarismo e Peixes',
  'aquarismo-e-peixes',
  'Filtros hang-on e canister, bombas submersas, luminárias LED, termostatos, aquários para betta, rações e decoração para aquário na Shopee.',
  'O equilíbrio de um aquário depende de filtragem mecânica e biológica compatível com o volume de água (geralmente 5x a 10x o litro/hora), iluminação adequada e controle de temperatura. Acompanhe pH e amônia regularmente com testes confiáveis.',
  '["filtro aquário","bomba submersa aquário","aquário betta","luminária led aquário","termostato aquário","ração peixe","decoração aquário","mídia biológica aquário","sifão aquário","alimentador automático peixes"]',
  11,
  1
),
(
  'Roedores e Pequenos Animais',
  'roedores-e-pequenos-animais',
  'Gaiolas para hamster, rodas de exercício, cercados para coelhos, feno tifton, rações, serragem e acessórios para porquinho-da-índia na Shopee.',
  'Hamsters, coelhos e porquinhos-da-índia exigem espaço adequado, substrato seguro com baixa poeira, feno fresco à vontade (para herbívoros) e brinquedos de roer para desgaste dental natural. Evite rodas com grade aberta que podem machucar as patinhas.',
  '["gaiola hamster","roda exercício hamster","cercado coelho","feno coelho","ração hamster","ração coelho","porquinho da índia","serragem hamster","bebedouro hamster","toca coelho"]',
  12,
  1
)
ON DUPLICATE KEY UPDATE
  `nome` = VALUES(`nome`),
  `descricao_seo` = VALUES(`descricao_seo`),
  `texto_guia_geo` = VALUES(`texto_guia_geo`),
  `keywords_api` = VALUES(`keywords_api`),
  `ordem` = VALUES(`ordem`),
  `ativo` = 1;

-- 2. Novos clusters semânticos
INSERT INTO `seo_clusters` (`name`, `slug`, `primary_keyword`, `description`, `priority`, `status`)
VALUES
('Roupas e Acessórios Pet', 'roupas-e-acessorios-pet', 'roupa para cachorro', 'Roupas, bandanas, laços, capas de chuva e sapatinhos para cães e gatos.', 82, 'active'),
('Transporte e Viagem Pet', 'transporte-e-viagem-pet', 'caixa de transporte para cachorro', 'Caixas, mochilas, bolsas, assentos de carro e cercados para pets.', 84, 'active'),
('Banho e Tosa Profissional', 'banho-e-tosa-profissional', 'máquina de tosa profissional', 'Sopradores, máquinas de tosa, tesouras e shampoos galão para banho e tosa.', 80, 'active'),
('Saúde e Bem-Estar Pet', 'saude-e-bem-estar-pet', 'antipulgas para cachorro', 'Antipulgas, vermífugos, suplementos e cuidados preventivos pet.', 88, 'active')
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `primary_keyword` = VALUES(`primary_keyword`),
  `description` = VALUES(`description`),
  `priority` = VALUES(`priority`),
  `status` = 'active';

-- 3. Atualiza categoria_id dos hubs já existentes para apontarem às novas categorias dedicadas
UPDATE `subcategorias` s JOIN `categorias` c ON c.`slug` = 'tecnologia-pet' SET s.`categoria_id` = c.`id` WHERE s.`url_path` IN ('/tecnologia-pet', '/gatos/fontes-de-agua');
UPDATE `subcategorias` s JOIN `categorias` c ON c.`slug` = 'aves-e-passaros' SET s.`categoria_id` = c.`id` WHERE s.`url_path` = '/aves';
UPDATE `subcategorias` s JOIN `categorias` c ON c.`slug` = 'aquarismo-e-peixes' SET s.`categoria_id` = c.`id` WHERE s.`url_path` = '/aquarismo';
UPDATE `subcategorias` s JOIN `categorias` c ON c.`slug` = 'roedores-e-pequenos-animais' SET s.`categoria_id` = c.`id` WHERE s.`url_path` = '/roedores';

-- 4. Novas subcategorias / hubs semânticos (12 hubs)
INSERT INTO `subcategorias` (`categoria_id`, `cluster_id`, `tipo_pet`, `nome`, `slug`, `parent_slug`, `url_path`, `meta_title`, `meta_description`, `h1`, `intro_texto`, `guia_resumo`, `faq_json`, `keywords_json`, `min_produtos_index`, `ativo`, `ordem`)
VALUES
(
  (SELECT id FROM categorias WHERE slug='roupas-e-acessorios-pet' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='roupas-e-acessorios-pet' LIMIT 1),
  'cao', 'Roupas para Cachorro', 'roupas', 'cachorros', '/cachorros/roupas',
  'Roupas para Cachorro: Moletons e Capas na Shopee | MaxPet',
  'Compare roupas para cachorro, moletons, capas de chuva e vestidos em oferta na Shopee Brasil com avaliação 4,5+ e preços monitorados.',
  'Roupas para Cachorro',
  'Seleção de roupas, moletons, capas de chuva, bandanas e fantasias confortáveis para cães de pequeno, médio e grande porte.',
  'Meça pescoço, tórax e comprimento do dorso antes de escolher o tamanho; priorize tecidos macios e laváveis.',
  '[{"q":"Como medir o cachorro para comprar roupa?","a":"Meça a circunferência do tórax atrás das patas dianteiras, o pescoço e a distância da nuca até a base da cauda, sempre deixando folga de dois dedos."}]',
  '["roupa para cachorro","moletom cachorro","capa de chuva cachorro","roupa pet barata"]',
  3, 1, 23
),
(
  (SELECT id FROM categorias WHERE slug='transporte-e-viagem-pet' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='transporte-e-viagem-pet' LIMIT 1),
  'cao', 'Transporte para Cachorro', 'transporte', 'cachorros', '/cachorros/transporte',
  'Caixa de Transporte e Viagem para Cachorro | MaxPet',
  'Ofertas de caixas de transporte, assentos de carro, capas de banco e cintos de segurança para cachorro na Shopee com nota 4,5+.',
  'Transporte para Cachorro',
  'Tudo para levar seu cão com segurança em consultas, passeios e viagens de carro ou avião.',
  'Confira o peso suportado, ventilação lateral e travas metálicas ou reforçadas conforme o porte do cão.',
  '[{"q":"Como escolher o tamanho da caixa de transporte?","a":"O cão deve conseguir ficar em pé, dar uma volta completa sobre si mesmo e deitar confortavelmente dentro da caixa."}]',
  '["caixa de transporte para cachorro","capa banco carro pet","cinto de segurança cachorro"]',
  3, 1, 24
),
(
  (SELECT id FROM categorias WHERE slug='alimentacao-e-petiscos' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='alimentacao-pet' LIMIT 1),
  'cao', 'Comedouros para Cachorro', 'comedouros', 'cachorros', '/cachorros/comedouros',
  'Comedouros para Cachorro: Lento, Elevado e Inox | MaxPet',
  'Compare comedouro lento, elevado, duplo em inox e bebedouro para cachorro em oferta na Shopee Brasil com preços verificados.',
  'Comedouros para Cachorro',
  'Modelos antiengasgo, elevados para ergonomia, aço inox e tigelas portáteis para cães de todos os portes.',
  'Prefira aço inox ou cerâmica para facilitar a higienização e reduzir acúmulo de bactérias.',
  '[{"q":"Comedouro lento realmente ajuda?","a":"Sim. Os obstáculos internos desaceleram a ingestão da ração, ajudando a reduzir engasgos e desconforto digestivo em cães apressados."}]',
  '["comedouro para cachorro","comedouro lento cachorro","comedouro elevado pet"]',
  3, 1, 25
),
(
  (SELECT id FROM categorias WHERE slug='transporte-e-viagem-pet' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='transporte-e-viagem-pet' LIMIT 1),
  'cao', 'Cercados e Grades para Cachorro', 'cercados', 'cachorros', '/cachorros/cercados',
  'Cercados e Grades Portão para Cachorro | MaxPet',
  'Ofertas de cercados dobráveis, grades de portão e barreiras de segurança para cachorro em casa na Shopee com avaliação 4,5+.',
  'Cercados e Grades para Cachorro',
  'Soluções práticas para delimitar espaços, adaptar filhotes e aumentar a segurança em casa ou apartamento.',
  'Verifique altura, largura da barra e sistema de pressão antes de instalar em portas ou corredores.',
  '[{"q":"Cercado substitui a supervisão?","a":"Ajuda na adaptação e segurança, mas filhotes ainda precisam de supervisão periódica e brinquedos seguros dentro da área."}]',
  '["cercado para cachorro","grade portão pet","cercado dobrável pet"]',
  3, 1, 26
),
(
  (SELECT id FROM categorias WHERE slug='camas-e-passeio' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='produtos-para-gatos' LIMIT 1),
  'gato', 'Camas e Tocas para Gatos', 'camas', 'gatos', '/gatos/camas',
  'Camas, Tocas Iglu e Redes para Gatos | MaxPet',
  'Compare camas para gatos, tocas iglu, redes de janela e almofadas em oferta na Shopee Brasil com preços monitorados diariamente.',
  'Camas e Tocas para Gatos',
  'Opções quentinhas, laváveis e elevadas pensadas no conforto e segurança dos felinos.',
  'Gatos adoram tocas fechadas no frio e redes de janela ensolaradas para observar o movimento externo.',
  '[{"q":"Onde colocar a cama do gato?","a":"Prefira locais calmos, elevados e longe da caixa de areia para maior aceitação do felino."}]',
  '["cama para gatos","toca iglu gato","rede gato janela"]',
  3, 1, 27
),
(
  (SELECT id FROM categorias WHERE slug='transporte-e-viagem-pet' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='transporte-e-viagem-pet' LIMIT 1),
  'gato', 'Mochilas e Transporte para Gatos', 'mochilas-transporte', 'gatos', '/gatos/mochilas-transporte',
  'Mochila e Caixa de Transporte para Gatos | MaxPet',
  'Ofertas de mochilas panorâmicas, bolsas respiráveis e caixas de transporte para gatos na Shopee com nota mínima 4,5.',
  'Mochilas e Transporte para Gatos',
  'Transporte ventilado e seguro para idas ao veterinário e deslocamentos curtos com seu gato.',
  'Priorize modelos com boa ventilação cruzada, base firme e trava interna para prender à coleira.',
  '[{"q":"Mochila transparente é segura no calor?","a":"Escolha modelos com múltiplas entradas de ar e evite exposição direta ao sol em dias quentes."}]',
  '["mochila para transportar gato","caixa de transporte gato","bolsa transporte gato"]',
  3, 1, 28
),
(
  (SELECT id FROM categorias WHERE slug='brinquedos-pet' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='produtos-para-gatos' LIMIT 1),
  'gato', 'Túneis e Nichos para Gatos', 'tuneis-e-nichos', 'gatos', '/gatos/tuneis-e-nichos',
  'Túneis, Prateleiras e Nichos para Gatos | MaxPet',
  'Ofertas de túneis dobráveis, nichos MDF e prateleiras para enriquecimento ambiental de gatos na Shopee Brasil.',
  'Túneis e Nichos para Gatos',
  'Peças de gatificação para estimular instinto de caça, esconderijo e verticalização em apartamentos.',
  'Verifique o peso suportado e buchas recomendadas antes de fixar nichos e prateleiras na parede.',
  '[{"q":"Por que verticalizar o ambiente para gatos?","a":"Gatos se sentem mais seguros observando de cima, o que reduz estresse e disputa de território em casas com mais de um felino."}]',
  '["túnel para gatos","nichos para gatos","prateleira para gato"]',
  3, 1, 29
),
(
  (SELECT id FROM categorias WHERE slug='alimentacao-e-petiscos' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='produtos-para-gatos' LIMIT 1),
  'gato', 'Sachês e Petiscos para Gatos', 'saches', 'gatos', '/gatos/saches',
  'Sachês, Patês e Petiscos para Gatos | MaxPet',
  'Compare kits de sachês, Churu, patês e petiscos para gatos em oferta na Shopee Brasil com preço monitorado diariamente.',
  'Sachês e Petiscos para Gatos',
  'Rações úmidas e petiscos palatáveis que ajudam na hidratação diária e no reforço positivo dos gatos.',
  'Compare o preço por unidade no kit e observe indicações para gatos castrados, filhotes ou adultos.',
  '[{"q":"Ração úmida ajuda na hidratação?","a":"Sim. Sachês possuem alto teor de água e complementam a ingestão hídrica diária do gato."}]',
  '["sachê para gatos","kit de sachês para gatos","churu gato","petisco gato"]',
  3, 1, 30
),
(
  (SELECT id FROM categorias WHERE slug='roupas-e-acessorios-pet' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='roupas-e-acessorios-pet' LIMIT 1),
  'todos', 'Roupas e Acessórios Pet', 'roupas-e-acessorios', NULL, '/roupas-e-acessorios',
  'Roupas e Acessórios Pet em Oferta na Shopee | MaxPet',
  'Encontre roupas, bandanas, laços, capas de chuva e acessórios pet com desconto verificado na Shopee Brasil.',
  'Roupas e Acessórios Pet',
  'Conforto, estilo e proteção para todas as estações do ano para cães e gatos.',
  'Confira sempre a tabela de medidas do vendedor e prefira acabamentos sem peças soltas que o pet possa mastigar.',
  '[{"q":"Quais acessórios são úteis o ano inteiro?","a":"Bandanas leves, capas de chuva, mantas laváveis e medalhas de identificação são úteis em qualquer estação."}]',
  '["roupas pet","acessórios para pet","bandana pet","capa de chuva pet"]',
  3, 1, 31
),
(
  (SELECT id FROM categorias WHERE slug='transporte-e-viagem-pet' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='transporte-e-viagem-pet' LIMIT 1),
  'todos', 'Transporte e Viagem Pet', 'transporte-e-viagem', NULL, '/transporte-e-viagem',
  'Transporte e Viagem Pet: Caixas e Bolsas | MaxPet',
  'Compare caixas de transporte, mochilas, capas de banco, assentos de carro e cercados pet em oferta na Shopee Brasil.',
  'Transporte e Viagem Pet',
  'Equipamentos essenciais para deslocamentos seguros e confortáveis com cães, gatos e pequenos animais.',
  'Antes de viajar, adapte o pet à caixa de transporte alguns dias antes usando petiscos e mantas com cheiro familiar.',
  '[{"q":"Como transportar pet com segurança no carro?","a":"Use caixa de transporte presa ao cinto ou assento próprio combinado com cinto de segurança ligado ao peitoral, nunca à coleira de pescoço."}]',
  '["transporte pet","viagem com pet","caixa de transporte pet","mochila pet"]',
  3, 1, 32
),
(
  (SELECT id FROM categorias WHERE slug='banho-e-tosa-profissional' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='banho-e-tosa-profissional' LIMIT 1),
  'todos', 'Banho e Tosa Profissional', 'banho-e-tosa', NULL, '/banho-e-tosa',
  'Banho e Tosa: Máquinas, Sopradores e Kits | MaxPet',
  'Ofertas de máquinas de tosa, sopradores pet, tesouras, rasqueadeiras e shampoos profissionais em galão na Shopee.',
  'Banho e Tosa Profissional',
  'Ferramentas para cuidados de pelagem em casa ou em banho e tosa profissional com excelente custo-benefício.',
  'Compare potência, nível de ruído e facilidade de encontrar lâminas de reposição ao escolher máquinas e sopradores.',
  '[{"q":"Máquina de tosa humana serve para cachorro?","a":"Não é o ideal. A pelagem pet é mais densa e exige lâminas e motor apropriados para evitar puxões e superaquecimento."}]',
  '["banho e tosa","máquina de tosa profissional","soprador pet","kit banho e tosa"]',
  3, 1, 33
),
(
  (SELECT id FROM categorias WHERE slug='saude-e-bem-estar' LIMIT 1),
  (SELECT id FROM seo_clusters WHERE slug='saude-e-bem-estar-pet' LIMIT 1),
  'todos', 'Saúde e Bem-Estar Pet', 'saude-e-bem-estar', NULL, '/saude-e-bem-estar',
  'Saúde Pet: Antipulgas, Vermífugos e Cuidados | MaxPet',
  'Compare preços de antipulgas, vermífugos, suplementos e produtos de cuidado preventivo pet na Shopee com avaliação 4,5+.',
  'Saúde e Bem-Estar Pet',
  'Seleção de produtos de prevenção e bem-estar para cães e gatos. Consulte sempre um médico-veterinário antes de administrar.',
  'Verifique peso indicado na embalagem, validade e reputação da loja antes de finalizar a compra.',
  '[{"q":"Posso medicar meu pet por conta própria?","a":"Não. Antipulgas, vermífugos e suplementos devem respeitar bula, faixa de peso e recomendação do médico-veterinário."}]',
  '["saúde pet","antipulgas cachorro","vermífugo pet","suplemento pet"]',
  3, 1, 34
)
ON DUPLICATE KEY UPDATE
  `categoria_id` = VALUES(`categoria_id`),
  `cluster_id` = VALUES(`cluster_id`),
  `nome` = VALUES(`nome`),
  `meta_title` = VALUES(`meta_title`),
  `meta_description` = VALUES(`meta_description`),
  `h1` = VALUES(`h1`),
  `intro_texto` = VALUES(`intro_texto`),
  `guia_resumo` = VALUES(`guia_resumo`),
  `faq_json` = VALUES(`faq_json`),
  `keywords_json` = VALUES(`keywords_json`),
  `ativo` = 1;
