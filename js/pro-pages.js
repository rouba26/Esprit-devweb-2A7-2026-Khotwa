// Professional pages: live search on the consultation reports
document.addEventListener('DOMContentLoaded', () => {
  const input = document.querySelector('[data-pp-search]');
  if (!input) return;
  const cards = document.querySelectorAll('[data-pp-text]');
  const none = document.querySelector('[data-pp-none]');
  input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    let shown = 0;
    cards.forEach(card => {
      const hit = !q || card.dataset.ppText.includes(q);
      card.hidden = !hit;
      if (hit) shown++;
    });
    if (none) none.hidden = shown !== 0;
  });
});
