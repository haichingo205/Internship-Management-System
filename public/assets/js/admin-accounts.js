document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.passwordToggle);
      if (!input) return;
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      const icon = button.querySelector('.material-symbols-outlined');
      if (icon) icon.textContent = visible ? 'visibility_off' : 'visibility';
      button.setAttribute('aria-label', visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
  });

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.dataset.confirm || 'Bạn có chắc muốn thực hiện thao tác này?';
      if (!window.confirm(message)) event.preventDefault();
    });
  });

  const modalBackdrop = document.querySelector('[data-modal-backdrop]');
  if (modalBackdrop) {
    modalBackdrop.addEventListener('click', (event) => {
      if (event.target === modalBackdrop) {
        const close = modalBackdrop.querySelector('.aa-modal-close');
        if (close) window.location.href = close.href;
      }
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        const close = modalBackdrop.querySelector('.aa-modal-close');
        if (close) window.location.href = close.href;
      }
    });
  }
});
