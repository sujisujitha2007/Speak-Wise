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
<title>Placement Assessment — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .pa-wrap { max-width: 720px; margin: 0 auto; padding: 48px 24px 80px; }
  .pa-header { text-align: center; margin-bottom: 32px; }
  .pa-header h1 { font-size: 30px; margin-bottom: 8px; }
  .pa-header p { color: var(--text-secondary); font-size: 14px; }
  .progress-bar { height: 6px; border-radius: 6px; background: var(--surface); overflow: hidden; margin-bottom: 32px; }
  .progress-fill { height: 100%; background: var(--gradient-main); transition: width 0.3s ease; width: 0%; }
  .q-card { padding: 32px; margin-bottom: 20px; }
  .q-tag { font-size: 12px; color: var(--accent-cyan); font-weight: 600; margin-bottom: 10px; }
  .q-text { font-size: 18px; margin-bottom: 20px; line-height: 1.5; }
  .option {
    display: block; width: 100%; text-align: left;
    padding: 14px 18px; margin-bottom: 10px;
    background: var(--surface); border: 1px solid var(--border-glass);
    border-radius: var(--radius-sm); color: var(--text-primary); font-size: 15px;
    transition: border-color 0.15s ease, background 0.15s ease;
  }
  .option:hover { background: var(--surface-hover); }
  .option.selected { border-color: var(--accent-blue); background: rgba(79,156,255,0.12); }
  .nav-row { display: flex; justify-content: space-between; margin-top: 24px; }
  .result-card { padding: 40px; text-align: center; }
  .result-score { font-size: 48px; font-family: var(--font-display); margin: 12px 0; }
  .level-badge {
    display: inline-block; padding: 8px 20px; border-radius: 999px;
    background: var(--gradient-main); color: var(--bg-void); font-weight: 700; margin: 12px 0 24px;
    text-transform: capitalize;
  }
</style>
</head>
<body>
<div class="pa-wrap">
  <div class="pa-header">
    <h1>Placement <span class="gradient-text">Assessment</span></h1>
    <p>10 questions to find your English level. Answer honestly — there's no wrong way to start.</p>
  </div>
  <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
  <div id="quizArea"></div>
  <div id="resultArea" style="display:none;"></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let questions = [];
let currentIndex = 0;
let answers = {};

async function loadQuestions() {
  const res = await apiCall('../api/placement_questions.php');
  if (!res.success) { showToast('Failed to load assessment.', 'error'); return; }
  questions = res.questions;
  renderQuestion();
}

function renderQuestion() {
  const q = questions[currentIndex];
  const quizArea = document.getElementById('quizArea');
  const opts = [['a', q.option_a], ['b', q.option_b], ['c', q.option_c], ['d', q.option_d]]
    .filter(([, text]) => text);

  quizArea.innerHTML = `
    <div class="q-card glass-card">
      <div class="q-tag">${q.topic_tag} · Question ${currentIndex + 1} of ${questions.length}</div>
      <div class="q-text">${q.question_text}</div>
      ${opts.map(([key, text]) => `
        <button class="option ${answers[q.id] === key ? 'selected' : ''}" data-key="${key}">${text}</button>
      `).join('')}
    </div>
    <div class="nav-row">
      <button class="btn btn-ghost" id="prevBtn" ${currentIndex === 0 ? 'disabled style="opacity:.4"' : ''}>Previous</button>
      <button class="btn btn-primary" id="nextBtn">${currentIndex === questions.length - 1 ? 'Submit' : 'Next'}</button>
    </div>
  `;

  quizArea.querySelectorAll('.option').forEach(btn => {
    btn.addEventListener('click', () => {
      answers[q.id] = btn.dataset.key;
      renderQuestion();
    });
  });
  document.getElementById('prevBtn').addEventListener('click', () => { currentIndex--; renderQuestion(); });
  document.getElementById('nextBtn').addEventListener('click', () => {
    if (!answers[q.id]) { showToast('Please select an answer.', 'error'); return; }
    if (currentIndex < questions.length - 1) { currentIndex++; renderQuestion(); }
    else { submitAssessment(); }
  });

  document.getElementById('progressFill').style.width = `${((currentIndex + 1) / questions.length) * 100}%`;
}

async function submitAssessment() {
  const payload = Object.entries(answers).map(([question_id, selected]) => ({ question_id: Number(question_id), selected }));
  const res = await apiCall('../api/placement_submit.php', 'POST', { answers: payload });
  if (!res.success) { showToast(res.message || 'Submission failed.', 'error'); return; }

  document.getElementById('quizArea').style.display = 'none';
  document.querySelector('.progress-bar').style.display = 'none';
  const resultArea = document.getElementById('resultArea');
  resultArea.style.display = 'block';
  resultArea.innerHTML = `
    <div class="result-card glass-card">
      <div class="text-muted">Your Score</div>
      <div class="result-score gradient-text">${res.score} / ${res.total}</div>
      <div class="text-muted">Correct: ${res.score} · Wrong: ${res.wrong}</div>
      <div class="level-badge">${res.level} level</div>
      <div><a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a></div>
    </div>
  `;
}

loadQuestions();
</script>
</body>
</html>
