document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      const message = form.getAttribute('data-confirm');
      if (message && !window.confirm(message)) event.preventDefault();
    });
  });
  document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
    button.addEventListener('click', function () {
      const input = document.getElementById(button.getAttribute('data-toggle-password'));
      if (!input) return;
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      const icon = button.querySelector('.material-symbols-outlined');
      if (icon) icon.textContent = visible ? 'visibility_off' : 'visibility';
      button.setAttribute('aria-label', visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
  });
  const form = document.getElementById('admin-reset-password-form');
  if (form) {
    form.addEventListener('submit', function (event) {
      const password = form.querySelector('[name="new_password"]').value;
      const confirm = form.querySelector('[name="confirm_password"]').value;
      const error = document.getElementById('password-error');
      let message = '';
      if (!password || !confirm) message = 'Vui lòng nhập đầy đủ thông tin.';
      else if (password.length < 8) message = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
      else if (password !== confirm) message = 'Mật khẩu xác nhận không khớp với mật khẩu mới.';
      if (message) {
        event.preventDefault();
        error.textContent = message;
        error.hidden = false;
      } else if (error) {
        error.hidden = true;
        error.textContent = '';
      }
    });
  }
});
