document.addEventListener('click',function(e){
 const add=e.target.closest('[data-add-requirement]'); if(add){const wrap=document.querySelector('[data-requirements]');if(!wrap)return;const row=document.createElement('div');row.className='er-requirement';const input=document.createElement('input');input.type='text';input.name='requirements[]';input.maxLength=500;input.placeholder='Nhập yêu cầu tuyển dụng';input.className='er-field-input';input.required=true;input.style.cssText='flex:1;border:1px solid #d1d5db;border-radius:8px;padding:10px';const del=document.createElement('button');del.type='button';del.className='er-btn danger';del.textContent='Xóa';del.addEventListener('click',()=>row.remove());row.append(input,del);wrap.append(row);}
 const close=e.target.closest('[data-close-post]');if(close){const modal=document.querySelector('[data-close-modal]');if(modal){modal.classList.add('open');const form=modal.querySelector('form');form.querySelector('[name="ma_tin"]').value=close.dataset.closePost;modal.querySelector('[data-modal-title]').textContent=close.dataset.postTitle||'tin tuyển dụng';}}
 if(e.target.matches('[data-modal-cancel]')||e.target.matches('[data-close-modal]')){const modal=document.querySelector('[data-close-modal]');if(modal)modal.classList.remove('open');}
});
document.addEventListener('change',function(e){if(e.target.matches('[data-position-select]')){const opt=e.target.selectedOptions[0];const name=document.querySelector('[data-position-name]');const quota=document.querySelector('[data-position-quota]');const catalogQuota=document.querySelector('[data-position-catalog-quota]');const description=document.querySelector('[data-position-description]');if(name)name.textContent=opt?.dataset.name||'Chưa chọn';if(catalogQuota)catalogQuota.textContent=opt?.dataset.quota||'—';if(quota){if(e.target.dataset.positionInitialized==='true'||!quota.value)quota.value=opt?.dataset.quota||'';}if(description)description.textContent=opt?.dataset.description||'Chọn vị trí để xem mô tả.';e.target.dataset.positionInitialized='true';}});
document.addEventListener('submit',function(e){if(e.target.matches('[data-submit-loading]')){const btn=e.target.querySelector('[type="submit"]');if(btn){btn.disabled=true;btn.dataset.original=btn.textContent;btn.textContent='Đang xử lý…';}}});

document.addEventListener('click',function(e){
 const remove=e.target.closest('[data-remove-requirement]');if(remove){remove.closest('.er-requirement')?.remove();}
 const addEdit=e.target.closest('[data-add-edit-requirement]');if(addEdit){const wrap=document.querySelector('[data-edit-requirements]');if(!wrap)return;const row=document.createElement('div');row.className='er-requirement';const hidden=document.createElement('input');hidden.type='hidden';hidden.name='requirement_ids[]';hidden.value='';const input=document.createElement('input');input.type='text';input.name='requirements[]';input.maxLength=500;input.required=true;input.placeholder='Nhập yêu cầu tuyển dụng';const del=document.createElement('button');del.type='button';del.className='er-btn danger';del.dataset.removeRequirement='';del.textContent='Xóa';row.append(hidden,input,del);wrap.append(row);}
 const form=e.target.closest('[data-edit-form]');if(form){return;}
 const confirm=e.target.closest('[data-save-confirm]');if(confirm){const modal=document.querySelector('[data-save-modal]');const form=document.querySelector('[data-edit-form]');if(modal)modal.classList.remove('open');if(form){const btn=form.querySelector('[type=submit]');if(btn){btn.disabled=true;btn.textContent='Đang lưu…';}form.dataset.confirmed='1';form.requestSubmit();}}
 if(e.target.matches('[data-save-cancel]'))document.querySelector('[data-save-modal]')?.classList.remove('open');
});
document.addEventListener('submit',function(e){
 if(e.target.matches('[data-edit-form]')&&e.target.dataset.confirmed!=='1'){e.preventDefault();document.querySelector('[data-save-modal]')?.classList.add('open');}
});

document.querySelectorAll('[data-interview-form], .ea-status-form').forEach((form) => {
  form.addEventListener('submit', () => {
    const button = form.querySelector('button[type="submit"]');
    if (button) { button.disabled = true; button.dataset.originalText = button.textContent; button.textContent = 'Đang xử lý…'; }
  });
});

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.ei-day[data-date]').forEach(function (day) {
    day.addEventListener('click', function () {
      var date = day.getAttribute('data-date');
      var target = document.getElementById('ei-selected-day');
      if (target) target.textContent = 'Đang lọc lịch trong ngày ' + date.split('-').reverse().join('/');
      var from = document.querySelector('input[name="from"]');
      var to = document.querySelector('input[name="to"]');
      var form = document.querySelector('.ei-filters');
      if (from && to && form) { from.value = date; to.value = date; form.submit(); }
    });
  });
  ['#ei-create-form', '#ei-edit-form'].forEach(function (selector) {
    var form = document.querySelector(selector);
    if (!form) return;
    form.addEventListener('submit', function () {
      var button = form.querySelector('button[type="submit"]');
      if (button) { button.disabled = true; button.dataset.originalText = button.textContent; button.textContent = 'Đang lưu…'; }
    });
  });
});


// Tabs for enterprise internship detail.
document.addEventListener('click', function (event) {
  const tab = event.target.closest('[data-intern-tab]');
  const openTab = event.target.closest('[data-open-tab]');
  const key = tab ? tab.dataset.internTab : (openTab ? openTab.dataset.openTab : '');
  if (!key) return;
  const page = document.querySelector('.ein-page');
  if (!page) return;
  page.querySelectorAll('[data-intern-tab]').forEach((button) => {
    const active = button.dataset.internTab === key;
    button.classList.toggle('is-active', active);
    button.setAttribute('aria-selected', active ? 'true' : 'false');
  });
  page.querySelectorAll('[data-intern-panel]').forEach((panel) => {
    const active = panel.dataset.internPanel === key;
    panel.hidden = !active;
    panel.classList.toggle('is-active', active);
  });
  const target = page.querySelector('[data-intern-panel="' + key + '"]');
  if (target) target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
});

document.addEventListener('DOMContentLoaded', function () {
  const params = new URLSearchParams(window.location.search);
  const requested = params.get('tab');
  if (requested && document.querySelector('[data-intern-tab="' + requested.replace(/[^a-z]/g, '') + '"]')) {
    const button = document.querySelector('[data-intern-tab="' + requested.replace(/[^a-z]/g, '') + '"]');
    button.click();
  }
  if (window.location.hash === '#ein-tab-reports') {
    const button = document.querySelector('[data-intern-tab="reports"]');
    if (button) button.click();
  }
});

// Toggle password visibility on enterprise account settings.
document.addEventListener('click', function (event) {
  const button = event.target.closest('.en-toggle-password');
  if (!button) return;
  const input = button.parentElement.querySelector('input');
  if (!input) return;
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  button.textContent = show ? 'Ẩn' : 'Hiện';
  button.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
});
