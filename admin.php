<?php
// admin.php  –  Admin dashboard
$page_title = 'Admin Dashboard · Kiosk System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    body { overflow: hidden; }
    .admin-layout { height: 100vh; overflow: hidden; }
    .admin-main   { height: 100vh; overflow-y: auto; }

    .live-dot {
      width: 8px; height: 8px;
      border-radius: 50%;
      background: var(--clr-success);
      animation: livePulse 1.5s ease-in-out infinite;
      display: inline-block;
    }
    @keyframes livePulse {
      0%, 100% { opacity: 1; box-shadow: 0 0 0 0 rgba(16,185,129,0.4); }
      50%       { opacity: 0.7; box-shadow: 0 0 0 5px rgba(16,185,129,0); }
    }

    .dept-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      padding: 0.2rem 0.6rem;
      border-radius: 999px;
      font-size: 0.7rem;
      font-weight: 600;
    }
    .dept-registrar { background: rgba(59,130,246,0.12); color: var(--clr-accent); }
    .dept-cashier   { background: rgba(16,185,129,0.12); color: var(--clr-success); }

    @media (max-width: 900px) {
      body { overflow: auto; }
      .admin-layout { height: auto; flex-direction: column; }
      .admin-main   { height: auto; overflow: visible; }
    }
  </style>
</head>
<body>
  <div class="admin-layout">

    <!-- Sidebar -->
    <aside class="admin-sidebar">
      <div class="sidebar-logo">
        <div class="logo-icon">🎓</div>
        <div class="logo-text">
          Kiosk Admin
          <span>Queue Management</span>
        </div>
      </div>

      <button class="sidebar-nav-item active">📊 Dashboard</button>
      <button class="sidebar-nav-item" onclick="window.open('index.php','_blank')">🖥️ Open Kiosk</button>
      <button class="sidebar-nav-item" onclick="window.location.href='enroll.php'">🖐️ Enroll Fingerprint</button>

      <div style="margin-top:auto;padding-top:1rem;border-top:1px solid var(--clr-border);">
        <div style="font-size:0.75rem;color:var(--clr-muted);line-height:1.6;">
          <div>📅 <?= date('l, F j, Y') ?></div>
          <div style="margin-top:0.4rem;display:flex;align-items:center;gap:0.4rem;">
            <span class="live-dot"></span> Live updates every 5s
          </div>
        </div>
      </div>
    </aside>

    <!-- Main content -->
    <main class="admin-main">
      <div style="padding:2rem;">

        <!-- Top bar -->
        <div class="admin-topbar">
          <div>
            <div class="admin-title">Queue Dashboard</div>
            <div style="font-size:0.8rem;color:var(--clr-muted);margin-top:0.3rem;" id="last-updated">Loading…</div>
          </div>
          <div class="topbar-actions">
            <button class="btn btn-ghost" id="btn-sound" title="Toggle sound">🔔</button>
            <button class="btn btn-primary" onclick="location.reload()">↻ Refresh</button>
          </div>
        </div>

        <!-- Stats Row -->
        <div class="stats-row">
          <div class="stat-card stat-total">
            <div class="stat-icon">📋</div>
            <div class="stat-val" id="stat-total">–</div>
            <div class="stat-label">Total Today</div>
          </div>
          <div class="stat-card stat-pending">
            <div class="stat-icon">⏳</div>
            <div class="stat-val" id="stat-pending">–</div>
            <div class="stat-label">Pending</div>
          </div>
          <div class="stat-card stat-processing">
            <div class="stat-icon">⚙️</div>
            <div class="stat-val" id="stat-processing">–</div>
            <div class="stat-label">Processing</div>
          </div>
          <div class="stat-card stat-completed">
            <div class="stat-icon">✅</div>
            <div class="stat-val" id="stat-completed">–</div>
            <div class="stat-label">Completed</div>
          </div>
        </div>

        <!-- Filters -->
        <div class="filters-bar">
          <button class="filter-btn active" data-filter="all">All</button>
          <button class="filter-btn" data-filter="Pending">Pending</button>
          <button class="filter-btn" data-filter="Processing">Processing</button>
          <button class="filter-btn" data-filter="Completed">Completed</button>
          <select class="dept-filter" id="dept-filter">
            <option value="all">All Departments</option>
            <option value="Registrar">🏫 Registrar</option>
            <option value="Cashier">💳 Cashier</option>
          </select>
        </div>

        <!-- Table -->
        <div class="table-wrapper">
          <table class="requests-table">
            <thead>
              <tr>
                <th>Queue #</th>
                <th>Student</th>
                <th>Service</th>
                <th>Department</th>
                <th>Status</th>
                <th>Time</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="requests-tbody">
              <tr>
                <td colspan="7">
                  <div class="empty-state">
                    <div class="empty-icon">⏳</div>
                    <p>Loading requests…</p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

      </div><!-- /padding -->
    </main>

  </div><!-- /admin-layout -->

  <!-- Toast container -->
  <div class="toast-container" id="toast-container"></div>

  <script src="assets/js/admin.js"></script>
</body>
</html>
