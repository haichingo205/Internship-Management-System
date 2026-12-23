(function () {
  'use strict';

  var modal = document.getElementById('interview-detail-modal');
  if (!modal) return;

  var fields = {
    id: document.getElementById('interview-modal-id'),
    company: document.getElementById('interview-modal-company'),
    date: document.getElementById('interview-modal-date'),
    time: document.getElementById('interview-modal-time'),
    format: document.getElementById('interview-modal-format'),
    place: document.getElementById('interview-modal-place'),
    status: document.getElementById('interview-modal-status')
  };

  function setText(element, value) {
    if (element) element.textContent = value || 'Chưa cập nhật';
  }

  function openDetails(source) {
    if (!source) return;
    setText(fields.id, source.getAttribute('data-interview-id'));
    setText(fields.company, source.getAttribute('data-company'));
    var weekday = source.getAttribute('data-weekday') || '';
    var date = source.getAttribute('data-date') || '';
    setText(fields.date, weekday ? weekday + ', ' + date : date);
    setText(fields.time, source.getAttribute('data-time'));
    setText(fields.format, source.getAttribute('data-format'));
    setText(fields.place, source.getAttribute('data-place'));
    setText(fields.status, source.getAttribute('data-status'));

    if (typeof modal.showModal === 'function' && !modal.open) {
      modal.showModal();
    }
  }

  document.addEventListener('click', function (event) {
    var detailButton = event.target.closest('.js-interview-detail');
    if (detailButton) {
      openDetails(detailButton);
      return;
    }

    if (event.target.closest('.js-close-interview-modal')) {
      modal.close();
      return;
    }

    if (event.target === modal) {
      modal.close();
    }
  });

  if (modal.getAttribute('data-auto-open') === 'true') {
    openDetails(modal);
  }
})();
