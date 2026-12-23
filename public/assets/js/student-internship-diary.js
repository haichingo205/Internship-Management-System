(() => {
  'use strict';

  const formModal = document.getElementById('diary-form-modal');
  const detailModal = document.getElementById('diary-detail-modal');
  const deleteModal = document.getElementById('diary-delete-modal');
  const entryForm = document.getElementById('diary-entry-form');
  const assignmentSelect = document.getElementById('diary-assignment');
  const weekSelect = document.getElementById('diary-week');
  const dateInput = document.getElementById('diary-date');

  const openModal = (modal) => {
    if (!modal) return;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');
  };
  const closeModal = (modal) => {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    if (!document.querySelector('.diary-modal.is-open')) {
      document.body.classList.remove('overflow-hidden');
    }
  };

  document.querySelectorAll('[data-open-diary-form]').forEach((button) => {
    button.addEventListener('click', () => {
      if (entryForm) {
        entryForm.reset();
        const idField = entryForm.querySelector('[name="diary_id"]');
        if (idField) idField.value = '';
        const title = document.getElementById('diary-modal-title');
        if (title) title.textContent = 'Ghi nhật ký thực tập';
        updateWeekOptions();
      }
      openModal(formModal);
    });
  });

  document.querySelectorAll('[data-close-diary-modal]').forEach((button) => {
    button.addEventListener('click', () => closeModal(formModal));
  });
  document.querySelectorAll('[data-close-detail]').forEach((button) => {
    button.addEventListener('click', () => closeModal(detailModal));
  });
  document.querySelectorAll('[data-close-delete]').forEach((button) => {
    button.addEventListener('click', () => closeModal(deleteModal));
  });

  document.querySelectorAll('[data-delete-diary]').forEach((button) => {
    button.addEventListener('click', () => {
      const id = document.getElementById('delete-diary-id');
      const message = document.getElementById('delete-diary-message');
      if (id) id.value = button.getAttribute('data-delete-diary') || '';
      if (message) {
        const title = button.getAttribute('data-delete-title') || 'mục nhật ký này';
        message.textContent = `Bạn có chắc chắn muốn xóa “${title}”? Mục nhật ký đã xóa sẽ không thể khôi phục.`;
      }
      openModal(deleteModal);
    });
  });

  function updateWeekOptions() {
    if (!assignmentSelect || !weekSelect) return;
    const assignment = assignmentSelect.value;
    let firstVisible = null;
    Array.from(weekSelect.options).forEach((option, index) => {
      if (index === 0) {
        option.hidden = false;
        option.disabled = false;
        return;
      }
      const visible = option.dataset.assignment === assignment;
      option.hidden = !visible;
      option.disabled = !visible;
      if (visible && firstVisible === null) firstVisible = option;
    });
    const current = weekSelect.selectedOptions[0];
    if (!current || current.disabled || current.dataset.assignment !== assignment) {
      weekSelect.value = firstVisible ? firstVisible.value : '';
    }
    updateDateBounds();
  }

  function updateDateBounds() {
    if (!assignmentSelect || !dateInput) return;
    const selected = assignmentSelect.selectedOptions[0];
    if (!selected || !selected.value) {
      dateInput.removeAttribute('min');
      dateInput.removeAttribute('max');
      return;
    }
    dateInput.min = selected.dataset.start || '';
    dateInput.max = selected.dataset.end || '';
    syncWeekFromDate();
  }

  function syncWeekFromDate() {
    if (!assignmentSelect || !weekSelect || !dateInput || !dateInput.value) return;
    const selected = assignmentSelect.selectedOptions[0];
    if (!selected || !selected.dataset.start) return;
    const start = new Date(`${selected.dataset.start}T00:00:00`);
    const date = new Date(`${dateInput.value}T00:00:00`);
    if (Number.isNaN(start.getTime()) || Number.isNaN(date.getTime()) || date < start) return;
    const week = Math.floor((date.getTime() - start.getTime()) / 86400000 / 7) + 1;
    const match = Array.from(weekSelect.options).find((option) =>
      !option.disabled && option.dataset.assignment === assignmentSelect.value && Number(option.value) === week
    );
    if (match) weekSelect.value = match.value;
  }

  if (assignmentSelect) assignmentSelect.addEventListener('change', updateWeekOptions);
  if (dateInput) dateInput.addEventListener('change', syncWeekFromDate);

  if (entryForm) {
    const initialAssignment = assignmentSelect ? assignmentSelect.value : '';
    if (initialAssignment) updateWeekOptions();
  }

  if (formModal && formModal.classList.contains('is-open')) {
    openModal(formModal);
  }
  if (detailModal && detailModal.classList.contains('is-open')) {
    openModal(detailModal);
  }

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    closeModal(formModal);
    closeModal(detailModal);
    closeModal(deleteModal);
  });
})();
