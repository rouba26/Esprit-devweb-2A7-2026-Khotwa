(() => {
  const form = document.getElementById('quiz-editor');
  if (!form) return;
  const radios = form.querySelectorAll('input[name="game_type"]');
  const settings = document.getElementById('question-settings');
  const actions = document.getElementById('question-builder-actions');
  const toggle = () => {
    const selected = form.querySelector('input[name="game_type"]:checked');
    const isQuestions = !selected || selected.value === 'questions';
    form.dataset.gameType = isQuestions ? 'questions' : selected.value;
    [settings, actions].forEach(section => {
      if (!section) return;
      section.hidden = !isQuestions;
      section.style.display = isQuestions ? '' : 'none';
      section.setAttribute('aria-hidden', String(!isQuestions));
      section.querySelectorAll('input, textarea, select, button').forEach(control => {
        control.disabled = !isQuestions;
      });
    });
  };
  radios.forEach(radio => radio.addEventListener('change', toggle));
  toggle();
})();

// pick the right answer next to its option instead of typing its number
(() => {
  const list = document.getElementById('question-list');
  if (!list) return;
  let k = 0;
  const dress = (f) => {
    const num = f.querySelector('[name="correct[]"]');
    if (!num || f.dataset.easy) return;
    f.dataset.easy = '1'; k++;
    num.closest('label').classList.add('sr-only');
    f.querySelectorAll('.option-list label').forEach((l, i) => {
      const r = document.createElement('label'), box = document.createElement('input');
      r.className = 'right-answer'; box.type = 'radio'; box.name = 'easy-' + k; box.checked = +num.value === i;
      box.addEventListener('change', () => { num.value = i; });
      r.append(box, ' Right answer'); l.after(r);
    });
  };
  const all = () => list.querySelectorAll('.question-editor').forEach(dress);
  all(); new MutationObserver(all).observe(list, { childList: true });
  document.querySelectorAll('[data-nojs]').forEach((n) => { n.hidden = true; });
})();
