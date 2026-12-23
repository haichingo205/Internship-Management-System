document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('cv-upload-form');
  const fileInput = document.getElementById('cv-file');
  const dropzone = document.getElementById('cv-dropzone');
  const fileName = document.getElementById('cv-file-name');
  const clientError = document.getElementById('cv-client-error');
  const dialog = document.getElementById('delete-cv-dialog');
  const deleteId = document.getElementById('delete-cv-id');
  const deleteName = document.getElementById('delete-cv-name');

  const validate = (file) => {
    if (!file) return 'Vui lòng chọn tệp PDF.';
    if (!file.name.toLowerCase().endsWith('.pdf') || (file.type && file.type !== 'application/pdf')) {
      return 'Chỉ chấp nhận tệp PDF.';
    }
    if (file.size <= 0 || file.size > 10 * 1024 * 1024) return 'Dung lượng tệp phải lớn hơn 0 và không vượt quá 10 MB.';
    return '';
  };

  const showError = (message) => {
    if (!clientError) return;
    clientError.textContent = message;
    clientError.classList.toggle('hidden', !message);
  };

  fileInput?.addEventListener('change', () => {
    const file = fileInput.files?.[0];
    if (fileName) fileName.textContent = file ? `${file.name} (${(file.size / 1048576).toFixed(2)} MB)` : 'Chưa chọn tệp';
    showError(validate(file));
  });

  dropzone?.addEventListener('click', (event) => {
    if (event.target.closest('label')) return;
    fileInput?.click();
  });
  ['dragenter', 'dragover'].forEach((eventName) => dropzone?.addEventListener(eventName, (event) => {
    event.preventDefault();
    dropzone.classList.add('border-primary', 'bg-primary-container/30');
  }));
  ['dragleave', 'drop'].forEach((eventName) => dropzone?.addEventListener(eventName, (event) => {
    event.preventDefault();
    dropzone.classList.remove('border-primary', 'bg-primary-container/30');
  }));
  dropzone?.addEventListener('drop', (event) => {
    const file = event.dataTransfer?.files?.[0];
    if (!file || !fileInput) return;
    const transfer = new DataTransfer();
    transfer.items.add(file);
    fileInput.files = transfer.files;
    fileInput.dispatchEvent(new Event('change', { bubbles: true }));
  });
  form?.addEventListener('submit', (event) => {
    const error = validate(fileInput?.files?.[0]);
    showError(error);
    if (error) event.preventDefault();
  });

  document.querySelectorAll('[data-cv-preview-link]').forEach((link) => {
    link.addEventListener('click', () => {
      const frame = document.getElementById('cv-current-preview-frame');
      const name = document.getElementById('cv-current-preview-name');
      if (frame) frame.src = link.href;
      if (name) name.textContent = link.dataset.previewName || 'CV';
    });
  });

  document.querySelectorAll('[data-delete-cv]').forEach((button) => {
    button.addEventListener('click', () => {
      if (!dialog || !deleteId) return;
      deleteId.value = button.dataset.deleteCv || '';
      if (deleteName) deleteName.textContent = button.dataset.deleteName || '';
      dialog.showModal();
    });
  });
  document.getElementById('cancel-delete-cv')?.addEventListener('click', () => dialog?.close());
});
