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
