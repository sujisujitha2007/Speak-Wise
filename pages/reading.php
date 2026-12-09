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
<title>Reading — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); cursor: pointer; }

  .wrap { max-width: 700px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header h1 { font-size: 28px; margin-bottom: 6px; }
  .page-header p { color: var(--text-secondary); font-size: 14px; margin-bottom: 24px; }

  .passage-list { display: flex; flex-direction: column; gap: 12px; }
  .passage-card { padding: 20px 22px; display: flex; align-items: center; justify-content: space-between; cursor: pointer; }
  .passage-card:hover { transform: translateY(-2px); }
  .passage-title { font-weight: 600; font-size: 15.5px; }
  .level-badge { font-size: 11px; padding: 4px 12px; border-radius: 999px; background: rgba(139,63,243,0.15); color: var(--accent-violet); text-transform: capitalize; font-weight: 600; }

  #readView { display: none; }
  .passage-box { padding: 26px; margin-bottom: 22px; }
  .passage-text { font-size: 15px; line-height: 1.8; }

  .q-block { padding: 18px 20px; margin-bottom: 14px; }
  .q-text { font-size: 14.5px; margin-bottom: 12px; }
  .option-inline { display: block; width: 100%; text-align: left; padding: 10px 14px; margin-bottom: 8px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); color: var(--text-primary); font-size: 13.5px; }
  .option-inline.selected { border-color: var(--accent-blue); background: rgba(79,105,251,0.12); }
  .short-answer-input { width: 100%; padding: 10px 14px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); color: var(--text-primary); font-size: 13.5px; outline: none; }

  .result-summary { padding: 30px; text-align: center; margin-bottom: 20px; }
  .result-score { font-size: 40px; font-family: var(--font-display); }
  .review-line { font-size: 13px; margin-top: 6px; }
  .review-line.correct { color: var(--success); }
  .review-line.wrong { color: var(--error); }
  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <span class="back-link" id="topBack">← Dashboard</span>
</div>

<div class="wrap">
  <div id="listView">
    <div class="page-header">
      <h1>Reading</h1>
      <p>Short passages with comprehension questions.</p>
    </div>
    <div class="passage-list" id="passageList"><div class="loading">Loading passages…</div></div>
  </div>

  <div id="readView">
    <div class="passage-box glass-card">
      <h2 id="passageTitle" style="margin-bottom:12px;"></h2>
      <div class="passage-text" id="passageText"></div>
    </div>
    <div id="questionsArea"></div>
    <div style="text-align:right; margin-top:10px;">
      <button class="btn btn-primary" id="submitReadingBtn">Submit Answers</button>
    </div>
    <div id="resultArea"></div>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let currentReadingId = null;
let currentQuestions = [];

async function loadPassages() {
  const res = await apiCall('../api/reading.php');
  if (!res.success) { showToast('Failed to load passages.', 'error'); return; }
  document.getElementById('passageList').innerHTML = res.passages.map(p => `
    <div class="passage-card glass-card" data-id="${p.id}">
      <div class="passage-title">${p.title}</div>
      <span class="level-badge">${p.level}</span>
    </div>
  `).join('');
  document.querySelectorAll('.passage-card').forEach(card => {
    card.addEventListener('click', () => openPassage(Number(card.dataset.id)));
  });
}

async function openPassage(id) {
  const res = await apiCall(`../api/reading.php?id=${id}`);
  if (!res.success) { showToast('Failed to load passage.', 'error'); return; }

  currentReadingId = id;
  currentQuestions = res.questions;
  document.getElementById('listView').style.display = 'none';
  document.getElementById('readView').style.display = 'block';
  document.getElementById('resultArea').innerHTML = '';
  document.getElementById('passageTitle').textContent = res.passage.title;
  document.getElementById('passageText').textContent = res.passage.paragraph_text;

  document.getElementById('questionsArea').innerHTML = res.questions.map((q, i) => {
    if (q.question_type === 'short_answer') {
      return `
        <div class="q-block glass-card" data-qid="${q.id}">
          <div class="q-text"><b>Q${i + 1}.</b> ${q.question_text}</div>
          <input type="text" class="short-answer-input" data-qid="${q.id}" placeholder="Type your answer…">
        </div>
      `;
    }
    const opts = [['a', q.option_a], ['b', q.option_b], ['c', q.option_c], ['d', q.option_d]].filter(([, t]) => t);
    return `
      <div class="q-block glass-card" data-qid="${q.id}">
        <div class="q-text"><b>Q${i + 1}.</b> ${q.question_text}</div>
        ${opts.map(([key, text]) => `<button class="option-inline" data-qid="${q.id}" data-text="${text}">${text}</button>`).join('')}
      </div>
    `;
  }).join('');

  document.querySelectorAll('.option-inline').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll(`.option-inline[data-qid="${btn.dataset.qid}"]`).forEach(b => b.classList.remove('selected'));
      btn.classList.add('selected');
    });
  });
}

document.getElementById('submitReadingBtn').addEventListener('click', async () => {
  const answers = currentQuestions.map(q => {
    if (q.question_type === 'short_answer') {
      const input = document.querySelector(`.short-answer-input[data-qid="${q.id}"]`);
      return { question_id: q.id, answer_text: input ? input.value.trim() : '' };
    }
    const selected = document.querySelector(`.option-inline.selected[data-qid="${q.id}"]`);
    return { question_id: q.id, answer_text: selected ? selected.dataset.text : '' };
  });

  const res = await apiCall('../api/reading.php', 'POST', { reading_id: currentReadingId, answers });
  if (!res.success) { showToast(res.message || 'Submission failed.', 'error'); return; }

  const lines = res.results.map(r => {
    if (r.self_check) {
      return `<div class="review-line">Your answer: "${r.your_answer || '—'}" · Model answer: "${r.model_answer}"</div>`;
    }
    return `<div class="review-line ${r.is_correct ? 'correct' : 'wrong'}">${r.is_correct ? '✅' : '❌'} Your answer: "${r.your_answer || '—'}"${!r.is_correct ? ` · Correct: "${r.correct_answer}"` : ''}</div>`;
  }).join('');

  document.getElementById('resultArea').innerHTML = `
    <div class="result-summary glass-card">
      <div class="text-muted">Score</div>
      <div class="result-score gradient-text">${res.score} / ${res.total}</div>
      <div style="margin-top:16px; text-align:left;">${lines}</div>
    </div>
  `;
  document.getElementById('resultArea').scrollIntoView({ behavior: 'smooth' });
});

document.getElementById('topBack').addEventListener('click', () => {
  if (document.getElementById('readView').style.display === 'block') {
    document.getElementById('readView').style.display = 'none';
    document.getElementById('listView').style.display = 'block';
  } else {
    window.location.href = 'dashboard.php';
  }
});

loadPassages();
</script>
</body>
</html>
