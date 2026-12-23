document.addEventListener('DOMContentLoaded', () => {
  const passwordInput = document.getElementById('login-password');
  const toggleButton = document.getElementById('toggle-password-btn');
  const toggleIcon = document.getElementById('toggle-password-icon');
  const form = document.getElementById('student-login-form');
  const identifierInput = document.getElementById('login-identifier');
  const identifierError = document.getElementById('identifier-error');
  const passwordError = document.getElementById('password-error');
  const feedback = document.getElementById('login-client-feedback');
  const feedbackText = document.getElementById('login-client-feedback-text');

  toggleButton?.addEventListener('click', () => {
    if (!passwordInput || !toggleIcon) return;
    const showPassword = passwordInput.type === 'password';
    passwordInput.type = showPassword ? 'text' : 'password';
    toggleIcon.textContent = showPassword ? 'visibility_off' : 'visibility';
    toggleButton.setAttribute('aria-label', showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    toggleButton.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
  });

  form?.addEventListener('submit', (event) => {
    let valid = true;
    if (identifierError) identifierError.textContent = '';
    if (passwordError) passwordError.textContent = '';
    identifierInput?.removeAttribute('aria-invalid');
    passwordInput?.removeAttribute('aria-invalid');
    if (feedback) feedback.hidden = true;

    if (!identifierInput?.value.trim()) {
      valid = false;
      if (identifierError) identifierError.textContent = 'Vui lòng nhập mã sinh viên hoặc email.';
      identifierInput?.setAttribute('aria-invalid', 'true');
    }
    if (!passwordInput?.value) {
      valid = false;
      if (passwordError) passwordError.textContent = 'Vui lòng nhập mật khẩu.';
      passwordInput?.setAttribute('aria-invalid', 'true');
    }
    if (!valid) {
      event.preventDefault();
      if (feedback && feedbackText) {
        feedbackText.textContent = 'Vui lòng kiểm tra các trường bắt buộc.';
        feedback.hidden = false;
      }
    }
  });
});
