<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
requireAdmin(false);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('sw_theme') || 'dark');</script>
<title>Admin — Settings — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .admin-nav { display: flex; gap: 8px; flex-wrap: wrap; }
  .admin-nav a { font-size: 13.5px; padding: 8px 16px; border-radius: 10px; background: var(--surface); border: 1px solid var(--border-glass); color: var(--text-secondary); }
  .admin-nav a.active { background: var(--gradient-main); color: #061018; font-weight: 600; border-color: transparent; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 720px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header h1 { font-size: 28px; margin-bottom: 6px; }
  .page-header p { color: var(--text-secondary); font-size: 14px; margin-bottom: 22px; }

  .settings-card { padding: 26px; margin-bottom: 20px; }
  .settings-card h2 { font-size: 17px; margin-bottom: 4px; }
  .settings-card .sub { color: var(--text-secondary); font-size: 13px; margin-bottom: 18px; }

  .test-row { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
  .btn-test {
    padding: 11px 22px; border-radius: 12px; border: none; background: var(--gradient-main);
    color: #061018; font-weight: 600; font-size: 14px; cursor: pointer;
  }
  .btn-test:disabled { opacity: 0.6; cursor: default; }

  .result-box {
    margin-top: 18px; padding: 16px 18px; border-radius: var(--radius-sm);
    background: var(--surface); border: 1px solid var(--border-glass); font-size: 13.5px; display: none;
  }
  .result-box.show { display: block; }
  .result-box.ok { border-color: rgba(74,222,128,0.4); }
  .result-box.fail { border-color: rgba(248,113,113,0.4); }
  .result-title { font-weight: 700; font-size: 15px; margin-bottom: 6px; }
  .result-title.ok { color: var(--success); }
  .result-title.fail { color: var(--error); }
  .result-hint { color: var(--text-secondary); margin-top: 6px; }
  .diag-list { margin-top: 12px; border-top: 1px solid var(--border-glass); padding-top: 12px; }
  .diag-row { display: flex; justify-content: space-between; padding: 4px 0; font-size: 12.5px; }
  .diag-key { color: var(--text-muted); }
  .diag-val { color: var(--text-primary); font-weight: 500; }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise Admin</div>
  <div class="admin-nav">
    <a href="index.php">Dashboard</a>
    <a href="users.php">Users</a>
    <a href="content.php">Content</a>
    <a href="reading.php">Reading</a>
    <a href="listening.php">Listening</a>
    <a href="quizzes.php">Quizzes</a>
    <a href="picture_description.php">Pictures</a>
    <a href="grammar.php">Grammar</a>
    <a href="settings.php" class="active">Settings</a>
    <a href="../dashboard.php" class="back-link">← Exit Admin</a>
  </div>
</div>

<div class="wrap">
  <div class="page-header">
    <h1>Settings</h1>
    <p>Server-side configuration checks for admins. Nothing here is visible to students.</p>
  </div>

  <div class="settings-card glass-card">
    <h2>AI / API Settings</h2>
    <div class="sub">Checks that the configured Gemini API key works, using the exact same connection AI Chat/Speaking, Writing's grammar correction, and Picture Description use.</div>

    <div class="test-row">
      <button class="btn-test" id="testGeminiBtn">Test Gemini Connection</button>
      <span id="testingLabel" style="font-size:13px; color:var(--text-muted); display:none;">Testing…</span>
    </div>

    <div class="result-box" id="resultBox">
      <div class="result-title" id="resultTitle"></div>
      <div id="resultMessage"></div>
      <div class="result-hint" id="resultHint" style="display:none;"></div>
      <div class="diag-list" id="diagList"></div>
    </div>
  </div>
</div>

<script src="../../assets/js/common.js"></script>
<script>
const testBtn      = document.getElementById('testGeminiBtn');
const testingLabel = document.getElementById('testingLabel');
const resultBox    = document.getElementById('resultBox');
const resultTitle  = document.getElementById('resultTitle');
const resultMsg    = document.getElementById('resultMessage');
const resultHint   = document.getElementById('resultHint');
const diagList     = document.getElementById('diagList');

const diagLabels = {
  model: 'Model',
  key_configured: 'Key configured',
  key_format: 'Key format',
  http_code: 'HTTP status',
  error_code: 'Error code',
};

function renderDiagnostics(diag) {
  if (!diag) { diagList.innerHTML = ''; return; }
  diagList.innerHTML = Object.entries(diag).map(([key, val]) => `
    <div class="diag-row">
      <span class="diag-key">${diagLabels[key] || key}</span>
      <span class="diag-val">${val === null || val === undefined ? '—' : val}</span>
    </div>
  `).join('');
}

testBtn.addEventListener('click', async () => {
  testBtn.disabled = true;
  testingLabel.style.display = 'inline';
  resultBox.className = 'result-box';

  try {
    const res = await apiCall('../../api/admin/settings.php?action=test_gemini');

    resultBox.classList.add('show', res.success ? 'ok' : 'fail');
    resultTitle.className = 'result-title ' + (res.success ? 'ok' : 'fail');
    resultTitle.textContent = res.success ? '✅ Gemini connection successful' : '❌ Gemini connection failed';
    resultMsg.textContent = res.message || '';

    if (!res.success && res.hint) {
      resultHint.style.display = 'block';
      resultHint.textContent = res.hint;
    } else {
      resultHint.style.display = 'none';
    }

    renderDiagnostics(res.diagnostics);
  } catch (err) {
    resultBox.classList.add('show', 'fail');
    resultTitle.className = 'result-title fail';
    resultTitle.textContent = '❌ Gemini connection failed';
    resultMsg.textContent = 'Could not reach the test endpoint. Please try again.';
    resultHint.style.display = 'none';
    renderDiagnostics(null);
  } finally {
    testBtn.disabled = false;
    testingLabel.style.display = 'none';
  }
});
</script>
</body>
</html>
