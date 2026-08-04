/**
 * Global front-end behaviors: sidebar toggle, dark mode, toast helper,
 * confirm-dialog helper, and idle auto-logout countdown.
 */

document.addEventListener('DOMContentLoaded', function () {
  // --- Sidebar toggle (mobile) ---
  const toggleBtn = document.getElementById('sidebarToggle');
  const sidebar = document.querySelector('.hms-sidebar');
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', () => sidebar.classList.toggle('show'));
    document.addEventListener('click', (e) => {
      if (window.innerWidth < 992 && sidebar.classList.contains('show') &&
          !sidebar.contains(e.target) && e.target !== toggleBtn) {
        sidebar.classList.remove('show');
      }
    });
  }

  // --- Dark mode ---
  const darkToggle = document.getElementById('darkModeToggle');
  if (localStorage.getItem('hms_dark') === '1') document.body.classList.add('dark-mode');
  if (darkToggle) {
    darkToggle.addEventListener('click', () => {
      document.body.classList.toggle('dark-mode');
      localStorage.setItem('hms_dark', document.body.classList.contains('dark-mode') ? '1' : '0');
    });
  }

  // --- Auto-render flash toasts already placed in DOM (data-toast elements) ---
  document.querySelectorAll('[data-toast]').forEach(el => {
    const toast = new bootstrap.Toast(el, { delay: 4000 });
    toast.show();
  });

  // --- Confirmation dialogs for destructive actions ---
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function (e) {
      const msg = this.getAttribute('data-confirm') || 'Are you sure?';
      if (!confirm(msg)) e.preventDefault();
    });
  });

  // --- Idle auto-logout (mirrors SESSION_LIFETIME server-side) ---
  if (document.body.dataset.authGuard === '1') {
    const timeoutMs = (parseInt(document.body.dataset.sessionLifetime || '1800', 10)) * 1000;
    let idleTimer;
    const resetTimer = () => {
      clearTimeout(idleTimer);
      idleTimer = setTimeout(() => {
        window.location.href = document.body.dataset.logoutUrl || '../auth/logout.php';
      }, timeoutMs);
    };
    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(evt =>
      document.addEventListener(evt, resetTimer, { passive: true })
    );
    resetTimer();
  }
});

/** Simple toast trigger usable from any inline script: showToast('success', 'Saved!') */
function showToast(type, message) {
  const container = document.getElementById('toastContainer');
  if (!container) return alert(message);
  const id = 'toast-' + Date.now();
  const bg = { success: 'success', error: 'danger', danger: 'danger', warning: 'warning', info: 'info' }[type] || 'secondary';
  const html = `
    <div id="${id}" class="toast align-items-center text-white bg-${bg} border-0" role="alert">
      <div class="d-flex">
        <div class="toast-body">${message}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>`;
  container.insertAdjacentHTML('beforeend', html);
  const el = document.getElementById(id);
  new bootstrap.Toast(el, { delay: 4000 }).show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}
