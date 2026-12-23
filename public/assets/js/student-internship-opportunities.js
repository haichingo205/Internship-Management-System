(() => {
  'use strict';
  const form = document.querySelector('form[action][method="get"]');
  if (!form || form.querySelector('input[name="page"]')?.value !== 'co-hoi-thuc-tap') return;

  // Submit with Enter remains native; select controls submit only after explicit user selection.
  form.querySelectorAll('select').forEach((select) => {
    select.addEventListener('change', () => {
      select.dataset.changed = '1';
    });
  });
})();
