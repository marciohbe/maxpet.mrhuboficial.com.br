// MaxPet — Vanilla JS, sem bibliotecas
// 1. Lazy já é nativo via loading="lazy" no HTML.
// 2. Pequeno toque: confirma saída para Shopee em links externos? Não — CTA deve ser direto.
document.addEventListener('DOMContentLoaded', () => {
  // Destaca filtro ativo na Home
  const params = new URLSearchParams(location.search);
  const pet = params.get('pet');
  if (pet) {
    document.querySelectorAll('.chip').forEach(c => {
      if (c.href.includes('pet=' + pet)) c.style.borderColor = '#0D9488';
    });
  }
  // details/summary já é nativo — sem JS necessário.
});
