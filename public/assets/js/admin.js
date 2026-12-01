(() => {
  'use strict';

  const toast = message => {
    let node = document.querySelector('.toast');
    if (!node) {
      node = document.createElement('div');
      node.className = 'toast';
      document.body.append(node);
    }
    node.textContent = message;
    node.classList.add('show');
    clearTimeout(window.questionSurveyToastTimer);
    window.questionSurveyToastTimer = setTimeout(() => node.classList.remove('show'), 2200);
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-copy]').forEach(button => {
      button.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(button.dataset.copy);
          toast('URLをコピーしました。');
        } catch (_) {
          window.prompt('このURLをコピーしてください。', button.dataset.copy);
        }
      });
    });
  });
})();
