document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.getElementById('app-sidebar');
  const backdrop = document.getElementById('mobile-backdrop');
  const openMobile = () => {
    sidebar?.classList.remove('-translate-x-full');
    backdrop?.classList.remove('hidden');
  };
  const closeMobile = () => {
    sidebar?.classList.add('-translate-x-full');
    backdrop?.classList.add('hidden');
  };

  document.getElementById('mobile-menu-btn')?.addEventListener('click', openMobile);
  document.getElementById('mobile-close-btn')?.addEventListener('click', closeMobile);
  backdrop?.addEventListener('click', closeMobile);

  document.querySelectorAll('[data-group-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
      const group = document.getElementById(button.dataset.groupToggle);
      if (!group) return;
      const expanded = button.getAttribute('aria-expanded') === 'true';
      button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
      group.classList.toggle('hidden', expanded);
      button.querySelector('.group-chevron')?.classList.toggle('rotate-180', !expanded);
    });
  });

  [['notif-btn', 'notif-dropdown'], ['profile-btn', 'profile-dropdown']].forEach(([buttonId, menuId]) => {
    const button = document.getElementById(buttonId);
    const menu = document.getElementById(menuId);
    button?.addEventListener('click', (event) => {
      event.stopPropagation();
      if (!menu) return;
      const isHidden = menu.hasAttribute('hidden');
      document.querySelectorAll('[id$="-dropdown"]').forEach((dropdown) => dropdown.setAttribute('hidden', ''));
      button.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
      if (isHidden) menu.removeAttribute('hidden');
    });
  });

  document.addEventListener('click', () => {
    document.querySelectorAll('[id$="-dropdown"]').forEach((dropdown) => dropdown.setAttribute('hidden', ''));
  });

  document.querySelectorAll('[data-href]').forEach((button) => {
    button.addEventListener('click', () => {
      window.location.href = button.dataset.href;
    });
  });

  document.getElementById('desktop-collapse-btn')?.addEventListener('click', () => {
    document.body.classList.toggle('sidebar-collapsed');
  });
});
