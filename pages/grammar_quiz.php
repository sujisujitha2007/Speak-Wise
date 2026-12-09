<?php
require_once __DIR__ . '/../config/app.php';
startSecureSession();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$quizId = (int)($_GET['quiz_id'] ?? 0);
$topic  = htmlspecialchars($_GET['topic'] ?? '');
$lesson = htmlspecialchars($_GET['lesson'] ?? '');
if (!$quizId) { header('Location: grammar.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('sw_theme') || 'dark');</script>
<title>Grammar Quiz — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .quiz-wrap { max-width: 700px; margin: 0 auto; padding: 40px 24px 80px; }
  .progress-bar { height: 6px; border-radius: 6px; background: var(--surface); overflow: hidden; margin-bottom: 28px; }
  .progress-fill { height: 100%; background: var(--gradient-main); transition: width 0.3s ease; width: 0%; }

  .q-card { padding: 32px; margin-bottom: 20px; }
  .q-tag { font-size: 12px; color: var(--accent-cyan); font-weight: 600; margin-bottom: 10px; }
  .q-text { font-size: 18px; margin-bottom: 20px; line-height: 1.5; }
  .option {
    display: block; width: 100%; text-align: left;
    padding: 14px 18px; margin-bottom: 10px;
    background: var(--surface); border: 1px solid var(--border-glass);
    border-radius: var(--radius-sm); color: var(--text-primary); font-size: 15px;
  }
  .option:hover { background: var(--surface-hover); }
  .option.selected { border-color: var(--accent-blue); background: rgba(79,105,251,0.12); }
  .nav-row { display: flex; justify-content: space-between; margin-top: 24px; }

  .result-card { padding: 40px; text-align: center; }
  .result-score { font-size: 48px; font-family: var(--font-display); margin: 12px 0; }
  .result-stats { display: flex; justify-content: center; gap: 24px; margin: 18px 0 28px; font-size: 14px; }
  .stat-correct { color: var(--success); }
  .stat-wrong { color: var(--error); }

  .review-item {
    text-align: left; padding: 16px 18px; margin-bottom: 12px;
    border-radius: var(--radius-sm); background: var(--surface); border: 1px solid var(--border-glass);
  }
  .review-item.correct { border-color: rgba(52,211,153,0.35); }
  .review-item.wrong { border-color: rgba(248,113,113,0.35); }
  .review-explain { font-size: 13px; color: var(--text-secondary); margin-top: 8px; }

  .result-actions { display: flex; gap: 12px; justify-content: center; margin-top: 24px; }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="grammar_lesson.php?topic=<?= urlencode($topic) ?>&lesson=<?= urlencode($lesson) ?>" class="back-link">← Back to Lesson</a>
</div>

<div class="quiz-wrap">
  <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
  <div id="quizArea"></div>
  <div id="resultArea" style="display:none;"></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
const quizId = <?= json_encode($quizId) ?>;
const topicSlug = <?= json_encode($topic) ?>;
const lessonSlug = <?= json_encode($lesson) ?>;

let questions = [];
let currentIndex = 0;
let answers = {};

async function loadQuestions() {
  currentIndex = 0;
  answers = {};
  document.getElementById('resultArea').style.display = 'none';
  document.getElementById('quizArea').style.display = 'block';
  document.querySelector('.progress-bar').style.display = 'block';

  const res = await apiCall(`../api/grammar_quiz.php?quiz_id=${quizId}`);
  if (!res.success) { showToast(res.message || 'Failed to load quiz.', 'error'); return; }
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
      <div class="q-tag">Question ${currentIndex + 1} of ${questions.length}</div>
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
    btn.addEventListener('click', () => { answers[q.id] = btn.dataset.key; renderQuestion(); });
  });
  document.getElementById('prevBtn').addEventListener('click', () => { currentIndex--; renderQuestion(); });
  document.getElementById('nextBtn').addEventListener('click', () => {
    if (!answers[q.id]) { showToast('Please select an answer.', 'error'); return; }
    if (currentIndex < questions.length - 1) { currentIndex++; renderQuestion(); }
    else { submitQuiz(); }
  });

  document.getElementById('progressFill').style.width = `${((currentIndex + 1) / questions.length) * 100}%`;
}

async function submitQuiz() {
  const payload = Object.entries(answers).map(([question_id, selected]) => ({ question_id: Number(question_id), selected }));
  const res = await apiCall('../api/grammar_quiz.php', 'POST', { quiz_id: quizId, answers: payload });
  if (!res.success) { showToast(res.message || 'Submission failed.', 'error'); return; }

  document.getElementById('quizArea').style.display = 'none';
  document.querySelector('.progress-bar').style.display = 'none';
  const resultArea = document.getElementById('resultArea');
  resultArea.style.display = 'block';

  const reviewHtml = res.results.map((r, i) => {
    const q = questions.find(x => x.id === r.question_id);
    const optText = { a: q.option_a, b: q.option_b, c: q.option_c, d: q.option_d };
    return `
      <div class="review-item ${r.is_correct ? 'correct' : 'wrong'}">
        <div><b>Q${i + 1}.</b> ${q.question_text}</div>
        <div style="margin-top:6px;">Your answer: ${optText[r.selected] || '—'} ${r.is_correct ? '✅' : '❌'}</div>
        ${!r.is_correct ? `<div>Correct answer: ${optText[r.correct]}</div>` : ''}
        <div class="review-explain">${r.explanation}</div>
      </div>
    `;
  }).join('');

  resultArea.innerHTML = `
    <div class="result-card glass-card">
      <div class="text-muted">Your Score</div>
      <div class="result-score gradient-text">${res.score} / ${res.total}</div>
      <div class="result-stats">
        <span class="stat-correct">✅ Correct: ${res.score}</span>
        <span class="stat-wrong">❌ Wrong: ${res.wrong}</span>
      </div>
    </div>
    <div style="margin-top:20px;">${reviewHtml}</div>
    <div class="result-actions">
      <button class="btn btn-ghost" id="retryBtn">Retry Quiz</button>
      <a href="grammar_lesson.php?topic=${topicSlug}&lesson=${lessonSlug}" class="btn btn-primary">Back to Lesson</a>
    </div>
  `;
  document.getElementById('retryBtn').addEventListener('click', loadQuestions);
}

loadQuestions();
</script>
</body>
</html>
