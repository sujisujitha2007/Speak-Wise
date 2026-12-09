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
<title>Admin Dashboard — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .admin-nav { display: flex; gap: 8px; }
  .admin-nav a { font-size: 13.5px; padding: 8px 16px; border-radius: 10px; background: var(--surface); border: 1px solid var(--border-glass); color: var(--text-secondary); }
  .admin-nav a.active { background: var(--gradient-main); color: #061018; font-weight: 600; border-color: transparent; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 1000px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header h1 { font-size: 28px; margin-bottom: 22px; }

  .stat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px; }
  .stat-card { padding: 22px; }
  .stat-value { font-family: var(--font-display); font-size: 30px; }
  .stat-label { font-size: 13px; color: var(--text-secondary); margin-top: 6px; }
  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise Admin</div>
  <div class="admin-nav">
    <a href="index.php" class="active">Dashboard</a>
    <a href="users.php">Users</a>
    <a href="content.php">Content</a>
    <a href="reading.php">Reading</a>
    <a href="listening.php">Listening</a>
    <a href="quizzes.php">Quizzes</a>
    <a href="picture_description.php">Pictures</a>
    <a href="grammar.php">Grammar</a>
    <a href="settings.php">Settings</a>
    <a href="../dashboard.php" class="back-link">← Exit Admin</a>
  </div>
</div>

<div class="wrap">
  <div class="page-header"><h1>Admin Dashboard</h1></div>
  <div class="stat-grid" id="statGrid"><div class="loading">Loading stats…</div></div>
</div>

<script src="../../assets/js/common.js"></script>
<script>
const labels = {
  total_users: 'Total Users', active_users: 'Active Users', placement_completed: 'Placement Tests Done',
  certificates_issued: 'Certificates Issued', grammar_quiz_attempts: 'Grammar Quiz Attempts',
  quiz_attempts: 'General Quiz Attempts', ai_chat_messages: 'AI Chat Messages',
  writing_submissions: 'Writing Submissions', picture_submissions: 'Picture Descriptions Submitted',
  new_users_last_7_days: 'New Users (7 days)',
};

async function loadStats() {
  const res = await apiCall('../../api/admin/stats.php');
  if (!res.success) { showToast(res.message || 'Failed to load stats.', 'error'); return; }

  document.getElementById('statGrid').innerHTML = Object.entries(res.stats).map(([key, val]) => `
    <div class="stat-card glass-card">
      <div class="stat-value gradient-text">${val}</div>
      <div class="stat-label">${labels[key] || key}</div>
    </div>
  `).join('');
}

loadStats();
</script>
</body>
</html>
