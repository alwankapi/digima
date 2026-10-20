document.addEventListener('DOMContentLoaded', () => {
  const sidebarToggle = document.getElementById('sidebarToggleBtn');
  const sidebar = document.getElementById('dashboardSidebar');
  const overlay = document.getElementById('sidebarOverlay');
  const mobileMenu = document.getElementById('mobileMenuBtn');

  if (!sidebarToggle || !sidebar || !overlay) return;

  function closeSidebar() {
    sidebar.classList.add('mobile-closed');
    overlay.classList.remove('open');
    mobileMenu?.setAttribute('aria-expanded', 'false');
  }

  function toggleSidebar() {
    const isMobile = window.innerWidth < 1024;
    if (isMobile) {
      sidebar.classList.toggle('mobile-closed');
      overlay.classList.toggle('open');
      const isOpen = !sidebar.classList.contains('mobile-closed');
      mobileMenu?.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    } else {
      sidebar.classList.toggle('closed');
    }
  }

  sidebarToggle?.addEventListener('click', toggleSidebar);
  mobileMenu?.addEventListener('click', toggleSidebar);
  overlay?.addEventListener('click', closeSidebar);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !sidebar.classList.contains('mobile-closed')) {
      closeSidebar();
    }
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth >= 1024) {
      sidebar.classList.remove('mobile-closed');
      overlay.classList.remove('open');
    }
  });
});
