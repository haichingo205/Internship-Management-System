(function () {
  'use strict';

  const form = document.getElementById('registration-form');
  if (!form) return;

  let currentStep = 1;
  const totalSteps = 6;
  const stepButtons = Array.from(document.querySelectorAll('[data-reg-step]'));
  const panels = Array.from(document.querySelectorAll('.reg-panel'));
  const prevButton = document.getElementById('prev-step-btn');
  const nextButton = document.getElementById('next-step-btn');
  const nextLabel = document.getElementById('next-step-label');
  const progressLabel = document.getElementById('step-progress-label');
  const progressBar = document.getElementById('step-progress-bar');
  const dialog = document.getElementById('confirm-submit-dialog');
  const periodRadios = Array.from(form.querySelectorAll('input[name="ma_dot"]'));
  const jobRadios = Array.from(form.querySelectorAll('input[name="ma_tin"]'));

  function selectedPeriod() {
    return periodRadios.find((radio) => radio.checked && !radio.disabled) || null;
  }

  function selectedJob() {
    return jobRadios.find((radio) => radio.checked && !radio.disabled) || null;
  }

  function refreshJobs() {
    const period = selectedPeriod();
    const periodCode = period ? period.value : '';
    document.querySelectorAll('[data-job-group]').forEach((group) => {
      const active = group.getAttribute('data-job-group') === periodCode;
      group.hidden = !active;
      group.querySelectorAll('input[name="ma_tin"]').forEach((radio) => {
        radio.disabled = !active || radio.dataset.originalDisabled === '1';
        if (!active) radio.checked = false;
      });
    });
    document.querySelectorAll('[data-period-card]').forEach((card) => {
      card.classList.toggle('border-primary', card.dataset.periodCard === periodCode);
      card.classList.toggle('bg-primary-container/20', card.dataset.periodCard === periodCode);
    });
    document.querySelectorAll('.registration-job-card').forEach((card) => {
      const radio = card.querySelector('input[name="ma_tin"]');
      card.classList.toggle('border-primary', !!radio && radio.checked);
      card.classList.toggle('bg-primary-container/20', !!radio && radio.checked);
    });
    updateReview();
  }

  jobRadios.forEach((radio) => {
    radio.dataset.originalDisabled = radio.disabled ? '1' : '0';
  });

  function updateReview() {
    const periodRadio = selectedPeriod();
    const jobRadio = selectedJob();
    const periodCard = periodRadio ? periodRadio.closest('[data-period-card]') : null;
    const jobCard = jobRadio ? jobRadio.closest('.registration-job-card') : null;
    const periodText = periodCard ? (periodCard.querySelector('strong')?.textContent || periodRadio.value) : 'Chưa chọn';
    const jobText = jobCard ? (jobCard.querySelector('.font-body')?.textContent || jobRadio.value) : 'Chưa chọn';
    const note = document.getElementById('registration-note')?.value.trim() || 'Không có';
    const periodTarget = document.getElementById('review-period');
    const jobTarget = document.getElementById('review-job');
    const noteTarget = document.getElementById('review-note');
    if (periodTarget) periodTarget.textContent = periodText;
    if (jobTarget) jobTarget.textContent = jobText;
    if (noteTarget) noteTarget.textContent = note;
  }

  function validateStep(step) {
    if (step === 1) {
      const valid = !!selectedPeriod() && !!selectedJob()
        && selectedJob().dataset.jobPeriod === selectedPeriod().value;
      const error = document.getElementById('step-1-error');
      if (error) error.classList.toggle('hidden', valid);
      return valid;
    }
    if (step === 2) {
      const panel = document.getElementById('reg-panel-2');
      const valid = panel?.dataset.profileComplete === '1';
      if (!valid) panel?.querySelector('.rounded-md.border-warning')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return !!valid;
    }
    if (step === 4) {
      const note = document.getElementById('registration-note');
      return !note || note.value.length <= 5000;
    }
    return true;
  }

  function goToStep(step) {
    if (step < 1 || step > totalSteps) return;
    currentStep = step;
    panels.forEach((panel) => { panel.hidden = panel.id !== `reg-panel-${step}`; });
    stepButtons.forEach((button) => {
      const active = Number(button.dataset.regStep) === step;
      button.setAttribute('aria-selected', String(active));
      button.classList.toggle('border-primary', active);
      button.classList.toggle('bg-primary-container/40', active);
      button.classList.toggle('text-primary', active);
      button.classList.toggle('border-border', !active);
      button.classList.toggle('bg-surface', !active);
      button.classList.toggle('text-text-muted', !active);
    });
    if (progressLabel) progressLabel.textContent = `Bước ${step} / ${totalSteps}`;
    if (progressBar) {
      progressBar.style.width = `${Math.round((step / totalSteps) * 100)}%`;
      progressBar.parentElement?.setAttribute('aria-valuenow', String(Math.round((step / totalSteps) * 100)));
    }
    if (prevButton) prevButton.disabled = step === 1;
    if (nextButton) nextButton.hidden = step === 6;
    if (nextLabel) nextLabel.textContent = step === 5 ? 'Tiếp tục xác nhận' : 'Tiếp tục';
    updateReview();
  }

  stepButtons.forEach((button) => {
    button.addEventListener('click', () => {
      const target = Number(button.dataset.regStep);
      if (target <= currentStep) goToStep(target);
    });
  });

  periodRadios.forEach((radio) => radio.addEventListener('change', () => {
    jobRadios.forEach((job) => { job.checked = false; });
    refreshJobs();
  }));
  jobRadios.forEach((radio) => radio.addEventListener('change', refreshJobs));
  document.getElementById('registration-note')?.addEventListener('input', updateReview);

  prevButton?.addEventListener('click', () => {
    if (currentStep > 1) goToStep(currentStep - 1);
  });

  nextButton?.addEventListener('click', () => {
    if (currentStep >= 6) return;
    if (!validateStep(currentStep)) return;
    if (currentStep === 5) {
      goToStep(6);
      return;
    }
    goToStep(currentStep + 1);
  });

  document.getElementById('open-confirm-dialog')?.addEventListener('click', () => {
    const checkbox = document.getElementById('confirm-information');
    const error = document.getElementById('step-6-error');
    if (!checkbox?.checked) {
      if (error) error.classList.remove('hidden');
      checkbox?.focus();
      return;
    }
    if (error) error.classList.add('hidden');
    if (dialog?.showModal) dialog.showModal();
  });

  document.getElementById('cancel-submit-btn')?.addEventListener('click', () => dialog?.close());

  form.addEventListener('submit', (event) => {
    if (!validateStep(1) || !validateStep(2)) {
      event.preventDefault();
      goToStep(!selectedPeriod() || !selectedJob() ? 1 : 2);
      return;
    }
    if (!document.getElementById('confirm-information')?.checked) {
      event.preventDefault();
      goToStep(6);
      document.getElementById('step-6-error')?.classList.remove('hidden');
      return;
    }
    const submit = document.getElementById('confirm-submit-btn');
    if (submit) {
      submit.disabled = true;
      submit.textContent = 'Đang gửi...';
    }
  });

  refreshJobs();
  goToStep(1);
})();
