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
<title>Progress — SpeakWise</title>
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

  .level-card { padding: 24px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; }
  .level-badge { padding: 8px 20px; border-radius: 999px; background: var(--gradient-main); color: #061018; font-weight: 700; text-transform: capitalize; }
  .streak-mini { display: flex; align-items: center; gap: 8px; color: #fbbf24; font-weight: 700; }

  .stat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; }
  .stat-card { padding: 20px 22px; }
  .stat-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
  .stat-label { font-size: 13px; color: var(--text-secondary); }
  .stat-value { font-family: var(--font-display); font-size: 20px; }
  .bar-track { height: 8px; border-radius: 6px; background: var(--surface); overflow: hidden; }
  .bar-fill { height: 100%; background: var(--gradient-main); border-radius: 6px; transition: width 0.4s ease; }
  .stat-icon { font-size: 20px; }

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
    <h1>Progress</h1>
    <p>Your learning activity across every module.</p>
  </div>

  <div id="content"><div class="loading">Loading progress…</div></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
function bar(icon, label, value, max) {
  const pct = max ? Math.min(100, Math.round((value / max) * 100)) : (value > 0 ? 100 : 0);
  return `
    <div class="stat-card glass-card">
      <div class="stat-top">
        <span class="stat-label"><span class="stat-icon">${icon}</span> ${label}</span>
        <span class="stat-value">${value}${max ? ' / ' + max : ''}</span>
      </div>
      <div class="bar-track"><div class="bar-fill" style="width:${pct}%"></div></div>
    </div>
  `;
}

async function loadProgress() {
  const res = await apiCall('../api/progress.php');
  if (!res.success) { showToast('Failed to load progress.', 'error'); return; }

  const p = res.progress;
  const t = res.totals;

  document.getElementById('content').innerHTML = `
    <div class="level-card glass-card">
      <div>
        <div class="text-muted" style="font-size:13px;">Your Level</div>
        <div class="level-badge" style="margin-top:6px; display:inline-block;">${res.level === 'unassessed' ? 'Not assessed yet' : res.level}</div>
      </div>
      <div class="streak-mini">🔥 ${p.daily_challenge_streak} day streak</div>
    </div>

    <div class="stat-grid">
      ${bar('📖', 'Grammar Lessons', p.grammar_lessons_completed, t.grammar_lessons)}
      ${bar('🔤', 'Vocabulary Words Saved', p.vocabulary_words_learned, t.vocabulary_words)}
      ${bar('📝', 'Quizzes Completed', p.quizzes_completed, null)}
      ${bar('📚', 'Reading Exercises', p.reading_completed, null)}
      ${bar('🎧', 'Listening Exercises', p.listening_completed, null)}
      ${bar('✍️', 'Writing Submissions', p.writing_completed, null)}
      ${bar('🤖', 'AI Conversations', p.ai_conversations_count, null)}
      ${bar('🗣️', 'Speaking Sessions', p.speaking_sessions_count, null)}
    </div>
  `;
}

loadProgress();
</script>
</body>
</html>
