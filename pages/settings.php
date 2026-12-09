<?php
require_once __DIR__ . '/../config/app.php';
startSecureSession();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('sw_theme') || 'dark');</script>
<title>Settings — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 520px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header h1 { font-size: 28px; margin-bottom: 22px; }

  .settings-section { padding: 22px 24px; margin-bottom: 16px; }
  .settings-section h3 { font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--accent-cyan); margin-bottom: 16px; }

  .theme-row { display: flex; gap: 12px; }
  .theme-option {
    flex: 1; text-align: center; padding: 18px; border-radius: var(--radius-sm);
    background: var(--surface); border: 1px solid var(--border-glass); cursor: pointer;
  }
  .theme-option.active { border-color: var(--accent-blue); background: rgba(79,105,251,0.12); }
  .theme-icon { font-size: 22px; margin-bottom: 8px; }

  .toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--border-glass); }
  .toggle-row:last-child { border-bottom: none; }
  .toggle-label { font-size: 14px; }
  .switch { position: relative; width: 40px; height: 22px; }
  .switch input { opacity: 0; width: 0; height: 0; }
  .slider { position: absolute; inset: 0; background: var(--surface); border: 1px solid var(--border-glass); border-radius: 999px; cursor: pointer; transition: 0.15s; }
  .slider::before { content: ""; position: absolute; width: 16px; height: 16px; left: 2px; top: 2px; background: var(--text-muted); border-radius: 50%; transition: 0.15s; }
  .switch input:checked + .slider { background: rgba(79,105,251,0.3); border-color: var(--accent-blue); }
  .switch input:checked + .slider::before { transform: translateX(17px); background: var(--accent-blue); }

  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="dashboard.php" class="back-link">← Dashboard</a>
</div>

<div class="wrap">
  <div class="page-header"><h1>Settings</h1></div>
  <div id="content"><div class="loading">Loading settings…</div></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
const notifLabels = {
  daily_challenge: 'Daily Challenge reminders',
  learning_reminder: 'Learning reminders',
  achievement: 'Achievement unlocked',
  quiz_result: 'Quiz results',
  certificate: 'Certificate available',
};

async function loadSettings() {
  const res = await apiCall('../api/settings.php');
  if (!res.success) { showToast('Failed to load settings.', 'error'); return; }

  // Server is the source of truth — keep this device's stored theme in sync with it
  if (localStorage.getItem('sw_theme') !== res.theme) {
    localStorage.setItem('sw_theme', res.theme);
    document.documentElement.setAttribute('data-theme', res.theme);
  }

  document.getElementById('content').innerHTML = `
    <div class="settings-section glass-card">
      <h3>Theme</h3>
      <div class="theme-row">
        <div class="theme-option ${res.theme === 'dark' ? 'active' : ''}" data-theme="dark">
          <div class="theme-icon">🌙</div>Dark Mode
        </div>
        <div class="theme-option ${res.theme === 'light' ? 'active' : ''}" data-theme="light">
          <div class="theme-icon">☀️</div>Light Mode
        </div>
      </div>
    </div>

    <div class="settings-section glass-card">
      <h3>Notifications</h3>
      ${Object.entries(notifLabels).map(([key, label]) => `
        <div class="toggle-row">
          <span class="toggle-label">${label}</span>
          <label class="switch">
            <input type="checkbox" data-pref="${key}" ${res.notification_preferences[key] ? 'checked' : ''}>
            <span class="slider"></span>
          </label>
        </div>
      `).join('')}
    </div>
  `;

  document.querySelectorAll('.theme-option').forEach(opt => {
    opt.addEventListener('click', async () => {
      document.querySelectorAll('.theme-option').forEach(o => o.classList.remove('active'));
      opt.classList.add('active');

      const theme = opt.dataset.theme;
      document.documentElement.setAttribute('data-theme', theme);
      localStorage.setItem('sw_theme', theme);

      await apiCall('../api/settings.php', 'POST', { theme });
      showToast('Theme updated.');
    });
  });

  document.querySelectorAll('[data-pref]').forEach(toggle => {
    toggle.addEventListener('change', async () => {
      const prefs = {};
      document.querySelectorAll('[data-pref]').forEach(t => { prefs[t.dataset.pref] = t.checked; });
      await apiCall('../api/settings.php', 'POST', { notification_preferences: prefs });
    });
  });
}

loadSettings();
</script>
</body>
</html>
