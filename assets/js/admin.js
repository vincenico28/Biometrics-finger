// ============================================================
// admin.js  –  Admin dashboard logic with AJAX polling
// ============================================================

const AdminDashboard = (() => {
  let _pollInterval = null;
  let _currentFilter = 'all';
  let _currentDept   = 'all';
  let _lastCount     = 0;
  const POLL_MS = 5000;

  // ── Bootstrap ─────────────────────────────────────────────
  function init() {
    attachFilters();
    fetchRequests();
    startPolling();

    // Sound toggle
    const soundBtn = document.getElementById('btn-sound');
    if (soundBtn) soundBtn.addEventListener('click', toggleSound);
  }

  // ── Polling ───────────────────────────────────────────────
  function startPolling() {
    _pollInterval = setInterval(fetchRequests, POLL_MS);
  }

  function stopPolling() {
    clearInterval(_pollInterval);
  }

  // ── Fetch requests from API ───────────────────────────────
  function fetchRequests() {
    let url = 'api/get_requests.php?';
    const params = [];
    if (_currentFilter !== 'all') params.push(`status=${encodeURIComponent(_currentFilter)}`);
    if (_currentDept   !== 'all') params.push(`department=${encodeURIComponent(_currentDept)}`);
    url += params.join('&');

    fetch(url)
      .then(r => r.json())
      .then(data => {
        if (!data.success) return;
        updateStats(data.stats);
        renderTable(data.requests);

        // New queue notification
        if (_lastCount > 0 && data.count > _lastCount) {
          const diff = data.count - _lastCount;
          showToast(`${diff} new request${diff > 1 ? 's' : ''} received!`, 'info');
          playSound();
        }
        _lastCount = data.count;
        updateTimestamp();
      })
      .catch(() => {
        // Silent fail on poll
      });
  }

  // ── Stats cards ───────────────────────────────────────────
  function updateStats(stats) {
    const keys = { Pending: 'stat-pending', Processing: 'stat-processing', Completed: 'stat-completed' };
    let total = 0;
    for (const [k, id] of Object.entries(keys)) {
      const el = document.getElementById(id);
      const n  = stats[k] || 0;
      total += n;
      if (el) el.textContent = n;
    }
    const totalEl = document.getElementById('stat-total');
    if (totalEl) totalEl.textContent = total;
  }

  // ── Render table ──────────────────────────────────────────
  function renderTable(requests) {
    const tbody = document.getElementById('requests-tbody');
    if (!tbody) return;

    if (requests.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="7">
            <div class="empty-state">
              <div class="empty-icon">📭</div>
              <p>No requests found for the selected filter.</p>
            </div>
          </td>
        </tr>`;
      return;
    }

    const prevIds = new Set([...tbody.querySelectorAll('tr[data-id]')].map(r => r.dataset.id));

    tbody.innerHTML = requests.map(req => {
      const isNew = !prevIds.has(String(req.id));
      const statusClass = `status-${req.status.toLowerCase()}`;
      const deptIcon = req.department === 'Registrar' ? '🏫' : '💳';

      return `
        <tr data-id="${req.id}" class="${isNew ? 'new-row' : ''}">
          <td><span class="queue-num">${esc(req.queue_number)}</span></td>
          <td>
            <div style="font-weight:500">${esc(req.student_name)}</div>
            <div style="font-size:0.72rem;color:var(--clr-muted)">${esc(req.student_id)}</div>
          </td>
          <td>${esc(req.service_type)}</td>
          <td>${deptIcon} ${esc(req.department)}</td>
          <td><span class="status-badge ${statusClass}">${esc(req.status)}</span></td>
          <td style="font-size:0.75rem;color:var(--clr-muted)">${formatTime(req.created_at)}</td>
          <td>
            <div class="action-btns">
              ${actionButtons(req)}
            </div>
          </td>
        </tr>`;
    }).join('');

    // Attach action handlers
    tbody.querySelectorAll('.action-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        updateStatus(Number(btn.dataset.id), btn.dataset.status);
      });
    });
  }

  function actionButtons(req) {
    const btns = [];
    if (req.status === 'Pending') {
      btns.push(`<button class="btn btn-primary btn-sm action-btn" data-id="${req.id}" data-status="Processing">▶ Start</button>`);
      btns.push(`<button class="btn btn-ghost btn-sm action-btn" data-id="${req.id}" data-status="Cancelled">✕ Cancel</button>`);
    } else if (req.status === 'Processing') {
      btns.push(`<button class="btn btn-success btn-sm action-btn" data-id="${req.id}" data-status="Completed">✓ Done</button>`);
    } else {
      btns.push(`<span style="font-size:0.75rem;color:var(--clr-muted)">${req.status}</span>`);
    }
    return btns.join('');
  }

  // ── Update status via API ─────────────────────────────────
  function updateStatus(id, status) {
    fetch('api/update_status.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id, status }),
    })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          showToast(`Queue updated to ${status}`, 'success');
          fetchRequests();
        } else {
          showToast(data.error || 'Update failed.', 'error');
        }
      })
      .catch(() => showToast('Network error.', 'error'));
  }

  // ── Filters ───────────────────────────────────────────────
  function attachFilters() {
    document.querySelectorAll('.filter-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        _currentFilter = btn.dataset.filter;
        _lastCount = 0;
        fetchRequests();
      });
    });

    const deptSelect = document.getElementById('dept-filter');
    if (deptSelect) {
      deptSelect.addEventListener('change', () => {
        _currentDept = deptSelect.value;
        _lastCount = 0;
        fetchRequests();
      });
    }
  }

  // ── Sound ─────────────────────────────────────────────────
  let _soundEnabled = true;

  function playSound() {
    if (!_soundEnabled) return;
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.frequency.setValueAtTime(880, ctx.currentTime);
      osc.frequency.setValueAtTime(660, ctx.currentTime + 0.1);
      gain.gain.setValueAtTime(0.3, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
      osc.start(ctx.currentTime);
      osc.stop(ctx.currentTime + 0.4);
    } catch { /* Audio not available */ }
  }

  function toggleSound() {
    _soundEnabled = !_soundEnabled;
    const btn = document.getElementById('btn-sound');
    if (btn) btn.textContent = _soundEnabled ? '🔔' : '🔕';
    showToast(`Sound ${_soundEnabled ? 'enabled' : 'disabled'}`, 'info');
  }

  // ── Helpers ───────────────────────────────────────────────
  function esc(str) {
    if (str == null) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function formatTime(ts) {
    const d = new Date(ts);
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: true });
  }

  function updateTimestamp() {
    const el = document.getElementById('last-updated');
    if (el) el.textContent = `Updated ${new Date().toLocaleTimeString()}`;
  }

  function showToast(msg, type = 'info') {
    window.KioskToast && window.KioskToast.show(msg, type);
  }

  return { init };
})();

// Toast (reuse from kiosk.js if already loaded, else define here)
if (!window.KioskToast) {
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
      toast.innerHTML = `<span class="toast-icon">${icons[type]||'ℹ️'}</span><span class="toast-msg">${msg}</span>`;
      container.appendChild(toast);
      setTimeout(() => {
        toast.classList.add('removing');
        setTimeout(() => toast.remove(), 300);
      }, duration);
    }
    return { show };
  })();
}

document.addEventListener('DOMContentLoaded', () => AdminDashboard.init());
