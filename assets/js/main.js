// MaxPet — Vanilla JS, sem bibliotecas
document.addEventListener('DOMContentLoaded', () => {
  // Menu mobile
  const toggle = document.querySelector('.menu-toggle');
  const nav = document.getElementById('menu-principal');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Fechar menu' : 'Abrir menu');
    });
  }
  // Destaca filtro ativo na Home
  const params = new URLSearchParams(location.search);
  const pet = params.get('pet');
  if (pet) {
    document.querySelectorAll('.chip').forEach(c => {
      if (c.href.includes('pet=' + pet)) c.setAttribute('aria-current', 'true');
    });
  }
});
