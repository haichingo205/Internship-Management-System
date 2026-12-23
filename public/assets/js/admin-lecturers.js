document.addEventListener('DOMContentLoaded',()=>{
  const tabs=[...document.querySelectorAll('[data-mode]')],panels=[...document.querySelectorAll('[data-panel]')];
  tabs.forEach(tab=>tab.addEventListener('click',()=>{tabs.forEach(t=>t.classList.toggle('active',t===tab));panels.forEach(p=>p.hidden=p.dataset.panel!==tab.dataset.mode)}));
  const all=document.querySelector('[data-select-all]');
  if(all){all.addEventListener('change',()=>document.querySelectorAll('.al-select-row').forEach(c=>c.checked=all.checked));}
  const select=document.getElementById('al-lecturer-select'),hidden=document.getElementById('al-selected-lecturer');
  const cards=[...document.querySelectorAll('[data-lecturer-card]')],checks=[...document.querySelectorAll('[data-student-checkbox]')];
  const count=document.getElementById('al-selected-count'),name=document.getElementById('al-preview-lecturer'),code=document.getElementById('al-preview-code'),list=document.getElementById('al-preview-students'),submit=document.getElementById('al-confirm-assignment');
  const sync=()=>{
    const chosen=cards.find(c=>c.dataset.id===(select?.value||hidden?.value||''));
    if(hidden) hidden.value=select?.value||hidden.value;
    cards.forEach(c=>{const active=chosen===c;c.classList.toggle('selected',active);c.setAttribute('aria-pressed',active?'true':'false')});
    const picked=checks.filter(c=>c.checked);
    if(count) count.textContent=String(picked.length);
    if(name) name.textContent=chosen?chosen.dataset.name:'Chưa chọn giảng viên';
    if(code) code.textContent=chosen?chosen.dataset.id:'Chọn giảng viên ở phía trên';
    if(list){list.replaceChildren();if(!picked.length){const li=document.createElement('li');li.textContent='Chưa có sinh viên được chọn.';list.append(li)}else picked.forEach(c=>{const row=c.closest('[data-student-row]');const li=document.createElement('li');li.textContent=row.dataset.studentCode+' · '+row.dataset.studentName;list.append(li)})}
    if(submit) submit.disabled=!chosen||!picked.length;
  };
  cards.forEach(card=>card.addEventListener('click',()=>{if(select){select.value=card.dataset.id;select.dispatchEvent(new Event('change'))}else if(hidden){hidden.value=card.dataset.id;sync()}}));
  select?.addEventListener('change',sync);checks.forEach(c=>c.addEventListener('change',sync));sync();
});