(() => {
  'use strict';
  const tabs = Array.from(document.querySelectorAll('[data-detail-tab]'));
  const panels = Array.from(document.querySelectorAll('[data-detail-panel]'));
  if (!tabs.length || !panels.length) return;

  const activate = (name, updateHash = true) => {
    const tab = tabs.find((item) => item.dataset.detailTab === name);
    const panel = panels.find((item) => item.dataset.detailPanel === name);
    if (!tab || !panel) return;

    tabs.forEach((item) => {
      const active = item === tab;
      item.classList.toggle('is-active', active);
      item.setAttribute('aria-selected', active ? 'true' : 'false');
      item.tabIndex = active ? 0 : -1;
    });
    panels.forEach((item) => {
      const active = item === panel;
      item.classList.toggle('is-active', active);
      item.hidden = !active;
    });

    if (updateHash && window.history && window.history.replaceState) {
      window.history.replaceState(null, '', `#${name}`);
    }
  };

  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => activate(tab.dataset.detailTab));
    tab.addEventListener('keydown', (event) => {
      if (!['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
      event.preventDefault();
      let next = index;
      if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
      if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
      if (event.key === 'Home') next = 0;
      if (event.key === 'End') next = tabs.length - 1;
      tabs[next].focus();
      activate(tabs[next].dataset.detailTab);
    });
  });

  document.querySelectorAll('[data-detail-tab-link]').forEach((link) => {
    link.addEventListener('click', (event) => {
      const name = link.dataset.detailTabLink;
      if (!tabs.some((tab) => tab.dataset.detailTab === name)) return;
      event.preventDefault();
      activate(name);
      document.querySelector('.student-detail-tabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  const initial = window.location.hash.replace('#', '');
  if (tabs.some((tab) => tab.dataset.detailTab === initial)) activate(initial, false);
  else activate('personal', false);
})();
