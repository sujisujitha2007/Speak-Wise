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
<title>Daily Conversation — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 720px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header h1 { font-size: 28px; margin-bottom: 6px; }
  .page-header p { color: var(--text-secondary); font-size: 14px; margin-bottom: 22px; }

  .scenario-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 22px; }
  .scenario-chip { padding: 9px 18px; border-radius: 999px; font-size: 13px; cursor: pointer; background: var(--surface); border: 1px solid var(--border-glass); color: var(--text-secondary); }
  .scenario-chip.active { background: var(--gradient-main); color: #061018; font-weight: 600; border-color: transparent; }

  .line-card { padding: 18px 20px; margin-bottom: 12px; }
  .line-ta { font-size: 15px; margin-bottom: 6px; }
  .line-en { color: var(--accent-cyan); font-size: 14px; }
  .speak-btn { background: none; border: none; color: var(--text-muted); font-size: 15px; cursor: pointer; float: right; }
  .line-speaker { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--accent-violet); margin-bottom: 6px; }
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
    <h1>Daily Conversation</h1>
    <p>Practical Tamil → English phrases for real-life situations.</p>
  </div>

  <div class="scenario-tabs" id="scenarioTabs"><div class="loading">Loading…</div></div>
  <div id="lineList"></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let scenarios = [];

async function loadScenarios() {
  const res = await apiCall('../api/daily_conversation.php');
  if (!res.success) { showToast('Failed to load conversations.', 'error'); return; }
  scenarios = res.scenarios;

  document.getElementById('scenarioTabs').innerHTML = scenarios.map((s, i) => `
    <div class="scenario-chip ${i === 0 ? 'active' : ''}" data-index="${i}">${s.scenario}</div>
  `).join('');

  document.querySelectorAll('.scenario-chip').forEach(chip => {
    chip.addEventListener('click', () => {
      document.querySelectorAll('.scenario-chip').forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      renderLines(scenarios[Number(chip.dataset.index)].lines);
    });
  });

  if (scenarios.length) renderLines(scenarios[0].lines);
}

function renderLines(lines) {
  document.getElementById('lineList').innerHTML = lines.map(l => `
    <div class="line-card glass-card">
      <button class="speak-btn" data-text="${l.english_sentence.replace(/"/g, '&quot;')}">🔊</button>
      ${l.speaker ? `<div class="line-speaker">${l.speaker}</div>` : ''}
      <div class="line-ta">${l.tamil_sentence}</div>
      <div class="line-en">${l.english_sentence}</div>
    </div>
  `).join('');

  document.querySelectorAll('.speak-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      if (!window.speechSynthesis) return;
      window.speechSynthesis.cancel();
      const utter = new SpeechSynthesisUtterance(btn.dataset.text);
      utter.lang = 'en-IN';
      window.speechSynthesis.speak(utter);
    });
  });
}

loadScenarios();
</script>
</body>
</html>
