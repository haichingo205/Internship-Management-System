document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('form[action*="dot-thuc-tap"]');
  if (!form) return;
  const search = form.querySelector('input[name="q"]');
  const selects = form.querySelectorAll('select');
  selects.forEach((select) => select.addEventListener('change', () => form.requestSubmit()));
  if (search) search.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') form.requestSubmit();
  });
});
