/**
 * TechnoHacks Solutions Pvt. Ltd. — Portal Dashboard JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
  // Mobile sidebar drawer toggle
  const sidebar = document.getElementById('thSidebar');
  const backdrop = document.getElementById('thSidebarBackdrop');
  const toggleBtn = document.getElementById('thSidebarToggle');
  const closeBtn = document.getElementById('thSidebarClose');

  function openSidebar() {
    if (sidebar) sidebar.classList.add('open');
    if (backdrop) backdrop.classList.add('show');
  }
  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('show');
  }

  if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
  if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
  if (backdrop) backdrop.addEventListener('click', closeSidebar);

  // Confirm dialogs on destructive buttons/forms
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    const eventName = el.tagName === 'FORM' ? 'submit' : 'click';
    el.addEventListener(eventName, function (e) {
      const msg = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Live avatar preview
  document.querySelectorAll('[data-avatar-preview]').forEach((input) => {
    input.addEventListener('change', function () {
      const target = document.querySelector(this.getAttribute('data-avatar-preview'));
      if (target && this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => { target.src = e.target.result; };
        reader.readAsDataURL(this.files[0]);
      }
    });
  });

  // Quiz countdown timer
  const timerEl = document.getElementById('thQuizTimer');
  if (timerEl) {
    let remaining = parseInt(timerEl.getAttribute('data-seconds') || '0', 10);
    const form = document.getElementById('thQuizForm');
    if (remaining > 0) {
      const tick = () => {
        if (remaining <= 0) {
          timerEl.textContent = '00:00';
          timerEl.classList.add('bg-danger', 'text-white');
          if (form) {
            const flag = document.createElement('input');
            flag.type = 'hidden';
            flag.name = 'auto_submitted';
            flag.value = '1';
            form.appendChild(flag);
            form.submit();
          }
          return;
        }
        const m = Math.floor(remaining / 60);
        const s = remaining % 60;
        timerEl.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        if (remaining <= 60) {
          timerEl.classList.remove('text-primary');
          timerEl.classList.add('text-danger');
        }
        remaining -= 1;
      };
      tick();
      setInterval(tick, 1000);
    }
  }
});
