(function () {
  'use strict';

  var modal = document.getElementById('report-modal');
  if (!modal) return;

  var fileInput = modal.querySelector('[data-report-file]');
  var selectedFile = modal.querySelector('[data-selected-file]');
  var fileError = modal.querySelector('[data-file-error]');
  var clearFileButton = modal.querySelector('[data-clear-report-file]');
  var form = modal.querySelector('[data-report-form]');
  var submitButton = modal.querySelector('[data-submit-report]');
  var submitLabel = modal.querySelector('[data-submit-label]');
  var maxBytes = 15 * 1024 * 1024;

  function openModal() {
    if (typeof modal.showModal === 'function' && !modal.open) modal.showModal();
  }
  function closeModal() {
    if (modal.open) modal.close();
  }

  document.querySelectorAll('[data-open-report-modal]').forEach(function (button) {
    button.addEventListener('click', openModal);
  });
  modal.querySelectorAll('[data-close-report-modal]').forEach(function (button) {
    button.addEventListener('click', closeModal);
  });
  modal.addEventListener('click', function (event) {
    if (event.target === modal) closeModal();
  });
  if (modal.dataset.autoOpen === '1') openModal();

  if (fileInput) {
    fileInput.addEventListener('change', function () {
      if (fileError) fileError.textContent = '';
      var file = fileInput.files && fileInput.files[0];
      if (!file) {
        if (selectedFile) selectedFile.textContent = 'Chưa chọn tệp mới';
        if (clearFileButton) clearFileButton.hidden = true;
        return;
      }
      var extension = file.name.split('.').pop().toLowerCase();
      if (['pdf', 'docx'].indexOf(extension) === -1) {
        fileInput.value = '';
        if (selectedFile) selectedFile.textContent = 'Chưa chọn tệp mới';
        if (fileError) fileError.textContent = 'Chỉ hỗ trợ tệp PDF hoặc DOCX.';
        if (clearFileButton) clearFileButton.hidden = true;
        return;
      }
      if (file.size <= 0 || file.size > maxBytes) {
        fileInput.value = '';
        if (selectedFile) selectedFile.textContent = 'Chưa chọn tệp mới';
        if (fileError) fileError.textContent = 'Tệp phải có dung lượng lớn hơn 0 và không vượt quá 15 MB.';
        if (clearFileButton) clearFileButton.hidden = true;
        return;
      }
      var size = file.size >= 1024 * 1024
        ? (file.size / (1024 * 1024)).toFixed(2) + ' MB'
        : (file.size / 1024).toFixed(1) + ' KB';
      if (selectedFile) selectedFile.textContent = file.name + ' · ' + size;
      if (clearFileButton) clearFileButton.hidden = false;
    });
  }

  if (clearFileButton && fileInput) {
    clearFileButton.addEventListener('click', function () {
      fileInput.value = '';
      if (selectedFile) selectedFile.textContent = 'Chưa chọn tệp mới';
      if (fileError) fileError.textContent = '';
      clearFileButton.hidden = true;
    });
  }

  if (form) {
    form.addEventListener('submit', function (event) {
      if (fileInput && fileInput.files && fileInput.files[0]) {
        var file = fileInput.files[0];
        if (file.size <= 0 || file.size > maxBytes || ['pdf', 'docx'].indexOf(file.name.split('.').pop().toLowerCase()) === -1) {
          event.preventDefault();
          if (fileError) fileError.textContent = 'Tệp không hợp lệ. Chọn PDF hoặc DOCX không vượt quá 15 MB.';
          return;
        }
      }
      if (submitButton) {
        submitButton.disabled = true;
        submitButton.classList.add('is-loading');
      }
      if (submitLabel) submitLabel.textContent = 'Đang xử lý...';
    });
  }
})();
