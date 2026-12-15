<?php
/**
 * MaxPet — tools/seed_editorial_geo.php
 * Enriquece guias curtos já publicados e publica 15 conteúdos prioritários de alta demanda
 * com estrutura completa GEO/AEO (resposta direta, critérios, tabela comparativa, FAQ e fontes).
 *
 * Uso CLI:
 *   php tools/seed_editorial_geo.php --token=SEU_TOKEN
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Execute via CLI.\n");
}

require_once __DIR__ . '/../config/config.php';

$opts = getopt('', ['token:']);
$token = $opts['token'] ?? '';
if (!hash_equals((string) CRON_TOKEN, (string) $token)) {
    fwrite(STDERR, "Token inválido. Use --token=SEU_TOKEN\n");
    exit(1);
}

$pdo = getPDO();
$agora = date('Y-m-d H:i:s');

$itens = [
    [
        'slug' => 'como-escolher-uma-cama-para-cachorro',
        'resumo_direto' => 'Para escolher a cama certa para cachorro, meça o animal deitado de ponta a ponta e some 15 cm de folga. Prefira capa removível com zíper, enchimento firme que não afunde e fundo impermeável antiderrapante. Cães idosos ou de grande porte se beneficiam de colchonetes ortopédicos.',
        'conteudo_html' => '<h2>Critérios objetivos para acertar no tamanho e no material</h2>
<p>Uma cama apertada força a coluna do cão; grande demais perde o efeito de acolhimento. Antes de comprar na Shopee, confira as medidas externas e internas na descrição do vendedor e compare com o comprimento do seu pet.</p>
<ul>
  <li><strong>Enchimento e sustentação:</strong> fibra siliconada mantém maciez para cães leves; espuma ortopédica D28 ou superior evita que cães pesados encostem as articulações no chão frio.</li>
  <li><strong>Praticidade na higienização:</strong> zíper lateral para retirar os refis permite lavar a capa na máquina sem deformar o enchimento.</li>
  <li><strong>Fundo impermeável:</strong> essencial em pisos frios, áreas externas cobertas ou para cães filhotes em adaptação.</li>
</ul>
<h2>Qual modelo escolher por perfil de cão?</h2>
<p>Cães que gostam de se encolher preferem camas tipo ninho com bordas altas; cães calorentos ou de porte grande dormem melhor em colchonetes planos e respiráveis. Confira ofertas atualizadas em <a href="/cachorros/camas">camas para cachorro</a>.</p>',
        'tabela' => [
            'colunas' => ['Perfil do Cão', 'Modelo Indicado', 'Material Recomendado'],
            'linhas' => [
                ['Porte pequeno / friorento', 'Cama ninho com borda alta', 'Soft, pelúcia ou suede com zíper'],
                ['Porte médio / ativo', 'Cama retangular reforçada', 'Gorgurinho ou sarja resistente'],
                ['Grande porte / idoso', 'Colchonete ortopédico plano', 'Espuma firme + capa impermeável'],
            ],
        ],
        'faq' => [
            ['q' => 'Como calcular o tamanho ideal da cama para cachorro?', 'a' => 'Meça do focinho até a base da cauda com o cachorro esticado de lado e adicione 15 cm a 20 cm.'],
            ['q' => 'Cama impermeável esquenta muito?', 'a' => 'Quando apenas a base inferior é em bagum impermeável e o tecido superior é algodão ou gorgurinho, a ventilação permanece confortável.'],
            ['q' => 'Com que frequência lavar a capa da cama?', 'a' => 'Lave a cada 7 a 15 dias com sabão neutro sem perfume forte para reduzir ácaros e odores.'],
        ],
        'fontes' => ['Curadoria técnica de especificações e avaliações de compradores na Shopee Brasil (MaxPet).'],
    ],
    [
        'slug' => 'tapete-higienico-lavavel-ou-descartavel',
        'resumo_direto' => 'O tapete higiênico descartável oferece praticidade máxima sem lavagem e controla odores com gel absorvente, sendo ótimo para rotina corrida e viagens. Já o tapete lavável reduz o custo mensal em longo prazo e gera menos lixo, exigindo troca frequente e lavagem semanal.',
        'conteudo_html' => '<h2>Quando o descartável compensa mais?</h2>
<p>Para tutores com pouco tempo, apartamentos sem área de serviço ampla ou cães que usam o tapete várias vezes ao dia, o descartável com carvão ativado ou gel absorvente evita acúmulo de odor e trabalho de lavagem. Veja opções com preço por unidade calculado em <a href="/cachorros/tapetes-higienicos">tapetes higiênicos para cachorro</a>.</p>
<h2>Quando vale investir no tapete lavável?</h2>
<p>O tapete lavável (geralmente em 3 ou 4 camadas com base impermeável) se paga em cerca de 2 a 3 meses quando usado com 2 ou 3 unidades em revezamento, sendo excelente também para cães que rasgam tapetes de papel.</p>',
        'tabela' => [
            'colunas' => ['Critério', 'Tapete Descartável', 'Tapete Lavável'],
            'linhas' => [
                ['Praticidade diária', 'Alta (usou, descartou)', 'Média (requer enxágue e máquina)'],
                ['Custo em 6 meses', 'Recorrente por pacote', 'Menor após investimento inicial'],
                ['Risco de rasgar', 'Médio em filhotes mordedores', 'Baixo (costura têxtil reforçada)'],
            ],
        ],
        'faq' => [
            ['q' => 'Quantos tapetes laváveis preciso ter para revezar?', 'a' => 'O ideal é manter pelo menos 3 unidades: uma em uso, uma secando e uma limpa de reserva.'],
            ['q' => 'Tapete descartável 60x50 cm serve para qual porte?', 'a' => 'Atende bem cães de pequeno porte até 10 kg; para porte médio ou grande prefira tamanhos 80x60 cm ou maiores.'],
            ['q' => 'Posso usar sanitário plástico por baixo?', 'a' => 'Sim, a grade plástica ajuda cães que costumam morder ou arrastar o tapete pela casa.'],
        ],
        'fontes' => ['Comparativo de rendimento e avaliações de tutores no catálogo MaxPet.'],
    ],
    [
        'slug' => 'coleira-ou-peitoral-quais-as-diferencas',
        'resumo_direto' => 'A coleira tradicional serve para identificação diária com plaquinha e cães que já andam sem puxar. O peitoral distribui a tração pelo tórax e evita pressão na traqueia e na cervical, sendo a opção mais segura para passeios, especialmente em cães pequenos, braquicefálicos ou que puxam a guia.',
        'conteudo_html' => '<h2>Por que o peitoral é preferido nos passeios?</h2>
<p>Puxões bruscos na coleira de pescoço concentram força diretamente na traqueia e nas vértebras cervicais. Modelos de peitoral em H ou antipuxão (com argola frontal no peito) oferecem controle mais gentil e ergonômico. Confira modelos avaliados em <a href="/cachorros/peitorais">peitorais para cachorro</a>.</p>
<h2>Qual o papel da coleira no dia a dia?</h2>
<p>A <a href="/cachorros/coleiras">coleira para cachorro</a> continua indispensável para manter a plaquinha de identificação com telefone do tutor em casa e nos passeios, além de ser útil para treinos avançados sem tração.</p>',
        'tabela' => [
            'colunas' => ['Uso', 'Melhor Escolha', 'Motivo Principal'],
            'linhas' => [
                ['Identificação em casa', 'Coleira leve com plaquinha', 'Conforto contínuo e segurança se escapar'],
                ['Passeio de cão que puxa', 'Peitoral antipuxão ou tipo H', 'Redireciona o corpo sem pressionar o pescoço'],
                ['Cães braquicefálicos (Pug, Shih-tzu)', 'Peitoral ergonômico', 'Protege vias aéreas sensíveis'],
            ],
        ],
        'faq' => [
            ['q' => 'Qual a folga correta ao ajustar coleira ou peitoral?', 'a' => 'Deve caber confortavelmente dois dedos entre a fita e o corpo do cachorro, sem apertar e sem permitir que escape pela cabeça.'],
            ['q' => 'Peitoral tipo colete ou tipo H: qual escolher?', 'a' => 'O tipo H costuma ser mais fresco e respeita melhor o movimento dos ombros; o colete agrada tutores de cães muito pequenos no frio.'],
            ['q' => 'Cachorro filhote já pode usar peitoral?', 'a' => 'Sim, após o protocolo vacinal liberado pelo veterinário para passeios externos, começando a adaptação dentro de casa.'],
        ],
        'fontes' => ['Boas práticas de manejo e ergonomia canina; consulte sempre seu médico-veterinário ou adestrador.'],
    ],
    [
        'slug' => 'o-que-comprar-para-um-cachorro-filhote',
        'resumo_direto' => 'O enxoval essencial para cachorro filhote inclui ração específica para filhotes, dois comedouros pesados ou de inox, tapetes higiênicos, cama lavável, coleira com identificação, brinquedos mordedores adequados à dentição e itens de higiene suave. Evite excessos antes de conhecer o tamanho e os hábitos do filhote.',
        'conteudo_html' => '<h2>Checklist enxuto para os primeiros 30 dias</h2>
<p>Os primeiros dias em casa exigem previsibilidade e segurança. Priorize itens fáceis de limpar e resistentes a mordidas da troca de dentes.</p>
<ul>
  <li><strong>Alimentação:</strong> <a href="/cachorros/racoes">ração para filhotes</a> compatível com o porte (pequeno, médio ou grande) e potes de aço inox fáceis de higienizar.</li>
  <li><strong>Higiene:</strong> <a href="/cachorros/tapetes-higienicos">tapetes higiênicos</a> para delimitar o espaço sanitário e lenços/shampoo próprio para filhotes.</li>
  <li><strong>Conforto e enriquecimento:</strong> <a href="/cachorros/camas">cama lavável</a> e <a href="/cachorros/brinquedos">mordedores de borracha</a> para aliviar a coceira gengival sem destruir móveis.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Categoria', 'Item Essencial', 'Dica de Compra'],
            'linhas' => [
                ['Alimentação', 'Ração filhote + 2 potes inox', 'Prefira base antiderrapante'],
                ['Higiene', 'Tapete higiênico + cata-caca', 'Compre pacote econômico de 30 ou 50 un.'],
                ['Enriquecimento', 'Mordedor macio / recheável', 'Evite peças pequenas que possam ser engolidas'],
            ],
        ],
        'faq' => [
            ['q' => 'Qual brinquedo dar para filhote que morde tudo?', 'a' => 'Mordedores de borracha macia ou nylon próprio para filhotes e brinquedos recheáveis com pasta ou ração úmida.'],
            ['q' => 'Quando dar o primeiro banho no filhote?', 'a' => 'Converse com o veterinário; em geral, banhos completos só ocorrem após as vacinas iniciais, usando lenços pet ou banho a seco antes disso.'],
            ['q' => 'Vale comprar cama gigante pensando no tamanho adulto?', 'a' => 'Não muito grande no início; uma cama proporcional ou colchonete fácil de lavar evita que o filhote use o canto da cama como banheiro.'],
        ],
        'fontes' => ['Guia de primeiros cuidados MaxPet. Vacinação e vermifugação devem ser orientadas por médico-veterinário.'],
    ],
    [
        'slug' => 'comedouro-automatico-para-gatos-vale-a-pena',
        'resumo_direto' => 'O comedouro automático para gatos vale a pena para tutores que passam horas fora de casa, precisam manter horários fixos de refeição ou controlam porções de gatos com sobrepeso. Modelos com tigela de aço inox, bateria de reserva e vedação contra formigas são os mais confiáveis no dia a dia.',
        'conteudo_html' => '<h2>Vantagens reais e limitações do alimentador automático</h2>
<p>Gatos gostam de rotina previsível e pequenas porções ao longo do dia. Um dispensador programável evita que o gato devore toda a ração de manhã ou acorde o tutor de madrugada pedindo comida. Confira modelos disponíveis em <a href="/tecnologia-pet">Tecnologia Pet</a>.</p>
<ul>
  <li><strong>Pontos positivos:</strong> controle exato em gramas por refeição, alimentação pontual e redução de ansiedade alimentar.</li>
  <li><strong>Limitações:</strong> funciona apenas com ração seca (grãos regulares), exige limpeza periódica do reservatório e não substitui supervisão humana em viagens longas.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Recurso', 'O que Verificar', 'Por que Importa'],
            'linhas' => [
                ['Tigela removível', 'Aço inox', 'Evita acne felina e facilita lavagem diária'],
                ['Energia dupla', 'Tomada USB + pilhas', 'Garante refeições mesmo se faltar luz'],
                ['Vedação da tampa', 'Anel de silicone + sílica', 'Mantém a ração crocante e sem formigas'],
            ],
        ],
        'faq' => [
            ['q' => 'Comedouro automático substitui pet sitter em viagens?', 'a' => 'Não. Em ausências acima de 24h é essencial ter alguém checando água, caixa de areia e o funcionamento do aparelho.'],
            ['q' => 'Posso colocar ração úmida ou sachê?', 'a' => 'A maioria dos alimentadores de reservatório é apenas para ração seca; sachê estraga fora da refrigeração, salvo bandejas próprias com gelo.'],
            ['q' => 'Vale pagar mais por versão com Wi-Fi e câmera?', 'a' => 'Ajuda se você precisa ajustar horários pelo celular ou verificar se o gato comeu, mas modelos programáveis com visor já resolvem o básico.'],
        ],
        'fontes' => ['Comparativo de recursos técnicos de alimentadores pet (MaxPet).'],
    ],
    [
        'slug' => 'melhores-achadinhos-pet-da-shopee',
        'resumo_direto' => 'Os melhores achadinhos pet da Shopee combinam preço acessível (geralmente abaixo de R$ 60), avaliação mínima de 4,5 estrelas e utilidade prática real, como luvas tira-pelos, comedouros elevados, brinquedos interativos, bolsas de transporte dobráveis e organizadores de passeio.',
        'conteudo_html' => '<h2>Como separar achadinho útil de produto frágil?</h2>
<p>Na Shopee Brasil existem milhares de acessórios baratos, mas nem todos têm boa durabilidade. Nossa curadoria em <a href="/achadinhos">Achadinhos Pet</a> e <a href="/ofertas/ate-50">Produtos Pet até R$ 50</a> filtra itens com histórico consistente de vendas e boa nota.</p>
<ul>
  <li><strong>Higiene econômica:</strong> luvas de silicone tira-pelos, pás coletoras de areia e escovas a vapor ou autolimpantes.</li>
  <li><strong>Enriquecimento barato:</strong> tapetes de lamber (lick mat), bolinhas com guizo, varinhas de penas para gatos e túneis dobráveis.</li>
  <li><strong>Passeio prático:</strong> garrafinhas bebedouro portáteis, dispensers de saquinho cata-caca e comedouros retráteis de silicone.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Faixa de Preço', 'Exemplos de Achadinhos', 'Onde Explorar'],
            'linhas' => [
                ['Até R$ 50', 'Luva tira-pelos, varinha gato, cata-caca, tapete lambedor', '/ofertas/ate-50'],
                ['Até R$ 100', 'Fontes simples, arranhador papelão, camas P/M, peitorais', '/ofertas/ate-100'],
                ['Até R$ 200', 'Arranhadores torre, camas grandes, kits de ração', '/ofertas/ate-200'],
            ],
        ],
        'faq' => [
            ['q' => 'Como evitar falsificações ou itens de baixa qualidade na Shopee?', 'a' => 'Prefira lojas com nota acima de 4,7, leia avaliações com fotos reais de compradores brasileiros e desconfie de preços muito abaixo do mercado em medicamentos e rações.'],
            ['q' => 'Os preços dos achadinhos mudam todo dia?', 'a' => 'Sim. Cupons e ofertas relâmpago da Shopee alteram o valor com frequência; o MaxPet atualiza o monitoramento diariamente.'],
            ['q' => 'Qual a diferença entre Achadinhos e Mais Vendidos?', 'a' => 'Achadinhos prioriza acessórios úteis até R$ 60 com ótimo custo-benefício; Mais Vendidos ranqueia todo o catálogo por volume comprovado de vendas.'],
        ],
        'fontes' => ['Critérios de curadoria editorial e monitoramento via Shopee Affiliate Open API (MaxPet).'],
    ],
    // --- 15 Novos Guias, Comparativos e Artigos publicados ---
    [
        'slug' => 'qual-a-melhor-areia-higienica-para-gatos',
        'resumo_direto' => 'A melhor areia higiênica para gatos depende do equilíbrio entre controle de odor, formação de torrões e aceitação do felino. Areias biodegradáveis de mandioca e milho lideram em rendimento e limpeza sem poeira; a bentonita oferece torrão firme com menor custo inicial; e a sílica exige menos trocas.',
        'conteudo_html' => '<h2>Comparando os principais tipos de areia para gatos</h2>
<p>Gatos são exigentes com textura e cheiro na caixa de areia. Trocas bruscas podem causar rejeição ao banheiro. Veja as opções em destaque na seção <a href="/gatos/areia-higienica">areia higiênica para gatos</a>.</p>
<ul>
  <li><strong>Biodegradável (mandioca/milho):</strong> forma torrões rápidos, levanta pouca poeira e facilita observar alterações na cor da urina.</li>
  <li><strong>Bentonita / argila fina:</strong> custo por kg acessível e ótima formação de torrões, porém tende a ser mais pesada e gerar mais pó.</li>
  <li><strong>Cristais de sílica:</strong> absorve a urina e neutraliza o odor sem formar torrões, sendo prática para quem prefere apenas recolher as fezes diariamente.</li>
  <li><strong>Granulado de madeira:</strong> opção econômica e sustentável que vira pó úmido quando molhada, funcionando melhor em caixas peneira.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Tipo de Areia', 'Torrão', 'Poeira', 'Custo-Benefício'],
            'linhas' => [
                ['Mandioca / Milho', 'Muito firme', 'Muito baixa', 'Alto rendimento'],
                ['Bentonita Fina', 'Firme', 'Média', 'Barata na compra'],
                ['Sílica Cristal', 'Não forma', 'Baixa', 'Praticidade'],
                ['Granulado de Madeira', 'Desfaz em pó', 'Baixa', 'Mais econômica'],
            ],
        ],
        'faq' => [
            ['q' => 'Areia biodegradável pode ser descartada no vaso sanitário?', 'a' => 'Mesmo quando o fabricante indica descarte gradual, evite jogar grandes volumes no vaso para não entupir encanamentos antigos; o descarte em saco plástico é mais seguro.'],
            ['q' => 'Qual areia gera menos cheiro em apartamento?', 'a' => 'Areias biodegradáveis finas (mandioca/milho) com remoção dos torrões duas vezes ao dia e caixa bem ventilada têm excelente controle de odor.'],
            ['q' => 'Como trocar o tipo de areia sem o gato estranhar?', 'a' => 'Misture 25% da areia nova com 75% da antiga na primeira semana e aumente gradualmente.'],
        ],
        'fontes' => ['Análise comparativa de rendimento e conforto felino MaxPet.'],
    ],
    [
        'slug' => 'melhores-brinquedos-interativos-para-gatos',
        'resumo_direto' => 'Os melhores brinquedos interativos para gatos simulam o ciclo natural de caça (espreitar, perseguir, capturar). Varinhas com penas, bolinhas com rolamento automático, túneis dobráveis e brinquedos com catnip gastam energia acumulada, reduzem o estresse e ajudam a prevenir arranhaduras em móveis.',
        'conteudo_html' => '<h2>Como escolher brinquedos que realmente prendem a atenção do gato</h2>
<p>Gatos se entediam rápido com brinquedos parados no chão. Alternar estímulos e guardar parte dos brinquedos em rodízio mantém o interesse alto. Explore opções em <a href="/gatos/brinquedos">brinquedos para gatos</a>.</p>
<ul>
  <li><strong>Varinhas com penas ou fitas:</strong> promovem interação direta com o tutor e permitem que o gato salte e conclua a "caça" ao morder a presa no final da brincadeira.</li>
  <li><strong>Bolinhas elétricas e torres de bolinha:</strong> mantêm estímulo visual e motor quando o tutor está ocupado, especialmente em apartamentos.</li>
  <li><strong>Túneis e tapetes de atividade:</strong> funcionam como esconderijo estratégico e ampliam o enriquecimento ambiental vertical e horizontal.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Tipo de Brinquedo', 'Estímulo Principal', 'Indicação'],
            'linhas' => [
                ['Varinha com penas', 'Caça conduzida pelo tutor', 'Todos os gatos, 10–15 min/dia'],
                ['Torre com bolinhas', 'Raciocínio e patas', 'Gatos de apartamento'],
                ['Bolinha automática USB', 'Movimento imprevisível', 'Gatos jovens e ativos'],
            ],
        ],
        'faq' => [
            ['q' => 'Laser faz mal para gatos?', 'a' => 'Pode gerar frustração se o gato nunca conseguir capturar nada. Sempre finalize a brincadeira direcionando o ponto para um brinquedo físico ou petisco.'],
            ['q' => 'Catnip funciona em todos os felinos?', 'a' => 'Cerca de 50% a 70% dos gatos adultos respondem ao catnip por fator genético; filhotes muito novos costumam não reagir.'],
            ['q' => 'Qual brinquedo deixar sozinho com segurança?', 'a' => 'Prefira torres de trilho fechado, túneis sem fios soltos e pelúcias costuradas sem botões ou olhos plásticos que possam se soltar.'],
        ],
        'fontes' => ['Princípios de enriquecimento ambiental felino (AAFP / curadoria MaxPet).'],
    ],
    [
        'slug' => 'o-que-comprar-antes-de-adotar-um-gato',
        'resumo_direto' => 'Antes de adotar um gato, providencie telas de proteção em janelas e sacadas, duas caixas de areia grandes, areia higiênica, potes rasos de cerâmica ou inox para comida e água, caixa de transporte segura, arranhador resistente e ração adequada à idade.',
        'conteudo_html' => '<h2>Itens de segurança e bem-estar indispensáveis na chegada</h2>
<p>Gatos recém-adotados precisam de um ambiente seguro e previsível nos primeiros dias. A proteção física de janelas vem antes de qualquer acessório estético.</p>
<ul>
  <li><strong>Segurança:</strong> rede/tela de proteção instalada em todas as aberturas e caixa de transporte rígida para idas ao veterinário.</li>
  <li><strong>Higiene:</strong> <a href="/gatos/caixas-de-areia">caixa de areia espaçosa</a> (pelo menos 1,5x o tamanho do gato) + <a href="/gatos/areia-higienica">areia higiênica</a>.</li>
  <li><strong>Hidratação e comida:</strong> potes largos para não encostar os bigodes e <a href="/gatos/fontes-de-agua">fonte de água para gatos</a> para estimular a ingestão hídrica.</li>
  <li><strong>Comportamento:</strong> <a href="/gatos/arranhadores">arranhador vertical ou de papelão</a> posicionado perto de áreas de descanso.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Prioridade', 'Item', 'Observação Prática'],
            'linhas' => [
                ['Obrigatória', 'Tela de proteção + caixa de transporte', 'Previne quedas e fugas no trajeto'],
                ['Essencial', 'Caixa de areia + pá + areia', 'Regra geral: nº de gatos + 1 caixa'],
                ['Rotina', 'Potes rasos + arranhador + brinquedos', 'Reduz estresse de adaptação'],
            ],
        ],
        'faq' => [
            ['q' => 'Por que potes fundos incomodam alguns gatos?', 'a' => 'Os bigodes (vibrissas) são muito sensíveis; tigelas rasas e largas evitam a fadiga de bigodes durante a refeição.'],
            ['q' => 'Preciso comprar fonte de água logo no começo?', 'a' => 'Não é obrigatório no dia 1, mas ter potes de água fresca em dois cômodos ou uma fonte ajuda muito a prevenir problemas urinários.'],
            ['q' => 'Qual o tamanho mínimo da caixa de areia?', 'a' => 'O gato deve conseguir entrar, girar 360° e cavar confortavelmente sem encostar nas paredes.'],
        ],
        'fontes' => ['Checklist de adoção responsável MaxPet.'],
    ],
    [
        'slug' => 'caixa-de-areia-autolimpante-vantagens-e-desvantagens',
        'resumo_direto' => 'A caixa de areia autolimpante economiza tempo ao peneirar dejetos automaticamente após cada uso e reduz odores em apartamentos. Como desvantagens, exige investimento alto, funciona melhor apenas com areia aglomerante fina, ocupa bastante espaço e ainda requer esvaziamento da gaveta e limpeza periódica.',
        'conteudo_html' => '<h2>Para quem a caixa automática realmente faz sentido?</h2>
<p>Tutores com dois ou mais gatos, pouco tempo ao longo do dia ou rotina de trabalho fora de casa sentem grande ganho na higiene diária. Compare valores em <a href="/tecnologia-pet">Tecnologia Pet</a> e <a href="/gatos/caixas-de-areia">caixas de areia para gatos</a>.</p>
<ul>
  <li><strong>Prós:</strong> areia sempre peneirada, menor desperdício quando o torrão é firme e menos odor acumulado.</li>
  <li><strong>Contras:</strong> preço elevado, necessidade de sensores de segurança confiáveis (anti-esmagamento) e incompatibilidade com granulado de madeira ou sílica grossa na maioria dos modelos.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Fator', 'Caixa Tradicional Aberta', 'Caixa Autolimpante'],
            'linhas' => [
                ['Investimento inicial', 'Baixo (R$ 40 a R$ 180)', 'Alto (acima de R$ 1.000)'],
                ['Areias compatíveis', 'Qualquer tipo', 'Aglomerantes finas (bentonita/mandioca)'],
                ['Limpeza diária', 'Manual com pá', 'Automática; esvaziar gaveta a cada 3–7 dias'],
            ],
        ],
        'faq' => [
            ['q' => 'Caixa autolimpante é segura para filhotes?', 'a' => 'Só utilize em modo automático após o filhote atingir o peso mínimo indicado pelo fabricante do sensor (em geral 1,5 kg).'],
            ['q' => 'Qual areia usar na caixa automática?', 'a' => 'Use areias de grãos finos que formam torrão rápido e firme para não passar pela grade peneiradora.'],
            ['q' => 'Ela elimina a necessidade de lavar a caixa?', 'a' => 'Não. O tambor interno precisa ser lavado e higienizado completamente a cada 2 a 4 semanas.'],
        ],
        'fontes' => ['Análise técnica de caixas inteligentes e manuais de sensores pet (MaxPet).'],
    ],
    [
        'slug' => 'como-escolher-um-tapete-higienico-para-cachorro',
        'resumo_direto' => 'Para escolher um tapete higiênico para cachorro, observe principalmente as medidas em centímetros (60x50 cm para cães pequenos; 80x60 cm para médios e grandes), a quantidade de camadas com gel absorvente, abas laterais antivazamento e adesivos de fixação no piso ou parede.',
        'conteudo_html' => '<h2>Os 4 detalhes que diferenciam um bom tapete higiênico</h2>
<p>Nem todo pacote barato compensa: tapetes finos demais deixam poças e exigem troca dobrada no dia. Compare o preço por unidade e o tamanho útil em <a href="/cachorros/tapetes-higienicos">tapetes higiênicos para cachorro</a>.</p>
<ol>
  <li><strong>Área absorvente real:</strong> verifique se a medida anunciada inclui as abas plásticas ou apenas a manta central.</li>
  <li><strong>Capacidade em ml / camadas:</strong> modelos de 5 ou 6 camadas com polímero superabsorvente secam mais rápido e evitam patas molhadas.</li>
  <li><strong>Fitas adesivas:</strong> essenciais para manter o tapete fixo quando o cachorro gira antes de fazer xixi (e na parede para machos que levantam a pata).</li>
</ol>',
        'tabela' => [
            'colunas' => ['Porte do Cão', 'Medida Recomendada', 'Formato de Compra'],
            'linhas' => [
                ['Mini / Pequeno (até 8 kg)', '50x60 cm ou 60x60 cm', 'Pacotes de 30, 50 ou 100 un.'],
                ['Médio (9 a 20 kg)', '80x60 cm', 'Fardos econômicos de 50+ un.'],
                ['Grande / Múltiplos cães', '80x60 cm ou 90x60 cm reforçado', 'Gel extra ou modelo lavável GG'],
            ],
        ],
        'faq' => [
            ['q' => 'Atrativo canino no tapete funciona mesmo?', 'a' => 'Ajuda na fase inicial de adestramento, mas reforço positivo com petisco e posicionamento correto longe da comida são mais decisivos.'],
            ['q' => 'Tapete com carvão ativado vale a pena?', 'a' => 'Sim, o carvão ativado auxilia a neutralizar odores fortes de urina, principalmente em apartamentos fechados.'],
            ['q' => 'Como fazer o cachorro parar de rasgar o tapete?', 'a' => 'Use um sanitário plástico com grade protetora ou migre temporariamente para tapete higiênico lavável de tecido grosso.'],
        ],
        'fontes' => ['Critérios práticos de absorção e custo unitário MaxPet.'],
    ],
    [
        'slug' => 'brinquedos-para-entreter-cachorros-em-casa',
        'resumo_direto' => 'Os melhores brinquedos para entreter cachorros em casa combinam gasto de energia mental e segurança sem supervisão constante: brinquedos recheáveis de borracha resistente, tapetes de lamber, jogos de faro (snuffle mat) e mordedores de nylon ou borracha natural adequados ao porte.',
        'conteudo_html' => '<h2>Enriquecimento mental cansa mais que correr sem propósito</h2>
<p>Deixar o cão descobrir como tirar ração ou pasta de dentro de um brinquedo estimula o olfato e reduz tédio, latidos excessivos e destruição de móveis. Veja opções em <a href="/cachorros/brinquedos">brinquedos para cachorro</a>.</p>
<ul>
  <li><strong>Recheáveis de borracha densa:</strong> podem ir com ração umedecida ou petisco natural e até congelados no calor para durar mais tempo.</li>
  <li><strong>Tapetes de faro e lamber:</strong> reduzem ansiedade após passeios ou durante compromissos em casa.</li>
  <li><strong>Pelúcias e cordas:</strong> ideais para brincadeiras supervisionadas de cabo de guerra ou cães com mordida leve.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Intensidade da Mordida', 'Material Seguro', 'Evitar'],
            'linhas' => [
                ['Leve / Filhote', 'Borracha macia, pelúcia reforçada', 'Plástico fino quebradiço'],
                ['Moderada', 'Borracha natural, corda trançada', 'Bolinhas menores que a boca'],
                ['Forte / Destruidor', 'Borracha maciça de alta densidade ou nylon', 'Pelúcias com apito solto'],
            ],
        ],
        'faq' => [
            ['q' => 'Com que frequência trocar os brinquedos?', 'a' => 'Descarte imediatamente qualquer brinquedo rachado ou soltando pedaços que possam ser engolidos.'],
            ['q' => 'Brinquedos recheáveis engordam o cachorro?', 'a' => 'Basta usar parte da própria porção diária de ração umedecida no recheio para não somar calorias extras.'],
            ['q' => 'Cães idosos também precisam de brinquedos?', 'a' => 'Sim, jogos de faro de baixo impacto ajudam na cognição e no bem-estar sem forçar as articulações.'],
        ],
        'fontes' => ['Diretrizes de enriquecimento ambiental canino MaxPet.'],
    ],
    [
        'slug' => 'comedouro-lento-para-cachorro-vale-a-pena',
        'resumo_direto' => 'O comedouro lento para cachorro vale muito a pena para cães que engolem a ração em segundos. As divisórias internas obrigam o animal a comer devagar, melhoram a digestão, reduzem engasgos e gases e ajudam a prevenir quadros perigosos como torção gástrica em raças médias e grandes.',
        'conteudo_html' => '<h2>Benefícios digestivos e comportamentais</h2>
<p>Além de desacelerar a refeição de 30 segundos para 5 a 10 minutos, o comedouro lento transforma a hora da comida em estímulo cognitivo leve. Encontre modelos com ventosas e diferentes relevos em <a href="/alimentacao">alimentação pet</a>.</p>
<ul>
  <li><strong>Material seguro:</strong> silicone livre de BPA ou polipropileno espesso com base antiderrapante.</li>
  <li><strong>Nível de desafio:</strong> cães braquicefálicos (focinho achatado) precisam de canais mais largos e rasos para não se frustrar.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Tipo de Focinho / Porte', 'Modelo Indicado', 'Cuidado na Limpeza'],
            'linhas' => [
                ['Focinho curto (Pug, Buldogue)', 'Relevos baixos e canais largos', 'Lavar após toda refeição'],
                ['Focinho longo / médio-grande', 'Labirinto espiral ou alto', 'Escovinha para cantos'],
                ['Ração úmida ou natural', 'Tapete de lamber em silicone', 'Pode ir ao freezer antes de servir'],
            ],
        ],
        'faq' => [
            ['q' => 'Comedouro lento irrita o cachorro?', 'a' => 'Se for difícil demais logo de início, pode frustrar. Comece colocando ração seca em canais mais abertos e observe a adaptação.'],
            ['q' => 'Gatos também podem usar comedouro lento?', 'a' => 'Sim, existem versões rasas e largas específicas para gatos que comem rápido demais e regurgitam.'],
            ['q' => 'Qual a diferença entre comedouro lento e comedouro elevado?', 'a' => 'O lento reduz a velocidade de ingestão; o elevado melhora a postura cervical de cães altos ou idosos.'],
        ],
        'fontes' => ['Orientações de manejo alimentar preventivo MaxPet.'],
    ],
    [
        'slug' => 'comedouro-automatico-ou-tradicional-qual-escolher',
        'resumo_direto' => 'O comedouro tradicional (aço inox ou cerâmica) é mais barato, aceita ração seca e úmida e facilita a limpeza diária. O comedouro automático é superior quando o tutor trabalha fora, precisa fracionar porções exatas ou quer manter horários regulares de alimentação sem atrasos.',
        'conteudo_html' => '<h2>Qual atende melhor à sua rotina?</h2>
<p>Não existe vencedor único: muitos tutores combinam um <a href="/tecnologia-pet">comedouro automático</a> para os horários de ausência com um pote de inox tradicional para ração úmida ou petiscos frescos. Compare opções em <a href="/alimentacao">alimentação pet</a>.</p>',
        'tabela' => [
            'colunas' => ['Critério', 'Comedouro Tradicional (Inox)', 'Comedouro Automático'],
            'linhas' => [
                ['Custo inicial', 'Baixo (R$ 20 a R$ 90)', 'Médio/Alto (R$ 180 a R$ 550)'],
                ['Ração úmida / natural', 'Sim, sem restrições', 'Não recomendado (apenas seca)'],
                ['Controle de horários fora de casa', 'Depende de quem está em casa', 'Automático por timer ou Wi-Fi'],
                ['Higienização', 'Muito rápida', 'Requer desmontar funil e tigela'],
            ],
        ],
        'faq' => [
            ['q' => 'Aço inox é melhor que plástico no comedouro tradicional?', 'a' => 'Sim. O aço inox não retém odores, não arranha com facilidade e ajuda a evitar dermatites de queixo (acne felina).'],
            ['q' => 'Posso usar comedouro automático para dois pets juntos?', 'a' => 'Se um pet dominar o outro na comida, dois comedouros espaçados evitam disputas por alimento.'],
            ['q' => 'Comedouro tradicional elevado vale a pena?', 'a' => 'Para cães idosos com dor articular ou porte grande, a elevação moderada traz conforto postural — consulte seu veterinário em raças gigantes.'],
        ],
        'fontes' => ['Comparativo de usabilidade e higiene alimentar MaxPet.'],
    ],
    [
        'slug' => 'como-economizar-na-compra-de-produtos-pet',
        'resumo_direto' => 'Para economizar em produtos pet sem sacrificar qualidade, calcule o preço por kg ou por unidade em pacotes maiores, acompanhe o histórico de preços antes de comprar, use faixas de achadinhos para acessórios e priorize itens duráveis (inox, borracha densa, tapete lavável) em vez de reposições frágeis.',
        'conteudo_html' => '<h2>5 hábitos práticos para reduzir gastos mensais com seu pet</h2>
<ul>
  <li><strong>Compre pelo custo por unidade ou kg:</strong> um pacote de 100 tapetes higiênicos ou saca de 10 kg de ração costuma sair 20% a 40% mais barato por dose que pacotes pequenos (confira a data de validade e armazenamento hermético).</li>
  <li><strong>Cheque o histórico de preço:</strong> descontos de "50% off" muitas vezes partem de preço original inflado; nas páginas do MaxPet você acompanha o menor e o maior valor monitorado.</li>
  <li><strong>Explore as coleções econômicas:</strong> confira <a href="/ofertas/ate-50">produtos pet até R$ 50</a>, <a href="/ofertas/ate-100">ofertas até R$ 100</a> e <a href="/achadinhos">achadinhos pet</a>.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Estratégia', 'Onde Aplicar', 'Economia Típica'],
            'linhas' => [
                ['Fardos/packs maiores', 'Tapetes higiênicos, sachês e areia', '15% a 35% no custo unitário'],
                ['Monitoramento de histórico', 'Rações e antipulgas recorrentes', 'Evita comprar no pico de preço'],
                ['Troca por reutilizáveis', 'Tapete lavável e escova durável', 'Reduz recompra mensal'],
            ],
        ],
        'faq' => [
            ['q' => 'Ração em saco grande perde qualidade depois de aberta?', 'a' => 'Se armazenada na própria embalagem bem fechada dentro de um balde hermético em local seco e fresco, conserva aroma e crocância por semanas.'],
            ['q' => 'Vale a pena comprar antipulgas muito barato de vendedor desconhecido?', 'a' => 'Nunca arrisque em itens de saúde: prefira lojas oficiais ou com milhares de avaliações verificadas e confira lacre e validade ao receber.'],
            ['q' => 'Como usar o MaxPet para pagar mais barato?', 'a' => 'Compare o preço atual com o histórico da oferta, filtre por faixa de preço e avalie o custo por kg/unidade exibido no resumo.'],
        ],
        'fontes' => ['Metodologia de monitoramento de preços e curadoria MaxPet.'],
    ],
    [
        'slug' => 'como-comparar-precos-de-produtos-pet',
        'resumo_direto' => 'Para comparar preços de produtos pet de forma justa, normalize sempre pela mesma unidade (R$/kg na ração e areia, R$/unidade nos tapetes e sachês), verifique o frete para seu CEP, avalie a reputação da loja na Shopee e confira o histórico recente de variação do anúncio.',
        'conteudo_html' => '<h2>Não compare apenas o preço da etiqueta</h2>
<p>Dois anúncios aparentemente iguais na Shopee podem trazer quantidades diferentes (kit com 12 vs 24 sachês, ou tapete 60x50 vs 80x60 cm). No MaxPet, calculamos automaticamente o custo estimado por kg ou unidade quando a embalagem informa esse dado.</p>
<p>Veja o ranking atualizado em <a href="/ofertas">ofertas do dia</a> e <a href="/mais-vendidos">mais vendidos na Shopee</a>.</p>',
        'tabela' => [
            'colunas' => ['Produto', 'Unidade Correta de Comparação', 'Armadilha Comum'],
            'linhas' => [
                ['Ração e Areia', 'Preço por kg (R$/kg)', 'Embalagens de 8 kg vs 10,1 kg'],
                ['Tapete Higiênico', 'Preço por unidade + área em cm²', 'Pacote barato com tapetes menores'],
                ['Sachês / Petiscos', 'Preço por unidade ou por 100g', 'Anúncio de 1 unidade vs caixa fechada'],
            ],
        ],
        'faq' => [
            ['q' => 'Por que o mesmo produto tem preços diferentes na Shopee?', 'a' => 'Lojas distintas têm custos de frete, estoque e campanhas promocionais próprias. Sempre avalie nota da loja e volume de vendas.'],
            ['q' => 'O preço exibido no MaxPet inclui frete?', 'a' => 'Não, o frete depende do seu CEP e dos cupons de frete grátis ativos na sua conta Shopee no momento do checkout.'],
            ['q' => 'Como saber se um desconto é real?', 'a' => 'Compare o valor atual com o menor preço monitorado no histórico da página da oferta no MaxPet.'],
        ],
        'fontes' => ['Metodologia de transparência de preços MaxPet.'],
    ],
    [
        'slug' => 'acessorios-para-cachorro-ate-50-reais',
        'resumo_direto' => 'Até R$ 50 na Shopee é possível encontrar acessórios úteis e bem avaliados para cachorro, como cata-caca com refil, escova tira-pelos, comedouro lento de silicone, mordedores de borracha ou madeira de café, garrafinha portátil de passeio e coleiras ajustáveis com plaquinha.',
        'conteudo_html' => '<h2>Melhores categorias para gastar até R$ 50 com inteligência</h2>
<p>Com orçamento enxuto, priorize itens que resolvem uma dor prática do dia a dia (passeio, limpeza de pelos, alimentação devagar) e tenham avaliação 4,5+ com boas fotos de compradores. Confira a seleção dinâmica em <a href="/ofertas/ate-50">produtos pet até R$ 50</a>.</p>
<ul>
  <li><strong>Passeio:</strong> garrafa bebedouro portátil, dispenser de saquinhos higiênicos e guia curta reforçada.</li>
  <li><strong>Higiene:</strong> luva tira-pelos, rasqueadeira autolimpante e limpador de patas em silicone.</li>
  <li><strong>Enriquecimento:</strong> tapete lambedor, mordedor natural e bolinha com dispenser de petiscos.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Necessidade', 'Acessório até R$ 50', 'Seção no MaxPet'],
            'linhas' => [
                ['Reduzir pelos no sofá', 'Rasqueadeira autolimpante / luva', '/higiene-e-cuidados'],
                ['Comer mais devagar', 'Comedouro lento / tapete lambedor', '/alimentacao'],
                ['Passeio limpo', 'Kit cata-caca + bebedouro portátil', '/cachorros/coleiras'],
            ],
        ],
        'faq' => [
            ['q' => 'Acessórios baratos para cachorro têm boa durabilidade?', 'a' => 'Itens simples como silicone, inox básico e nylon costurado duram muito quando você escolhe anúncios com nota 4,7+ e centenas de vendas.'],
            ['q' => 'Consigo comprar cama boa até R$ 50?', 'a' => 'Para portes mini ou tapetinhos finos sim; para cães médios e grandes, vale subir para a faixa de R$ 100 a R$ 200 para ter espuma firme.'],
            ['q' => 'Onde vejo a lista atualizada de itens até R$ 50?', 'a' => 'Acesse diretamente a página Produtos Pet até R$ 50 no MaxPet, atualizada diariamente.'],
        ],
        'fontes' => ['Curadoria por faixa de preço MaxPet / Shopee Brasil.'],
    ],
    [
        'slug' => 'produtos-uteis-para-gatos-ate-100-reais',
        'resumo_direto' => 'Até R$ 100 é possível equipar a rotina do seu gato com itens de alto impacto: fontes bebedouro elétricas simples, arranhadores de papelão ou parede em sisal, caixas de areia com borda alta, kits de brinquedos com catnip, escovas a vapor para pelos e redes de janela.',
        'conteudo_html' => '<h2>Os melhores investimentos para felinos abaixo de R$ 100</h2>
<p>Você não precisa gastar fortunas para enriquecer o ambiente do seu gato. Confira nossa seleção em <a href="/ofertas/ate-100">produtos pet até R$ 100</a> e no hub <a href="/gatos">Produtos para Gatos</a>.</p>
<ul>
  <li><strong>Hidratação:</strong> <a href="/gatos/fontes-de-agua">fontes de água USB</a> de entrada com filtro de carvão ativado.</li>
  <li><strong>Instinto natural:</strong> <a href="/gatos/arranhadores">arranhadores de papelão ondulado</a> ou rampa de sisal.</li>
  <li><strong>Descanso em altura:</strong> redes suspensas com ventosas reforçadas para janela (sempre em janelas já teladas).</li>
</ul>',
        'tabela' => [
            'colunas' => ['Objetivo', 'Item até R$ 100', 'Benefício Direto'],
            'linhas' => [
                ['Beber mais água', 'Fonte bebedouro silenciosa', 'Água corrente e filtrada'],
                ['Poupar o sofá', 'Arranhador papelão ou sisal', 'Atende instinto de marcar e alongar'],
                ['Menos pelos pela casa', 'Escova autolimpante ou a vapor', 'Reduz bolas de pelo ingeridas'],
            ],
        ],
        'faq' => [
            ['q' => 'Rede de janela para gatos é segura?', 'a' => 'Apenas se fixada em vidro limpo com ventosas grandes e SEMPRE em janelas com tela de proteção instalada.'],
            ['q' => 'Arranhador de papelão dura quanto tempo?', 'a' => 'De 2 a 6 meses dependendo do número de gatos e frequência de uso; modelos dupla-face dobram a vida útil.'],
            ['q' => 'Vale comprar caixa de areia fechada abaixo de R$ 100?', 'a' => 'Alguns gatos preferem caixas abertas com borda alta por ventilação e visão livre; observe a preferência do seu felino antes de escolher modelo fechado.'],
        ],
        'fontes' => ['Curadoria de ofertas felinas MaxPet.'],
    ],
    [
        'slug' => 'como-escolher-um-removedor-de-pelos-pet',
        'resumo_direto' => 'Para escolher o melhor removedor de pelos pet, separe o uso: para remover pelos diretamente do pet, use rasqueadeira autolimpante ou escova de cerdas macias conforme a pelagem; para sofás, camas e roupas, rolos eletrostáticos reutilizáveis (tipo escova mágica) rendem muito mais que rolos adesivos descartáveis.',
        'conteudo_html' => '<h2>Escova no pet vs rolo no estofado: ferramentas diferentes</h2>
<p>Muitos tutores compram o acessório errado para a superfície. Confira as melhores opções avaliadas em <a href="/higiene-e-cuidados">Higiene e Cuidados Pet</a>.</p>
<ul>
  <li><strong>Pelagem curta:</strong> luva de silicone ou escova de borracha massageia a pele e solta pelos mortos sem arranhar.</li>
  <li><strong>Pelagem longa ou subpelo:</strong> rasqueadeira com pontas protegidas e botão retrátil facilita soltar o tufo de pelos com um clique.</li>
  <li><strong>Sofá e banco de carro:</strong> rolo de feltro bidirecional com reservatório coleta pelos sem precisar repor refis adesivos.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Superfície / Uso', 'Ferramenta Ideal', 'Vantagem'],
            'linhas' => [
                ['Cães/gatos pelo curto', 'Luva de silicone / escova macia', 'Não machuca a pele'],
                ['Pelo longo / subpelo', 'Rasqueadeira autolimpante', 'Previne nós e limpa com 1 clique'],
                ['Sofás, mantas e carros', 'Rolo eletrostático reutilizável', 'Sem gasto com refil adesivo'],
            ],
        ],
        'faq' => [
            ['q' => 'Escova a vapor para pets funciona?', 'a' => 'A névoa leve reduz a estática e evita que os pelos voem pela casa durante a escovação, sendo útil especialmente em gatos.'],
            ['q' => 'Posso usar rasqueadeira todo dia?', 'a' => 'Em pelagem longa ajuda a evitar nós, desde que passada sem força contra a pele; em pelo curto 2 a 3 vezes por semana bastam.'],
            ['q' => 'Qual remove pelo de banco de carro melhor?', 'a' => 'Raspadores de borracha em formato triângulo ou rolos eletrostáticos alcançam cantos de carpete automotivo com eficiência.'],
        ],
        'fontes' => ['Comparativo de escovas e acessórios de higiene MaxPet.'],
    ],
    [
        'slug' => 'acessorios-essenciais-para-calopsitas',
        'resumo_direto' => 'Os acessórios essenciais para calopsitas incluem gaiola ou viveiro amplo com malha segura (espaçamento até 1,5 cm), poleiros de madeira natural em diâmetros variados, comedouros e bebedouros estáveis, além de brinquedos destrutíveis de madeira e corda de sisal para saúde do bico.',
        'conteudo_html' => '<h2>Montando um ambiente seguro para calopsitas e periquitos</h2>
<p>Aves precisam de espaço horizontal para abrir as asas e variedade de texturas nos poleiros para evitar lesões nas patas (pododermatite). Veja ofertas verificadas em <a href="/aves">Produtos para Aves</a>.</p>
<ul>
  <li><strong>Gaiola adequada:</strong> evite gaiolas redondas pequenas; prefira modelos retangulares largos com bandeja removível.</li>
  <li><strong>Poleiros naturais:</strong> alterne espessuras e evite manter apenas poleiros plásticos lisos idênticos.</li>
  <li><strong>Brinquedos seguros:</strong> madeira atóxica sem tinta forte, balanços e escadinhas sem ganchos abertos que prendam unhas.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Item', 'Especificação Recomendada', 'Motivo'],
            'linhas' => [
                ['Gaiola / Viveiro', 'Retangular, malha ≤ 1,5 cm', 'Evita fuga e prisão de cabeça'],
                ['Poleiros', 'Madeira natural, espessuras variadas', 'Exercita os pés da ave'],
                ['Brinquedos', 'Madeira natural, sisal, papel', 'Gasta o bico e evita estresse'],
            ],
        ],
        'faq' => [
            ['q' => 'Espelho na gaiola faz bem para calopsita?', 'a' => 'Em muitos casos não é recomendado, pois pode gerar apego obsessivo ao reflexo e estresse comportamental.'],
            ['q' => 'Posso usar poleiro de lixa para aparar unhas?', 'a' => 'Evite poleiros totalmente abrasivos que machucam a sola das patas; prefira madeira natural e consulte veterinário de silvestres.'],
            ['q' => 'Qual a melhor posição para a gaiola na casa?', 'a' => 'Local iluminado, sem correntes de vento direto, longe da cozinha (vapores de teflon são tóxicos para aves) e encostada em uma parede para sensação de abrigo.'],
        ],
        'fontes' => ['Boas práticas de bem-estar para aves domésticas (MaxPet). Consulte veterinário especialista em silvestres.'],
    ],
    [
        'slug' => 'produtos-essenciais-para-montar-um-aquario',
        'resumo_direto' => 'Para montar um aquário saudável, os itens essenciais são tanque proporcional à espécie, filtro adequado à litragem (vazão de 5x a 10x o volume por hora), termostato com aquecedor para peixes tropicais, mídias biológicas, condicionador anticloro e termômetro.',
        'conteudo_html' => '<h2>Equipamentos básicos antes de colocar os primeiros peixes</h2>
<p>O erro mais comum de iniciantes é comprar o peixe no mesmo dia do aquário, sem ciclar a filtragem biológica. Confira filtros, bombas e luminárias em <a href="/aquarismo">Aquarismo e Peixes</a>.</p>
<ul>
  <li><strong>Filtragem (mecânica + biológica):</strong> filtro hang-on, canister ou interno com manta acrílica (perlon) e cerâmica biológica para abrigar bactérias benéficas.</li>
  <li><strong>Temperatura estável:</strong> termostato automático mantém a água estável entre 24°C e 27°C para maioria das espécies tropicais.</li>
  <li><strong>Iluminação LED:</strong> realça cores e auxilia plantas naturais, devendo ficar ligada em fotoperíodo controlado (6 a 8 horas/dia) para evitar algas.</li>
</ul>',
        'tabela' => [
            'colunas' => ['Equipamento', 'Regra de Dimensionamento', 'Função'],
            'linhas' => [
                ['Filtro', 'Vazão 5x a 10x litros/hora', 'Filtragem mecânica e biológica'],
                ['Termostato', '1 W por litro de água', 'Estabilidade térmica'],
                ['Condicionador', 'Dosagem por volume na troca', 'Neutraliza cloro e metais pesados'],
            ],
        ],
        'faq' => [
            ['q' => 'Bomba submersa sozinha substitui o filtro?', 'a' => 'Não. A bomba movimenta a água, mas precisa estar acoplada a um sistema com esponja/perlon e mídia biológica para filtrar de verdade.'],
            ['q' => 'Peixe Betta precisa de filtro e aquecedor?', 'a' => 'Sim. Embora respire ar atmosférico, o Betta é tropical e vive com muito mais saúde em aquário a partir de 15–20L com filtragem suave e temperatura estável.'],
            ['q' => 'O que é ciclagem do aquário?', 'a' => 'É o período inicial (geralmente 20 a 30 dias com o filtro ligado antes dos peixes) para formar colônias de bactérias que transformam amônia tóxica em compostos menos nocivos.'],
        ],
        'fontes' => ['Fundamentos de montagem e manutenção de aquários de água doce (MaxPet).'],
    ],
];

$stUpd = $pdo->prepare("
    UPDATE conteudos_editoriais SET
      resumo_direto = ?,
      conteudo_html = ?,
      tabela_comparativa_json = ?,
      faq_json = ?,
      fontes_json = ?,
      status = 'publicado',
      publicado_em = COALESCE(publicado_em, ?),
      atualizado_em = ?
    WHERE slug = ?
");

$atualizados = 0;
foreach ($itens as $it) {
    $stUpd->execute([
        $it['resumo_direto'],
        $it['conteudo_html'],
        json_encode($it['tabela'], JSON_UNESCAPED_UNICODE),
        json_encode($it['faq'], JSON_UNESCAPED_UNICODE),
        json_encode($it['fontes'], JSON_UNESCAPED_UNICODE),
        $agora,
        $agora,
        $it['slug'],
    ]);
    if ($stUpd->rowCount() > 0) {
        $atualizados++;
        echo "OK: {$it['slug']}\n";
    } else {
        echo "NOT FOUND (unchanged?): {$it['slug']}\n";
    }
}

$pubTotal = (int) $pdo->query("SELECT COUNT(*) FROM conteudos_editoriais WHERE status='publicado'")->fetchColumn();
echo "Concluido: atualizados={$atualizados}, total_publicados={$pubTotal}\n";
