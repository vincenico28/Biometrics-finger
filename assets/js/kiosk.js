// ============================================================
// kiosk.js  –  Service selection page logic
// ============================================================

const KioskApp = (() => {
  let _student      = null;
  let _selectedDept = 'Registrar';

  const SERVICES = [
    { id: 'transcript',   label: 'Request Transcript',      icon: '📋', dept: 'Registrar' },
    { id: 'enrollment',   label: 'Enrollment Verification', icon: '✅', dept: 'Registrar' },
    { id: 'document',     label: 'Document Request',        icon: '📄', dept: 'Registrar' },
    { id: 'moral',        label: 'Good Moral Certificate',  icon: '🏅', dept: 'Registrar' },
    { id: 'payment',      label: 'Payment Inquiry',         icon: '💳', dept: 'Cashier' },
    { id: 'assessment',   label: 'Fee Assessment',          icon: '🧾', dept: 'Cashier' },
  ];

  function init() {
    // Load student from sessionStorage
    const raw = sessionStorage.getItem('kiosk_student');
    if (!raw) {
      window.location.href = 'index.php';
      return;
    }

    try { _student = JSON.parse(raw); }
    catch { window.location.href = 'index.php'; return; }

    renderStudentBanner();
    renderDeptTabs();
    renderServices();
    attachEvents();
  }

  function renderStudentBanner() {
    const nameEl   = document.getElementById('student-name');
    const metaEl   = document.getElementById('student-meta');
    const idEl     = document.getElementById('student-id-display');
    const initial  = document.getElementById('student-initial');

    if (nameEl)   nameEl.textContent   = _student.name;
    if (metaEl)   metaEl.textContent   = `${_student.course} · Year ${_student.year_level}`;
    if (idEl)     idEl.textContent     = _student.student_id;
    if (initial)  initial.textContent  = _student.name.charAt(0).toUpperCase();
  }

  function renderDeptTabs() {
    const tabs = document.querySelectorAll('.dept-tab');
    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        _selectedDept = tab.dataset.dept;
        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        renderServices();
      });
    });
  }

  function renderServices() {
    const grid = document.getElementById('services-grid');
    if (!grid) return;

    const filtered = SERVICES.filter(s => s.dept === _selectedDept);
    grid.innerHTML = filtered.map(s => `
      <button class="service-btn" data-service="${s.label}" data-dept="${s.dept}">
        <span class="service-icon">${s.icon}</span>
        <div class="service-title">${s.label}</div>
        <div class="service-dept">${s.dept.toUpperCase()}</div>
      </button>
    `).join('');

    grid.querySelectorAll('.service-btn').forEach(btn => {
      btn.addEventListener('click', () => selectService(btn.dataset.service, btn.dataset.dept));
    });
  }

  function selectService(serviceType, department) {
    showLoading(true);

    fetch('api/create_request.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        student_id:   _student.student_id,
        service_type: serviceType,
        department:   department,
      }),
    })
      .then(r => r.json())
      .then(data => {
        showLoading(false);
        if (data.success) {
          sessionStorage.setItem('kiosk_queue', JSON.stringify(data));
          window.location.href = 'confirm.php';
        } else {
          showToast(data.error || 'Failed to create request.', 'error');
        }
      })
      .catch(() => {
        showLoading(false);
        showToast('Network error. Please try again.', 'error');
      });
  }

  function attachEvents() {
    const logoutBtn = document.getElementById('btn-logout');
    if (logoutBtn) {
      logoutBtn.addEventListener('click', () => {
        sessionStorage.removeItem('kiosk_student');
        window.location.href = 'index.php';
      });
    }
  }

  function showLoading(visible) {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) overlay.classList.toggle('active', visible);
  }

  function showToast(msg, type = 'info') {
    window.KioskToast && window.KioskToast.show(msg, type);
  }

  return { init };
})();

// Toast utility (shared)
window.KioskToast = (() => {
  function show(msg, type = 'info', duration = 3500) {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }

    const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<span class="toast-icon">${icons[type] || 'ℹ️'}</span><span class="toast-msg">${msg}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
      toast.classList.add('removing');
      setTimeout(() => toast.remove(), 300);
    }, duration);
  }
  return { show };
})();

document.addEventListener('DOMContentLoaded', () => KioskApp.init());
