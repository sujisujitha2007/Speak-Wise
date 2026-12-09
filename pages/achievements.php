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
<title>Achievements — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 780px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header h1 { font-size: 28px; margin-bottom: 6px; }
  .page-header p { color: var(--text-secondary); font-size: 14px; margin-bottom: 24px; }

  .badge-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 16px; }
  .badge-card { padding: 22px; text-align: center; opacity: 0.4; }
  .badge-card.earned { opacity: 1; }
  .badge-icon {
    width: 54px; height: 54px; margin: 0 auto 12px; border-radius: 50%;
    background: var(--surface); display: flex; align-items: center; justify-content: center; font-size: 24px;
  }
  .badge-card.earned .badge-icon { background: var(--gradient-main); box-shadow: 0 8px 20px rgba(79,105,251,0.35); }
  .badge-title { font-weight: 600; font-size: 14px; margin-bottom: 4px; }
  .badge-desc { font-size: 12px; color: var(--text-muted); line-height: 1.4; }
  .badge-date { font-size: 11px; color: var(--accent-cyan); margin-top: 8px; }
  .lock-tag { font-size: 10.5px; color: var(--text-muted); margin-top: 8px; }

  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="dashboard.php" class="back-link">← Dashboard</a>
</div>

<div class="wrap">
  <div class="page-header">
    <h1>Achievements</h1>
    <p id="progressSummary">Earn badges as you practice.</p>
  </div>

  <div class="badge-grid" id="badgeGrid"><div class="loading">Loading achievements…</div></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
async function loadAchievements() {
  const res = await apiCall('../api/achievements.php');
  if (!res.success) { showToast('Failed to load achievements.', 'error'); return; }

  const earnedCount = res.achievements.filter(a => a.earned).length;
  document.getElementById('progressSummary').textContent = `${earnedCount} of ${res.achievements.length} badges earned.`;

  document.getElementById('badgeGrid').innerHTML = res.achievements.map(a => `
    <div class="badge-card glass-card ${a.earned ? 'earned' : ''}">
      <div class="badge-icon">${a.earned ? '🏆' : '🔒'}</div>
      <div class="badge-title">${a.title}</div>
      <div class="badge-desc">${a.description}</div>
      ${a.earned
        ? `<div class="badge-date">Earned ${new Date(a.earned_at.replace(' ', 'T')).toLocaleDateString()}</div>`
        : `<div class="lock-tag">Not yet unlocked</div>`}
    </div>
  `).join('');

  if (res.newly_earned && res.newly_earned.length) {
    showToast(`🎉 New achievement${res.newly_earned.length > 1 ? 's' : ''} unlocked!`);
  }
}

loadAchievements();
</script>
</body>
</html>
