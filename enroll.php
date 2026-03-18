<?php
// enroll.php  –  Student fingerprint enrollment
// Use this page to register a student's fingerprint into the database.
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
  <title>Fingerprint Enrollment · Kiosk Admin</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .enroll-steps {
      display: flex;
      gap: 0.6rem;
      margin-bottom: 2rem;
    }
    .enroll-step {
      flex: 1;
      padding: 0.7rem 0.5rem;
      border-radius: var(--radius-md);
      border: 1px solid var(--clr-border);
      text-align: center;
      font-size: 0.75rem;
      color: var(--clr-muted);
      transition: var(--transition);
    }
    .enroll-step.active  { border-color: var(--clr-accent);  color: var(--clr-text); background: rgba(59,130,246,0.08); }
    .enroll-step.done    { border-color: var(--clr-success); color: var(--clr-success); background: rgba(16,185,129,0.07); }
    .step-num { display: block; font-family: var(--font-display); font-size: 1.1rem; font-weight: 800; margin-bottom: 0.2rem; }
    .field-group { margin-bottom: 1.2rem; }
    .field-label { display: block; font-size: 0.8rem; font-weight: 500; color: var(--clr-muted); margin-bottom: 0.45rem; }
    .field-input, .field-select {
      width: 100%; padding: 0.75rem 1rem;
      background: var(--clr-surface); border: 1px solid var(--clr-border);
      border-radius: var(--radius-md); color: var(--clr-text);
      font-family: var(--font-body); font-size: 0.9rem; outline: none; transition: var(--transition);
    }
    .field-input:focus, .field-select:focus { border-color: var(--clr-accent); box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }
    .field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .fp-preview {
      background: var(--clr-surface); border: 1px solid var(--clr-border);
      border-radius: var(--radius-lg); padding: 1.2rem; margin: 1rem 0; display: none;
    }
    .fp-preview.visible { display: block; }
    .fp-id-code {
      font-family: monospace; font-size: 0.85rem;
      background: var(--clr-bg); padding: 0.5rem 0.8rem;
      border-radius: var(--radius-sm); color: var(--clr-accent2); word-break: break-all; margin-top: 0.5rem;
    }
    .service-status-bar {
      display: flex; align-items: center; gap: 0.6rem;
      padding: 0.6rem 1rem; border-radius: var(--radius-md);
      border: 1px solid var(--clr-border); font-size: 0.8rem;
      margin-bottom: 1.5rem; background: var(--clr-surface);
    }
    .back-link {
      display: inline-flex; align-items: center; gap: 0.4rem;
      font-size: 0.83rem; color: var(--clr-muted); text-decoration: none;
      margin-bottom: 1.5rem; transition: var(--transition);
    }
    .back-link:hover { color: var(--clr-text); }
    .success-icon { font-size: 3.5rem; margin-bottom: 1rem; text-align: center; }
  </style>
</head>
<body>
<div class="kiosk-wrapper" style="justify-content:flex-start;padding-top:2rem;">
  <div class="page-content" style="max-width:560px;">

    <a href="admin.php" class="back-link">← Back to Dashboard</a>

    <header class="kiosk-header" style="margin-bottom:1.5rem;">
      <div class="school-logo" style="width:56px;height:56px;font-size:1.5rem;animation:none;">🖐️</div>
      <div class="school-name" style="font-size:1.5rem;">Fingerprint Enrollment</div>
      <div class="school-subtitle">Register a student's fingerprint into the system</div>
    </header>

    <!-- ZKTeco Service Status -->
    <div class="service-status-bar">
      <span id="service-dot">⏳</span>
      <span id="service-status-text">Checking ZKTeco sensor…</span>
    </div>

    <!-- Steps indicator -->
    <div class="enroll-steps">
      <div class="enroll-step active" id="step-1"><span class="step-num">1</span>Student Info</div>
      <div class="enroll-step"        id="step-2"><span class="step-num">2</span>Scan Finger</div>
      <div class="enroll-step"        id="step-3"><span class="step-num">3</span>Done</div>
    </div>

    <div class="card">

      <!-- STEP 1: Student Info -->
      <div id="panel-1">
        <div class="card-title">Student Information</div>
        <div class="card-subtitle">Fill in the student details before scanning</div>

        <div class="field-group">
          <label class="field-label" for="student_id">Student ID *</label>
          <input class="field-input" id="student_id" type="text" placeholder="e.g. 2024-0011" maxlength="20">
        </div>
        <div class="field-group">
          <label class="field-label" for="student_name">Full Name *</label>
          <input class="field-input" id="student_name" type="text" placeholder="e.g. Juan dela Cruz" maxlength="150">
        </div>
        <div class="field-row">
          <div class="field-group">
            <label class="field-label" for="student_course">Course *</label>
            <input class="field-input" id="student_course" type="text" placeholder="e.g. BS Computer Science" maxlength="100">
          </div>
          <div class="field-group">
            <label class="field-label" for="student_year">Year Level *</label>
            <select class="field-select" id="student_year">
              <option value="1">1st Year</option>
              <option value="2">2nd Year</option>
              <option value="3">3rd Year</option>
              <option value="4">4th Year</option>
              <option value="5">5th Year</option>
            </select>
          </div>
        </div>
        <div class="field-group">
          <label class="field-label" for="student_email">Email (optional)</label>
          <input class="field-input" id="student_email" type="email" placeholder="student@school.edu" maxlength="150">
        </div>
        <button class="btn btn-primary btn-block" id="btn-next-step1">Continue to Fingerprint Scan →</button>
      </div>

      <!-- STEP 2: Fingerprint Scan -->
      <div id="panel-2" style="display:none;">
        <div class="card-title">Scan Fingerprint</div>
        <div class="card-subtitle">Ask the student to place their index finger on the ZKTeco sensor</div>

        <div class="scan-container">
          <div class="fingerprint-ring" id="fp-container">
            <div class="ring"></div>
            <div class="ring"></div>
            <div class="ring"></div>
            <div class="scan-line"></div>
            <div class="fingerprint-icon" id="fp-icon">👆</div>
          </div>
          <div class="scan-status" id="scan-status">Press the button below to begin scanning</div>
        </div>

        <div class="fp-preview" id="fp-preview">
          <div style="font-size:0.8rem;color:var(--clr-muted);margin-bottom:0.4rem;">✅ Fingerprint Captured — ID assigned:</div>
          <div class="fp-id-code" id="fp-id-display">—</div>
        </div>

        <div style="display:flex;gap:0.8rem;flex-direction:column;margin-top:1.5rem;">
          <button class="btn btn-primary btn-block" id="btn-scan">🖐️ Scan Fingerprint Now</button>
          <button class="btn btn-ghost btn-block"   id="btn-rescan"     style="display:none;">↻ Rescan</button>
          <button class="btn btn-success btn-block" id="btn-save-enroll" style="display:none;">💾 Save Enrollment</button>
          <button class="btn btn-ghost btn-block"   id="btn-back-step1">← Back</button>
        </div>
      </div>

      <!-- STEP 3: Success -->
      <div id="panel-3" style="display:none;">
        <div class="success-icon">✅</div>
        <div class="card-title" style="text-align:center;margin-bottom:0.4rem;">Enrollment Complete!</div>
        <p class="card-subtitle" style="text-align:center;">The student's fingerprint is saved. They can now use the kiosk.</p>

        <div class="confirm-details" id="enroll-summary"></div>

        <div style="display:flex;gap:0.8rem;flex-direction:column;margin-top:1.5rem;">
          <button class="btn btn-primary btn-block" id="btn-enroll-another">+ Enroll Another Student</button>
          <a href="admin.php" class="btn btn-ghost btn-block">← Back to Dashboard</a>
        </div>
      </div>

    </div><!-- /card -->
  </div>
</div>

<div class="loading-overlay" id="loading-overlay"><div class="spinner"></div></div>
<div class="toast-container" id="toast-container"></div>

<script src="assets/js/biometric.js?v=2"></script>
<script>
(function () {
  let _capturedFP  = null;
  let _studentData = {};

  // Check sensor on load
  BiometricModule.checkService().then(ok => {
    document.getElementById('service-dot').textContent        = ok ? '🟢' : '🔴';
    document.getElementById('service-status-text').textContent = ok
      ? 'ZKTeco sensor detected and ready'
      : 'Sensor NOT detected — ensure ZKFinger Middleware (port 5000) is running';
    document.getElementById('service-status-text').style.color = ok
      ? 'var(--clr-success)' : 'var(--clr-danger)';
  });

  // Step 1 → Step 2
  document.getElementById('btn-next-step1').addEventListener('click', () => {
    const sid    = document.getElementById('student_id').value.trim();
    const sname  = document.getElementById('student_name').value.trim();
    const course = document.getElementById('student_course').value.trim();
    if (!sid || !sname || !course) { toast('Please fill in all required fields.', 'error'); return; }
    _studentData = {
      student_id: sid, name: sname, course,
      year_level: document.getElementById('student_year').value,
      email: document.getElementById('student_email').value.trim(),
    };
    goToStep(2);
  });

  // Scan button
  document.getElementById('btn-scan').addEventListener('click', startScan);
  document.getElementById('btn-rescan').addEventListener('click', () => {
    _capturedFP = null;
    document.getElementById('fp-preview').classList.remove('visible');
    document.getElementById('btn-rescan').style.display      = 'none';
    document.getElementById('btn-save-enroll').style.display = 'none';
    document.getElementById('btn-scan').style.display        = 'inline-flex';
    startScan();
  });

  function startScan() {
    document.getElementById('btn-scan').style.display = 'none';
    BiometricModule.enrollScan(
      (result) => {
        _capturedFP = result;
        document.getElementById('fp-id-display').textContent = result.fingerprint_id;
        document.getElementById('fp-preview').classList.add('visible');
        document.getElementById('btn-rescan').style.display      = 'inline-flex';
        document.getElementById('btn-save-enroll').style.display = 'inline-flex';
      },
      (err) => {
        toast(err, 'error');
        document.getElementById('btn-scan').style.display = 'inline-flex';
      }
    );
  }

  document.getElementById('btn-back-step1').addEventListener('click', () => goToStep(1));

  // Save enrollment
  document.getElementById('btn-save-enroll').addEventListener('click', () => {
    if (!_capturedFP) { toast('Please scan a fingerprint first.', 'error'); return; }
    showLoading(true);
    fetch('api/enroll_student.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ..._studentData, ..._capturedFP }),
    })
      .then(r => r.json())
      .then(data => {
        showLoading(false);
        if (data.success) { renderSummary(); goToStep(3); }
        else toast(data.error || 'Enrollment failed.', 'error');
      })
      .catch(() => { showLoading(false); toast('Network error.', 'error'); });
  });

  // Enroll another
  document.getElementById('btn-enroll-another').addEventListener('click', () => {
    _capturedFP = null; _studentData = {};
    ['student_id','student_name','student_course','student_email'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('student_year').value = '1';
    document.getElementById('fp-preview').classList.remove('visible');
    document.getElementById('btn-rescan').style.display      = 'none';
    document.getElementById('btn-save-enroll').style.display = 'none';
    document.getElementById('btn-scan').style.display        = 'inline-flex';
    goToStep(1);
  });

  function goToStep(n) {
    [1,2,3].forEach(i => {
      document.getElementById(`panel-${i}`).style.display = i === n ? 'block' : 'none';
      const s = document.getElementById(`step-${i}`);
      s.classList.toggle('active', i === n);
      s.classList.toggle('done',   i < n);
    });
  }

  function renderSummary() {
    const s = _studentData;
    document.getElementById('enroll-summary').innerHTML = `
      <div class="confirm-row"><span class="confirm-label">Student ID</span><span class="confirm-value">${esc(s.student_id)}</span></div>
      <div class="confirm-row"><span class="confirm-label">Name</span><span class="confirm-value">${esc(s.name)}</span></div>
      <div class="confirm-row"><span class="confirm-label">Course</span><span class="confirm-value">${esc(s.course)} · Year ${esc(s.year_level)}</span></div>
      <div class="confirm-row"><span class="confirm-label">Fingerprint ID</span>
        <span class="confirm-value" style="font-family:monospace;font-size:0.72rem;color:var(--clr-accent2)">${esc(_capturedFP.fingerprint_id)}</span>
      </div>`;
  }

  function esc(v) { return String(v??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
  function showLoading(v) { document.getElementById('loading-overlay').classList.toggle('active', v); }
  function toast(msg, type) {
    const c = document.getElementById('toast-container');
    const icons = { success:'✅', error:'❌', info:'ℹ️' };
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.innerHTML = `<span class="toast-icon">${icons[type]||'ℹ️'}</span><span class="toast-msg">${msg}</span>`;
    c.appendChild(t);
    setTimeout(() => { t.classList.add('removing'); setTimeout(() => t.remove(), 300); }, 4000);
  }
})();
</script>
</body>
</html>
