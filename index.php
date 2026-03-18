<?php
// index.php  –  Biometric authentication screen
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
  <title>Kiosk Login · Biometric Authentication</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="kiosk-wrapper">
    <div class="page-content">

      <!-- Header -->
      <header class="kiosk-header">
        <div class="school-logo">🎓</div>
        <div class="school-name">BESTLINK COLLEGE OF THE PHILIPPINES</div>
        <div class="school-subtitle">Student Self-Service Kiosk</div>
      </header>

      <!-- Fingerprint Card -->
      <div class="card" id="fp-card">
        <div class="card-title">Biometric Login</div>
        <div class="card-subtitle">Place your finger on the sensor to begin</div>

        <div class="scan-container">
          <div class="fingerprint-ring" id="fp-container">
            <div class="ring"></div>
            <div class="ring"></div>
            <div class="ring"></div>
            <div class="scan-line"></div>
            <div class="fingerprint-icon" id="fp-icon" title="Click to simulate scan">👆</div>
          </div>

          <div class="scan-status" id="scan-status">Place your finger on the sensor</div>
        </div>

        <!-- Demo Panel -->
        <div class="demo-panel">
          <div class="demo-label">Demo – Select a student to simulate</div>
          <div class="demo-grid" id="demo-grid">
            <!-- Populated by JS -->
          </div>
        </div>
      </div>

      <!-- Face Verification Card (hidden by default) -->
      <div class="card mt-3" id="face-card" style="display:none;">
        <div class="card-title">Face Verification</div>
        <div class="card-subtitle">Look at the camera to verify your identity</div>

        <div class="face-container">
          <div class="camera-preview" id="camera-preview">
            <div class="camera-placeholder" id="camera-placeholder">🎥</div>
            <video id="camera-video" autoplay muted playsinline style="display:none;"></video>
            <div class="face-scan-overlay" id="face-overlay" style="display:none;"></div>
          </div>

          <div class="scan-status" id="face-status">Initializing camera…</div>

          <div class="mt-2" style="display:flex;gap:0.8rem;justify-content:center;">
            <button class="btn btn-ghost" id="btn-skip-face">Skip Verification</button>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Loading Overlay -->
  <div class="loading-overlay" id="loading-overlay">
    <div class="spinner"></div>
  </div>

  <script src="assets/js/biometric.js?v=2"></script>
  <script>
    (function () {
      let currentStudent = null;
      const FACE_ENABLED = true; // Toggle optional face check

      // ── Init biometric scanner ──────────────────────────
      BiometricModule.initFingerprintScanner({
        onSuccess: (student) => {
          currentStudent = student;
          if (FACE_ENABLED) {
            showFaceVerification(student);
          } else {
            proceedToKiosk(student);
          }
        },
        onFail: (err) => {
          console.warn('Fingerprint fail:', err);
        },
      });

      // ── Fingerprint icon click ──────────────────────────
      document.getElementById('fp-icon').addEventListener('click', () => {
        BiometricModule.simulateScan();
      });

      // ── Build demo buttons ──────────────────────────────
      const demoGrid = document.getElementById('demo-grid');
      BiometricModule.getDemoFingerprints().forEach(fp => {
        const btn = document.createElement('button');
        btn.className = 'demo-btn';
        btn.innerHTML = `<div class="demo-name">${fp.label}</div><div class="demo-fp">${fp.fingerprint_id}</div>`;
        btn.addEventListener('click', () => BiometricModule.simulateScan(fp.fingerprint_id));
        demoGrid.appendChild(btn);
      });

      // ── Face verification flow ──────────────────────────
      function showFaceVerification(student) {
        document.getElementById('fp-card').style.display = 'none';
        const faceCard = document.getElementById('face-card');
        faceCard.style.display = 'block';
        faceCard.scrollIntoView({ behavior: 'smooth' });

        const videoEl    = document.getElementById('camera-video');
        const placeholder = document.getElementById('camera-placeholder');
        const overlay    = document.getElementById('face-overlay');
        const faceStatus = document.getElementById('face-status');

        BiometricModule.initFaceVerification({
          onSuccess: () => {
            faceStatus.textContent = 'Identity verified! ✓';
            faceStatus.className   = 'scan-status success';
            videoEl.style.display    = 'none';
            placeholder.style.display = 'flex';
            placeholder.textContent  = '✅';
            overlay.style.display  = 'none';
            setTimeout(() => proceedToKiosk(student), 900);
          },
          onFail: (err) => {
            faceStatus.textContent = 'Face not matched. Proceeding anyway…';
            faceStatus.className   = 'scan-status error';
            setTimeout(() => proceedToKiosk(student), 1500);
          },
          onSkip: () => {
            proceedToKiosk(student);
          },
          videoEl,
          overlayEl: overlay,
        });

        // Show video when camera starts
        videoEl.addEventListener('play', () => {
          placeholder.style.display = 'none';
          videoEl.style.display     = 'block';
          overlay.style.display     = 'block';
          faceStatus.textContent    = 'Detecting face… hold still';
          faceStatus.className      = 'scan-status active';
        }, { once: true });

        // Skip button
        document.getElementById('btn-skip-face').addEventListener('click', () => {
          BiometricModule.stopCamera();
          proceedToKiosk(student);
        });
      }

      function proceedToKiosk(student) {
        BiometricModule.stopCamera();
        document.getElementById('loading-overlay').classList.add('active');
        sessionStorage.setItem('kiosk_student', JSON.stringify(student));
        window.location.href = 'kiosk.php';
      }
    })();
  </script>
</body>
</html>
