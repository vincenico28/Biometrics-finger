<?php
// confirm.php  –  Queue confirmation page
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
  <title>Queue Confirmation · Kiosk</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .confirm-heading {
      font-family: var(--font-display);
      font-size: 1.1rem;
      font-weight: 700;
      text-align: center;
      margin-bottom: 0.3rem;
    }
    .confirm-sub {
      text-align: center;
      font-size: 0.85rem;
      color: var(--clr-muted);
      margin-bottom: 1.5rem;
    }
    .waiting-msg {
      text-align: center;
      font-size: 0.82rem;
      color: var(--clr-muted);
      padding: 0.8rem;
      background: rgba(59,130,246,0.06);
      border-radius: var(--radius-md);
      border: 1px solid rgba(59,130,246,0.15);
      margin-bottom: 1.5rem;
    }
    .action-row {
      display: flex;
      gap: 0.8rem;
      flex-direction: column;
    }
    .timer-bar {
      height: 4px;
      background: var(--clr-border);
      border-radius: 999px;
      overflow: hidden;
      margin-top: 1.5rem;
    }
    .timer-bar-inner {
      height: 100%;
      background: linear-gradient(90deg, var(--clr-accent), var(--clr-accent2));
      border-radius: 999px;
      width: 100%;
      transition: width 1s linear;
    }
    .auto-redirect-label {
      font-size: 0.73rem;
      color: var(--clr-muted);
      text-align: center;
      margin-top: 0.4rem;
    }
  </style>
</head>
<body>
  <div class="kiosk-wrapper">
    <div class="page-content">

      <header class="kiosk-header">
        <div class="school-logo" style="animation:none;background:linear-gradient(135deg,#10b981,#059669);">✅</div>
        <div class="school-name">You're in the Queue!</div>
        <div class="school-subtitle">Please wait for your number to be called</div>
      </header>

      <div class="card">
        <div class="confirm-heading" id="confirm-heading">Queue Number Assigned</div>
        <div class="confirm-sub"    id="confirm-sub">Proceed to the waiting area</div>

        <!-- Queue Number Badge -->
        <div class="queue-display">
          <div class="queue-number-badge">
            <span class="queue-label">Your Number</span>
            <span class="queue-val" id="queue-number">—</span>
          </div>
        </div>

        <!-- Details -->
        <div class="confirm-details" id="confirm-details">
          <div class="confirm-row">
            <span class="confirm-label">Student</span>
            <span class="confirm-value" id="d-student">—</span>
          </div>
          <div class="confirm-row">
            <span class="confirm-label">Service</span>
            <span class="confirm-value" id="d-service">—</span>
          </div>
          <div class="confirm-row">
            <span class="confirm-label">Department</span>
            <span class="confirm-value" id="d-department">—</span>
          </div>
          <div class="confirm-row">
            <span class="confirm-label">Status</span>
            <span class="confirm-value">
              <span class="status-badge status-pending" id="d-status">Pending</span>
            </span>
          </div>
          <div class="confirm-row">
            <span class="confirm-label">Time</span>
            <span class="confirm-value" id="d-time">—</span>
          </div>
        </div>

        <div class="waiting-msg">
          📢 Please listen for your queue number to be called at the <strong id="dept-window"></strong> window.
        </div>

        <div class="action-row">
          <button class="btn btn-primary btn-block" onclick="window.print()">🖨️ Print Receipt</button>
          <button class="btn btn-ghost btn-block" id="btn-new-session">Start New Session</button>
        </div>

        <div class="timer-bar mt-2">
          <div class="timer-bar-inner" id="timer-bar"></div>
        </div>
        <div class="auto-redirect-label" id="timer-label">Auto-returning to home in <span id="timer-count">30</span>s</div>
      </div>

    </div>
  </div>

  <script>
    (function () {
      const queue   = JSON.parse(sessionStorage.getItem('kiosk_queue')  || 'null');
      const student = JSON.parse(sessionStorage.getItem('kiosk_student') || 'null');

      if (!queue || !student) {
        window.location.href = 'index.php';
        return;
      }

      // Populate
      document.getElementById('queue-number').textContent = queue.queue_number;
      document.getElementById('d-student').textContent    = student.name;
      document.getElementById('d-service').textContent    = queue.service_type;
      document.getElementById('d-department').textContent = queue.department;
      document.getElementById('d-time').textContent       = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: true });
      document.getElementById('dept-window').textContent  = queue.department;

      document.getElementById('confirm-heading').textContent =
        `Queue #${queue.queue_number} Assigned`;
      document.getElementById('confirm-sub').textContent =
        `${queue.service_type} · ${queue.department}`;

      // Auto-redirect timer (30s)
      let seconds = 30;
      const timerBar   = document.getElementById('timer-bar');
      const timerCount = document.getElementById('timer-count');

      const interval = setInterval(() => {
        seconds--;
        timerCount.textContent = seconds;
        timerBar.style.width   = (seconds / 30 * 100) + '%';
        if (seconds <= 0) {
          clearInterval(interval);
          sessionStorage.clear();
          window.location.href = 'index.php';
        }
      }, 1000);

      // New session
      document.getElementById('btn-new-session').addEventListener('click', () => {
        clearInterval(interval);
        sessionStorage.clear();
        window.location.href = 'index.php';
      });
    })();
  </script>
</body>
</html>
