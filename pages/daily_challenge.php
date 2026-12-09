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
<title>Daily Challenge — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 680px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; }
  .page-header h1 { font-size: 28px; }
  .streak-badge {
    display: flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 999px;
    background: rgba(251,191,36,0.12); color: #fbbf24; font-weight: 700; font-size: 14px;
  }

  .item-card { padding: 20px 22px; margin-bottom: 14px; }
  .item-kicker { font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--accent-cyan); font-weight: 700; margin-bottom: 8px; }
  .item-main { font-size: 17px; font-weight: 600; margin-bottom: 4px; }
  .item-sub { font-size: 13.5px; color: var(--accent-violet); margin-bottom: 6px; }
  .item-detail { font-size: 13px; color: var(--text-secondary); line-height: 1.5; }
  .item-link { display: inline-block; margin-top: 10px; font-size: 13px; color: var(--accent-blue); }

  .challenge-text-card { padding: 18px 20px; margin-bottom: 12px; font-size: 14px; line-height: 1.6; }
  .challenge-icon { margin-right: 8px; }

  .complete-row { text-align: center; margin-top: 30px; }
  .completed-msg { text-align: center; color: var(--success); font-weight: 600; margin-top: 30px; }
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
    <h1>Daily Challenge</h1>
    <div class="streak-badge" id="streakBadge">🔥 0 day streak</div>
  </div>

  <div id="challengeArea"><div class="loading">Loading today's challenge…</div></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let challengeCompleted = false;

async function loadChallenge() {
  const res = await apiCall('../api/daily_challenge.php');
  if (!res.success) { showToast('Failed to load challenge.', 'error'); return; }
  render(res.challenge);
}

function render(c) {
  challengeCompleted = c.completed_today;
  document.getElementById('streakBadge').textContent = `🔥 ${c.streak} day streak`;

  let html = '';

  if (c.word_of_day) {
    html += `
      <div class="item-card glass-card">
        <div class="item-kicker">📖 Word of the Day</div>
        <div class="item-main">${c.word_of_day.english_word}</div>
        <div class="item-sub">${c.word_of_day.tamil_word}</div>
        ${c.word_of_day.example_sentence_en ? `<div class="item-detail">"${c.word_of_day.example_sentence_en}"</div>` : ''}
      </div>`;
  }

  if (c.grammar_topic_of_day) {
    html += `
      <div class="item-card glass-card">
        <div class="item-kicker">📘 Grammar of the Day</div>
        <div class="item-main">${c.grammar_topic_of_day.name}</div>
        <div class="item-sub">${c.grammar_topic_of_day.tamil_name || ''}</div>
        <a class="item-link" href="grammar.php">Study this topic →</a>
      </div>`;
  }

  if (c.idiom_of_day) {
    html += `
      <div class="item-card glass-card">
        <div class="item-kicker">💬 Idiom of the Day</div>
        <div class="item-main">${c.idiom_of_day.idiom_text}</div>
        <div class="item-sub">${c.idiom_of_day.tamil_meaning}</div>
        <div class="item-detail">${c.idiom_of_day.explanation}</div>
      </div>`;
  }

  if (c.phrase_of_day) {
    html += `
      <div class="item-card glass-card">
        <div class="item-kicker">💬 Phrase of the Day</div>
        <div class="item-main">${c.phrase_of_day.phrase_text}</div>
        <div class="item-sub">${c.phrase_of_day.tamil_meaning}</div>
        <div class="item-detail">${c.phrase_of_day.explanation}</div>
      </div>`;
  }

  if (c.phrasal_verb_of_day) {
    html += `
      <div class="item-card glass-card">
        <div class="item-kicker">🔁 Phrasal Verb of the Day</div>
        <div class="item-main">${c.phrasal_verb_of_day.phrasal_verb_text}</div>
        <div class="item-sub">${c.phrasal_verb_of_day.tamil_meaning}</div>
        <div class="item-detail">${c.phrasal_verb_of_day.explanation}</div>
      </div>`;
  }

  if (c.quiz_of_day) {
    html += `
      <div class="item-card glass-card">
        <div class="item-kicker">📝 Quiz of the Day</div>
        <div class="item-main">${c.quiz_of_day.title}</div>
        <a class="item-link" href="quizzes.php">Take this quiz →</a>
      </div>`;
  }

  html += `<div class="challenge-text-card glass-card"><span class="challenge-icon">✍️</span>${c.grammar_challenge_text}</div>`;
  html += `<div class="challenge-text-card glass-card"><span class="challenge-icon">🗣️</span>${c.speaking_challenge_text}</div>`;
  html += `<div class="challenge-text-card glass-card"><span class="challenge-icon">💡</span>${c.sentence_challenge_text}</div>`;

  document.getElementById('challengeArea').innerHTML = html;

  const wrap = document.getElementById('challengeArea');
  if (c.completed_today) {
    wrap.insertAdjacentHTML('beforeend', `<div class="completed-msg">✅ You've completed today's challenge. Come back tomorrow!</div>`);
  } else {
    wrap.insertAdjacentHTML('beforeend', `<div class="complete-row"><button class="btn btn-primary" id="completeBtn">Mark Today's Challenge Complete</button></div>`);
    document.getElementById('completeBtn').addEventListener('click', markComplete);
  }
}

async function markComplete() {
  const res = await apiCall('../api/daily_challenge.php', 'POST', {});
  if (!res.success) { showToast(res.message || 'Could not mark complete.', 'error'); return; }
  showToast(`Great job! 🔥 ${res.streak}-day streak`);
  loadChallenge();
}

loadChallenge();
</script>
</body>
</html>
