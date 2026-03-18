<?php
// kiosk.php  –  Service selection interface
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
  <title>Select Service · Kiosk</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="kiosk-wrapper">
    <div class="page-content">

      <!-- Header -->
      <header class="kiosk-header">
        <div class="school-logo">🎓</div>
        <div class="school-name">Student Services</div>
        <div class="school-subtitle">Choose a service to get your queue number</div>
      </header>

      <!-- Card -->
      <div class="card">

        <!-- Student Banner -->
        <div class="student-banner">
          <div class="student-avatar" id="student-initial">?</div>
          <div class="student-info">
            <div class="student-name" id="student-name">Loading…</div>
            <div class="student-meta" id="student-meta"></div>
            <div class="student-id"   id="student-id-display"></div>
          </div>
          <div style="margin-left:auto;">
            <button class="btn btn-ghost btn-sm" id="btn-logout" title="Logout">← Exit</button>
          </div>
        </div>

        <!-- Department Tabs -->
        <div class="dept-tabs">
          <button class="dept-tab active" data-dept="Registrar">🏫 Registrar</button>
          <button class="dept-tab"        data-dept="Cashier">💳 Cashier</button>
        </div>

        <!-- Services Grid -->
        <div class="services-grid" id="services-grid">
          <!-- Populated by kiosk.js -->
        </div>

        <p class="text-muted text-center mt-2" style="font-size:0.8rem;">
          Tap a service to join the queue
        </p>
      </div>

    </div>
  </div>

  <!-- Loading Overlay -->
  <div class="loading-overlay" id="loading-overlay">
    <div class="spinner"></div>
  </div>

  <script src="assets/js/kiosk.js"></script>
</body>
</html>
