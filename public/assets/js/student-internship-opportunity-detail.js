(() => {
  'use strict';

  const page = document.querySelector('.opportunity-detail-page');
  if (!page) return;

  const copyButton = page.querySelector('[data-copy-job-code]');
  if (!copyButton) return;

  const copyText = async (value) => {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(value);
      return;
    }

    const field = document.createElement('textarea');
    field.value = value;
    field.setAttribute('readonly', '');
    field.style.position = 'fixed';
    field.style.opacity = '0';
    document.body.appendChild(field);
    field.select();
    const copied = document.execCommand('copy');
    field.remove();
    if (!copied) throw new Error('Clipboard is unavailable');
  };

  copyButton.addEventListener('click', async () => {
    const label = copyButton.querySelector('[data-copy-label]');
    const original = label ? label.textContent : 'Sao chép';
    try {
      await copyText(copyButton.dataset.copyJobCode || '');
      if (label) label.textContent = 'Đã sao chép';
    } catch (error) {
      if (label) label.textContent = 'Không thể sao chép';
    }
    window.setTimeout(() => {
      if (label) label.textContent = original;
    }, 1800);
  });
})();
