(function () {
  'use strict';

  var shell = document.querySelector('.admin-shell');
  var sidebar = document.getElementById('admin-sidebar');
  var backdrop = document.getElementById('admin-sidebar-backdrop');
  var mobileOpen = document.getElementById('admin-mobile-menu-toggle');
  var mobileClose = document.getElementById('admin-close-sidebar');
  var desktopCollapse = document.getElementById('admin-desktop-collapse-toggle');
  var popovers = [
    { button: document.getElementById('admin-notification-toggle'), panel: document.getElementById('admin-notification-dropdown') },
    { button: document.getElementById('admin-profile-toggle'), panel: document.getElementById('admin-profile-dropdown') }
  ];

  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('is-open');
    if (backdrop) backdrop.hidden = true;
    if (mobileOpen) mobileOpen.setAttribute('aria-expanded', 'false');
  }

  function openSidebar() {
    if (sidebar) sidebar.classList.add('is-open');
    if (backdrop) backdrop.hidden = false;
    if (mobileOpen) mobileOpen.setAttribute('aria-expanded', 'true');
  }

  function closePopovers() {
    popovers.forEach(function (item) {
      if (item.panel) item.panel.hidden = true;
      if (item.button) item.button.setAttribute('aria-expanded', 'false');
    });
  }

  function togglePopover(item, event) {
    if (!item.button || !item.panel) return;
    event.stopPropagation();
    var shouldOpen = item.panel.hidden;
    closePopovers();
    if (shouldOpen) {
      item.panel.hidden = false;
      item.button.setAttribute('aria-expanded', 'true');
    }
  }

  if (mobileOpen) mobileOpen.addEventListener('click', openSidebar);
  if (mobileClose) mobileClose.addEventListener('click', closeSidebar);
  if (backdrop) backdrop.addEventListener('click', closeSidebar);

  if (desktopCollapse && shell) {
    desktopCollapse.addEventListener('click', function () {
      var collapsed = shell.classList.toggle('sidebar-collapsed');
      desktopCollapse.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      desktopCollapse.setAttribute('aria-label', collapsed ? 'Mở rộng thanh bên' : 'Thu gọn thanh bên');
    });
  }

  popovers.forEach(function (item) {
    if (item.button) item.button.addEventListener('click', function (event) {
      togglePopover(item, event);
    });
  });

  document.addEventListener('click', function (event) {
    var insidePopover = popovers.some(function (item) {
      return (item.button && item.button.contains(event.target)) ||
             (item.panel && item.panel.contains(event.target));
    });
    if (!insidePopover) closePopovers();
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closePopovers();
      closeSidebar();
    }
  });

  if (sidebar) {
    sidebar.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        if (window.innerWidth <= 900) closeSidebar();
      });
    });
  }

  window.addEventListener('resize', function () {
    if (window.innerWidth > 900) closeSidebar();
  });
})();
