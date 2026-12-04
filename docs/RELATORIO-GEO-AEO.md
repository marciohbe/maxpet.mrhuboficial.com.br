# Relatório de GEO e AEO (Generative & Answer Engine Optimization) — MaxPet

**Data:** 2026-12-04  
**Objetivo:** Tornar o MaxPet claro, estruturado e citável por buscadores e sistemas de IA (Google AI Overviews, ChatGPT Search, Perplexity, Claude e Gemini), mantendo rigor factual e transparência de afiliação.

---

## 1. Estrutura Extratível Implementada

1. **Páginas de Guias e Comparativos (`/guias/{slug}`, `/comparativos/{slug}`):**
   - Bloco **"Resposta direta e resumo objetivo"** (40–60 palavras) no topo do artigo (`resumo_direto`), facilitando extração direta como resposta.
   - **Tabelas comparativas estruturadas** (`tabela_comparativa_json`) renderizadas em HTML semântico com wrapper responsivo (`overflow-x: auto`).
   - **Critérios objetivos, vantagens e limitações** explícitos por tipo de produto (material, manutenção, dimensões, custo recorrente).
   - **Datas visíveis e em JSON-LD** (`datePublished` e `dateModified`) e autoria editorial (`Equipe Editorial MaxPet`).
   - **Fontes e aviso de escopo:** identificação explícita de que o conteúdo não substitui orientação médico-veterinária.

2. **Páginas de Produto (`/oferta/{slug}`):**
   - Bloco **"Resumo Objetivo da Oferta"** com indicação, preço monitorado, avaliação, vendas e aviso transparente de afiliado.
   - Tabela **"Informações e Especificações do Produto"** populada apenas com atributos reais extraídos (marca, capacidade/peso, quantidade, material, porte indicado, vendedor Shopee e data da última verificação).

3. **Páginas de Categoria e Subcategoria (`/categoria/...`, `/cachorros/...`, `/gatos/...`):**
   - Texto introdutório único, guia resumido de compra (`guia_resumo`), links para guias/comparativos relacionados e perguntas frequentes contextualizadas.

---

## 2. Acesso para Crawlers de IA (`robots.txt` e `llms.txt`)

- [robots.txt](file:///c:/xampp/htdocs/Sites_Daniela/portal-de-ofertas-shopee-maxpet/maxpet.mrhuboficial.com.br/robots.txt) libera explicitamente `Googlebot`, `Bingbot`, `GPTBot`, `ChatGPT-User`, `OAI-SearchBot`, `PerplexityBot`, `ClaudeBot`, `Google-Extended`, `Applebot-Extended` e `Meta-ExternalAgent`, apontando para `/sitemap.xml`.
- [llms.txt](file:///c:/xampp/htdocs/Sites_Daniela/portal-de-ofertas-shopee-maxpet/maxpet.mrhuboficial.com.br/llms.txt) atualizado com todos os novos hubs (`/cachorros`, `/gatos`, `/tecnologia-pet`, `/aves`, `/aquarismo`, `/roedores`), `/guias`, `/comparativos` e páginas de transparência.

---

## 3. Entidades Semânticas Trabalhadas

Cachorro, Gato, Animal doméstico, Alimentação pet, Higiene animal, Enriquecimento ambiental, Bem-estar animal, Segurança dos acessórios, Tecnologia pet, Economia doméstica, Comparação de produtos e Marketing de afiliados.

---

## 4. Limitações e Boas Práticas Éticas

- Não garantimos citações em mecanismos de IA (decisões de citação dependem de fatores externos, autoridade de domínio e competição).
- Não incluímos alegações veterinárias ou prescrições de medicamentos/suplementos.
