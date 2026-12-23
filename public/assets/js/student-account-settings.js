(() => {
  const modal = document.querySelector('[data-logout-modal]');
  const openButton = document.querySelector('[data-open-logout]');
  const closeButton = document.querySelector('[data-close-logout]');
  if (!modal || !openButton || !closeButton) return;

  const open = () => {
    modal.hidden = false;
    closeButton.focus();
    document.body.classList.add('overflow-hidden');
  };
  const close = () => {
    modal.hidden = true;
    document.body.classList.remove('overflow-hidden');
    openButton.focus();
  };
  openButton.addEventListener('click', open);
  closeButton.addEventListener('click', close);
  modal.addEventListener('click', event => {
    if (event.target === modal) close();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !modal.hidden) close();
  });
})();
