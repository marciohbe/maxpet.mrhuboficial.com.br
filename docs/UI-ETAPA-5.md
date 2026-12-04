# Etapa 5 — Redesign e-commerce com UI/UX Pro Max

Skill usada: `nextlevelbuilder/ui-ux-pro-max-skill` (clonada em
`/tmp/ui-ux-pro-max-skill`, v2.0).

## Design system gerado pela skill

Comando (na raiz da skill):

```bash
python3 src/ui-ux-pro-max/scripts/search.py \
  "ecommerce pet products offers marketplace" \
  --design-system --persist --preview --tokens css \
  -p "MaxPet" --output-dir "/home/hatch/workspace/maxpet"
```

Resultado em `design-system/maxpet/`:

- `MASTER.md` — fonte da verdade (padrão Feature-Rich Showcase)
- `tokens.css` / `tokens.json` — tokens gerados
- `preview.html` — prévia estática da paleta/tipografia

Sistema retornado:

- **Padrão:** Feature-Rich Showcase — Hero (proposta de valor) >
  grade de ofertas (4–6) > benefícios > CTA
- **Estilo:** Vibrant & Block-based
- **Cores:** primária `#059669`, secundária `#10B981`,
  CTA `#EA580C`, fundo `#ECFDF5`, texto `#064E3B`
- **Tipografia:** Rubik (títulos) + Nunito Sans (texto)
- **Busca por domínio:** `"ecommerce product card grid" --domain product`
  confirmou E-commerce → Vibrant & Block-based.
  `"ecommerce product card discount price" --domain ux` retornou
  **0 resultados** no catálogo da skill — o desenho do card
  (desconto, preço antigo riscado, avaliação, CTA) segue
  orientação geral de e-commerce, não um match verificado
  da base da skill.

## Correções aplicadas ao sistema gerado

A skill gera tokens, não código pronto. Duas correções foram
feitas na adaptação para o CSS vanilla do MaxPet, mantendo
o checklist da skill (contraste ≥ 4,5:1, sem emoji como ícone,
foco visível, `prefers-reduced-motion`):

1. **Card:** o spec de componente do MASTER trazia fundo
   `#ECFDF5`, igual ao fundo da página — o card sumiria.
   Usado `--color-card #FFFFFF` (o próprio token de card).
2. **Borda de card:** `#A7F3D0` tem contraste baixo demais
   sobre branco para delimitar o card. Usado `#CBD5E1`
   (borda visível) e `#E2E8F0` (borda suave).
3. **CTA:** texto escuro `#111827` sobre `#EA580C`,
   como no token `--color-on-accent` — contraste medido
   **4,98:1**. Texto branco sobre `#EA580C` daria ~3,5:1
   e reprovaria no checklist.

Contrastes medidos (WCAG): `#064E3B` sobre `#ECFDF5` 9,23;
`#1E293B` sobre branco 14,63; `#475569` sobre branco 7,58;
branco sobre `#047857` 5,48; `#D1FAE5` sobre `#064E3B` 8,57.

## O que mudou no site

- `assets/css/style.css` — reescrito com tokens semânticos,
  escala de espaçamento 4/8, sombras, raios, breakpoints
  375 / 768 / 1024 / 1440, grade 2 → 3 → 4 colunas,
  foco visível, `prefers-reduced-motion`, alvos de toque
  com altura mínima de 44px, sem scroll horizontal.
- `templates/header.php` — barra de confiança
  (preço verificado / avaliação 4,5+ / compra segura),
  logo com SVG de pata, busca com ícone SVG, menu mobile
  com `aria-expanded`, `aria-current` na navegação,
  skip link, preconnect do Google Fonts.
- `templates/home.php` — hero em fundo mint com selo,
  estatísticas (4,5+ / 5 categorias / diário), cabeçalhos
  de seção com “Ver todas as ofertas”, tiles de categoria
  com ícones SVG (tigela, gota, coração, cama, bola).
- `templates/card.php` — card de e-commerce: imagem,
  selo de desconto, avaliação com estrela SVG, preço
  antigo riscado + preço atual, CTA secundário
  “Ver oferta” em largura total.
- `templates/oferta.php` — caixa de compra (`buy-box`)
  com preço, CTA laranja único por tela, lista de
  confiança e aviso de afiliado. Resumo Objetivo (GEO),
  JSON-LD, histórico de preços e relacionados intactos.
- `templates/categoria.php` — filtros em cartão,
  contador de resultados em destaque.
- `templates/footer.php` — rodapé em 3 colunas
  (marca / categorias / institucional).
- `assets/js/main.js` — toggle do menu mobile e
  destaque do filtro ativo; nada de biblioteca.

## O que NÃO mudou

- Stack: PHP + CSS vanilla, sem framework pesado, sem
  Tailwind — a skill sugere `html-tailwind` como stack,
  mas a especificação do projeto proíbe frameworks pesados.
- SEO/GEO da Etapa 4: titles, descriptions, canonical,
  JSON-LD, FAQ por categoria, Resumo Objetivo e `llms.txt`
  não foram alterados.
- Rotas, nomes de classes usados por `busca.php` e
  `loja.php` (`grid`, `card`) e o `config.php` com
  placeholders: intactos.

## Pré-entrega (checklist da skill)

- [x] Sem emoji como ícone (SVG em todo o site)
- [x] `cursor:pointer` em elementos clicáveis (botões/links)
- [x] Contraste ≥ 4,5:1 nos pares medidos acima
- [x] Foco visível para teclado (`:focus-visible`)
- [x] `prefers-reduced-motion` respeitado
- [x] Responsivo 375 / 768 / 1024 / 1440, mobile-first
- [x] Alvos de toque ≥ 44px, sem conteúdo escondido
      atrás do header fixo
- [ ] Validar no navegador após o deploy (PHP não está
      instalado nesta VM, `php -l` não foi executado)
