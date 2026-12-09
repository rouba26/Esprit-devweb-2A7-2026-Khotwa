document.addEventListener('DOMContentLoaded', () => {
  const list = document.getElementById('question-list');
  const add = document.getElementById('add-question');
  if (!list || !add) return;
  add.addEventListener('click', () => {
    const index = list.querySelectorAll('.question-editor').length;
    if (index >= 30) { alert('Maximum 30 questions.'); return; }
    const fieldset = document.createElement('fieldset');
    fieldset.className = 'quiz-question question-editor';
    fieldset.innerHTML = `
      <legend>Question ${index + 1}</legend>
      <label>Texte <input name="question[]" required maxlength="500"></label>
      <div class="option-list">
        ${[0,1,2,3].map((n) => `<label>Option ${n+1} <input name="options[${index}][]" required maxlength="200"></label>`).join('')}
      </div>
      <label>Index de la bonne réponse (commence à 0) <input type="number" name="correct[]" min="0" max="5" required value="0"></label>
      <label>Explication <textarea name="explanation[]" rows="2" maxlength="1000"></textarea></label>
      <button type="button" class="link-button remove-question">Retirer cette question</button>`;
    list.appendChild(fieldset);
  });
  list.addEventListener('click', (event) => {
    if (event.target.classList.contains('remove-question')) {
      if (list.querySelectorAll('.question-editor').length <= 3) {
        alert('Un quiz doit contenir au moins 3 questions.');
        return;
      }
      event.target.closest('.question-editor').remove();
      // Re-index option groups after removal so PHP receives aligned arrays.
      list.querySelectorAll('.question-editor').forEach((fieldset, index) => {
        fieldset.querySelector('legend').textContent = `Question ${index + 1}`;
        fieldset.querySelectorAll('.option-list input').forEach(input => {
          input.name = `options[${index}][]`;
        });
      });
    }
  });
});
