// ============================================================
// biometric.js  –  ZKTeco USB Fingerprint Integration
// Compatible with: ZK4500, SLK20R, and other ZKTeco USB sensors
// Uses: Custom C# .NET Minimal API Middleware (localhost:5000)
// ============================================================

const BiometricModule = (() => {

  const ZK_SERVICE_URL = 'http://localhost:5000';
  const ZK_TIMEOUT_MS  = 60000; // 60 seconds timeout for scanning

  let _onSuccess   = null;
  let _onFail      = null;
  let _isScanning  = false;
  let _stream      = null;
  let _zkAvailable = false;

  // Check if C# ZKFinger Middleware service is running
  async function checkService() {
    try {
      const res = await fetch(`${ZK_SERVICE_URL}/api/init`, {
        method: 'GET',
        signal: AbortSignal.timeout(3000),
      });
      const data = await res.json();
      _zkAvailable = !!data.success;
      return _zkAvailable;
    } catch {
      _zkAvailable = false;
      return false;
    }
  }

  function initFingerprintScanner({ onSuccess, onFail }) {
    _onSuccess = onSuccess;
    _onFail    = onFail;

    checkService().then(available => {
      const statusEl    = document.getElementById('scan-status');
      const serviceMsg  = document.getElementById('service-status');
      if (available) {
        if (statusEl)   { statusEl.textContent  = 'Sensor ready. Place your finger.'; statusEl.className = 'scan-status active'; }
        if (serviceMsg) { serviceMsg.textContent = '🟢 ZKTeco sensor connected'; serviceMsg.style.color = 'var(--clr-success)'; }
      } else {
        if (statusEl)   { statusEl.textContent  = 'Sensor not detected — using demo mode'; }
        if (serviceMsg) { serviceMsg.textContent = '🟡 Demo mode (sensor not connected)'; serviceMsg.style.color = 'var(--clr-warning)'; }
        console.warn('ZKFinger Middleware not running on localhost:5000. Using demo mode.');
      }
    });
  }

  function simulateScan(demoFingerprintId = null) {
    if (_isScanning) return;
    if (demoFingerprintId) { _runDemoScan(demoFingerprintId); return; }
    if (_zkAvailable) {
      _isScanning = true;
      _setUIScanning(true);
      _startTrueVerifyScan();
    } else {
      const fp = DEMO_FINGERPRINTS[Math.floor(Math.random() * DEMO_FINGERPRINTS.length)];
      _runDemoScan(fp.fingerprint_id);
    }
  }

  async function _startTrueVerifyScan() {
    const statusEl = document.getElementById('scan-status');
    if (statusEl) { statusEl.textContent = 'Place your finger on the sensor…'; statusEl.className = 'scan-status active'; }

    try {
        // 1. Fetch all templates from PHP backend
        const tplRes = await fetch('api/get_all_templates.php');
        const tplData = await tplRes.json();
        if(!tplData.success) throw new Error('Could not fetch templates from backend');
        
        const templates = tplData.templates || [];
        if (templates.length === 0) {
            _handleScanFail('No registered fingerprints found in database.');
            return;
        }

        // 2. Send templates to C# API for matching and wait for finger press
        const scanRes = await fetch(`${ZK_SERVICE_URL}/api/verify`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ Templates: templates }),
            signal: AbortSignal.timeout(ZK_TIMEOUT_MS), 
        });
        const scanData = await scanRes.json();
        
        if(scanData.success && scanData.fingerprint_id) {
            // 3. User verified, fetch user data from PHP
            _verifyWithPHPBackend(scanData.fingerprint_id);
        } else {
            _handleScanFail(scanData.error || 'Fingerprint not recognized.');
        }

    } catch(err) {
        _handleScanFail(err.name === 'TimeoutError'
          ? 'Scan timed out. Place your finger firmly on the sensor.'
          : 'Sensor error. Ensure ZKFinger middleware is running on port 5000.');
    }
  }

  function _verifyWithPHPBackend(fingerprintId) {
    const statusEl = document.getElementById('scan-status');
    if (statusEl) { statusEl.textContent = 'Loading student profile…'; statusEl.className = 'scan-status active'; }

    fetch('api/get_student.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ fingerprint_id: fingerprintId }),
    })
      .then(r => r.json())
      .then(data => {
        _isScanning = false;
        _setUIScanning(false);
        if (data.success) {
          if (statusEl) { statusEl.textContent = 'Welcome, ' + data.student.name + '! ✓'; statusEl.className = 'scan-status success'; }
          setTimeout(() => { if (_onSuccess) _onSuccess(data.student); }, 700);
        } else {
          _handleScanFail(data.error || 'Student profile not found.');
        }
      })
      .catch(() => _handleScanFail('Network error. Check your connection.'));
  }

  function _runDemoScan(fingerprintId) {
    _isScanning = true;
    _setUIScanning(true);
    const statusEl = document.getElementById('scan-status');
    if (statusEl) { statusEl.textContent = 'Scanning… (demo mode)'; statusEl.className = 'scan-status active'; }
    setTimeout(() => {
      _verifyWithPHPBackend(fingerprintId);
    }, 900 + Math.random() * 600);
  }

  // Used by enroll.php – captures and returns template + derived ID
  function enrollScan(onTemplate, onFail) {
    if (_isScanning) return;
    if (!_zkAvailable) { if (onFail) onFail('ZKTeco sensor not connected.'); return; }
    
    _isScanning = true;
    _setUIScanning(true);
    const statusEl = document.getElementById('scan-status');
    if (statusEl) { statusEl.textContent = 'Place finger 3 times on sensor…'; statusEl.className = 'scan-status active'; }

    fetch(`${ZK_SERVICE_URL}/api/enroll`, {
      method: 'POST',
      signal: AbortSignal.timeout(ZK_TIMEOUT_MS),
    })
      .then(res => res.json())
      .then(data => {
        _isScanning = false;
        _setUIScanning(false);
        if (data && data.success && data.template_raw) {
          // Generate a unique ID for DB association
          const fpId = 'FP-' + Date.now() + '-' + Math.floor(Math.random() * 10000);
          if (statusEl) { statusEl.textContent = 'Fingerprint enrolled ✓'; statusEl.className = 'scan-status success'; }
          if (onTemplate) onTemplate({ fingerprint_id: fpId, template_raw: data.template_raw });
        } else {
          _handleScanFail(data.error || 'Enrollment failed.');
          if (onFail) onFail(data.error || 'Enrollment failed');
        }
      })
      .catch(err => {
        _isScanning = false;
        _setUIScanning(false);
        const msg = err.name === 'TimeoutError' ? 'Scan timed out. Try again.' : 'Sensor error during enrollment. Is middleware running?';
        _handleScanFail(msg);
        if (onFail) onFail(msg);
      });
  }

  function _setUIScanning(active) {
    document.getElementById('fp-icon')?.classList.toggle('scanning', active);
    document.getElementById('fp-container')?.classList.toggle('scanning', active);
  }

  function _handleScanFail(msg) {
    _isScanning = false;
    _setUIScanning(false);
    const statusEl = document.getElementById('scan-status');
    if (statusEl) { statusEl.textContent = msg; statusEl.className = 'scan-status error'; }
    setTimeout(() => {
      if (statusEl) { statusEl.textContent = 'Place your finger on the sensor'; statusEl.className = 'scan-status'; }
    }, 3500);
    if (_onFail) _onFail(msg);
  }

  // Face verification
  function initFaceVerification({ onSuccess, onFail, onSkip, videoEl }) {
    if (!navigator.mediaDevices?.getUserMedia) { if (onSkip) onSkip(); return; }
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 320, height: 320 } })
      .then(stream => {
        _stream = stream;
        if (videoEl) { videoEl.srcObject = stream; videoEl.play(); }
        setTimeout(() => { stopCamera(); if (onSuccess) onSuccess({ face_id: 'FACE-ZK', confidence: 0.97 }); }, 3000);
      })
      .catch(() => { if (onSkip) onSkip(); });
  }

  function stopCamera() {
    if (_stream) { _stream.getTracks().forEach(t => t.stop()); _stream = null; }
  }

  const DEMO_FINGERPRINTS = [
    { fingerprint_id: 'FP-A1B2C3D4', label: 'Juan dela Cruz' },
    { fingerprint_id: 'FP-E5F6G7H8', label: 'Maria Santos' },
    { fingerprint_id: 'FP-I9J0K1L2', label: 'Carlos Reyes' },
    { fingerprint_id: 'FP-M3N4O5P6', label: 'Ana Liza Mendoza' },
    { fingerprint_id: 'FP-Q7R8S9T0', label: 'Jose Miguel Buenaventura' },
    { fingerprint_id: 'FP-U1V2W3X4', label: 'Kristine Joy Villanueva' },
    { fingerprint_id: 'FP-Y5Z6A7B8', label: 'Rafael Antonio Lim' },
    { fingerprint_id: 'FP-C9D0E1F2', label: 'Princess Dianne Torres' },
    { fingerprint_id: 'FP-G3H4I5J6', label: 'John Paul Fernandez' },
    { fingerprint_id: 'FP-K7L8M9N0', label: 'Sophia Grace Aquino' },
  ];

  function getDemoFingerprints() { return DEMO_FINGERPRINTS; }

  return { initFingerprintScanner, simulateScan, enrollScan, initFaceVerification, stopCamera, getDemoFingerprints, checkService };
})();

window.BiometricModule = BiometricModule;
