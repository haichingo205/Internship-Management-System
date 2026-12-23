(() => {
 const sidebar=document.getElementById('lecturer-sidebar');
 const backdrop=document.querySelector('[data-sidebar-backdrop]');
 const open=document.querySelector('[data-sidebar-open]');
 const close=document.querySelector('[data-sidebar-close]');
 const hide=()=>{sidebar?.classList.remove('is-open');backdrop?.classList.remove('is-visible');};
 open?.addEventListener('click',()=>{sidebar?.classList.add('is-open');backdrop?.classList.add('is-visible');});
 close?.addEventListener('click',hide);backdrop?.addEventListener('click',hide);
 document.addEventListener('keydown',e=>{if(e.key==='Escape')hide();});
 const pairs=[['[data-notice-toggle]','[data-notice-panel]'],['[data-profile-toggle]','[data-profile-panel]']];
 pairs.forEach(([triggerSelector,panelSelector])=>{
   const trigger=document.querySelector(triggerSelector),panel=document.querySelector(panelSelector);
   trigger?.addEventListener('click',()=>{const willOpen=panel?.hidden;document.querySelectorAll('.lecturer-popover').forEach(el=>el.hidden=true);if(panel)panel.hidden=!willOpen;});
 });
 document.addEventListener('click',e=>{if(!e.target.closest('.lecturer-popover-wrap'))document.querySelectorAll('.lecturer-popover').forEach(el=>el.hidden=true);});
})();
