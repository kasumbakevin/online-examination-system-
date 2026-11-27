// Sidebar toggle on small screens + loading state on form submit
document.addEventListener('DOMContentLoaded', () => {
  const t = document.getElementById('sidebarToggle'), s = document.getElementById('appSidebar');
  if (t && s) t.addEventListener('click', () => s.classList.toggle('open'));
  document.querySelectorAll('form[data-loading]').forEach(f => f.addEventListener('submit', () => {
    const b = f.querySelector('button[type=submit]');
    if (b) { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Please wait...'; }
  }));
});
