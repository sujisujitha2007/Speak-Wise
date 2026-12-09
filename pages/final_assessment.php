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
<title>Final Assessment — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 700px; margin: 0 auto; padding: 40px 24px 80px; }
  .intro-card { padding: 34px; text-align: center; }
  .intro-card h1 { font-size: 26px; margin-bottom: 10px; }
  .intro-card p { color: var(--text-secondary); font-size: 14px; margin-bottom: 22px; }
  .section-pill-row { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin-bottom: 24px; }
  .section-pill { font-size: 12px; padding: 6px 14px; border-radius: 999px; background: var(--surface); border: 1px solid var(--border-glass); color: var(--text-secondary); }

  .step-tag { font-size: 12px; color: var(--accent-cyan); font-weight: 700; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 0.05em; }
  .progress-bar { height: 6px; border-radius: 6px; background: var(--surface); overflow: hidden; margin-bottom: 24px; }
  .progress-fill { height: 100%; background: var(--gradient-main); transition: width 0.3s ease; width: 0%; }

  .passage-box { padding: 22px; margin-bottom: 20px; font-size: 14.5px; line-height: 1.7; }

  .q-card { padding: 26px; margin-bottom: 16px; }
  .q-text { font-size: 15.5px; margin-bottom: 16px; line-height: 1.5; }
  .option { display: block; width: 100%; text-align: left; padding: 12px 16px; margin-bottom: 8px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); color: var(--text-primary); font-size: 14px; }
  .option:hover { background: var(--surface-hover); }
  .option.selected { border-color: var(--accent-blue); background: rgba(79,105,251,0.12); }

  textarea#writingArea {
    width: 100%; min-height: 160px; background: var(--surface); border: 1px solid var(--border-glass);
    border-radius: var(--radius-sm); padding: 16px; color: var(--text-primary); font-size: 14.5px;
    font-family: var(--font-body); resize: vertical; outline: none;
  }

  .nav-row { display: flex; justify-content: space-between; margin-top: 20px; }

  .result-card { padding: 36px; text-align: center; }
  .final-score { font-size: 52px; font-family: var(--font-display); margin: 14px 0; }
  .level-badge { display: inline-block; padding: 8px 22px; border-radius: 999px; background: var(--gradient-main); color: #061018; font-weight: 700; text-transform: capitalize; margin-bottom: 24px; }
  .score-breakdown { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 12px; margin-top: 20px; text-align: left; }
  .score-item { padding: 14px; border-radius: var(--radius-sm); background: var(--surface); }
  .score-item-label { font-size: 11px; color: var(--text-muted); text-transform: uppercase; }
  .score-item-value { font-family: var(--font-display); font-size: 20px; margin-top: 4px; }
  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="dashboard.php" class="back-link">← Dashboard</a>
</div>

<div class="wrap">
  <div id="introView">
    <div class="intro-card glass-card">
      <h1>Final Assessment</h1>
      <p>A complete test across five areas. Take your time — there's no going back once you submit.</p>
      <div class="section-pill-row">
        <span class="section-pill">Grammar</span>
        <span class="section-pill">Vocabulary</span>
        <span class="section-pill">Reading</span>
        <span class="section-pill">Writing</span>
        <span class="section-pill">General English</span>
      </div>
      <button class="btn btn-primary" id="startBtn">Start Assessment</button>
    </div>
  </div>

  <div id="testView" style="display:none;">
    <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
    <div id="stepArea"></div>
    <div class="nav-row">
      <button class="btn btn-ghost" id="prevBtn">Previous</button>
      <button class="btn btn-primary" id="nextBtn">Next</button>
    </div>
  </div>

  <div id="resultView" style="display:none;"></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let bank = null;
let steps = []; // ordered list of {type: 'question'|'writing', section, question}
let currentStep = 0;
let answers = {}; // question_id -> selected
let writingText = '';

document.getElementById('startBtn').addEventListener('click', loadAssessment);

async function loadAssessment() {
  const res = await apiCall('../api/final_assessment.php');
  if (!res.success) { showToast('Failed to load assessment.', 'error'); return; }
  bank = res;

  steps = [];
  ['grammar', 'vocabulary'].forEach(sec => bank.sections[sec].forEach(q => steps.push({ type: 'question', section: sec, q })));
  bank.sections.reading.forEach((q, i) => steps.push({ type: 'question', section: 'reading', q, showPassage: i === 0 }));
  steps.push({ type: 'writing' });
  bank.sections.general.forEach(q => steps.push({ type: 'question', section: 'general', q }));

  currentStep = 0;
  document.getElementById('introView').style.display = 'none';
  document.getElementById('testView').style.display = 'block';
  renderStep();
}

function renderStep() {
  const step = steps[currentStep];
  const area = document.getElementById('stepArea');

  if (step.type === 'writing') {
    area.innerHTML = `
      <div class="step-tag">Writing</div>
      <div class="q-card glass-card">
        <div class="q-text">${bank.writing_prompt}</div>
        <textarea id="writingArea" placeholder="Write your answer here…">${writingText}</textarea>
      </div>
    `;
    document.getElementById('writingArea').addEventListener('input', (e) => { writingText = e.target.value; });
  } else {
    const q = step.q;
    const opts = [['a', q.option_a], ['b', q.option_b], ['c', q.option_c], ['d', q.option_d]].filter(([, t]) => t);
    let passageHtml = '';
    if (step.section === 'reading' && step.showPassage) {
      passageHtml = `<div class="passage-box glass-card">${bank.reading_passage}</div>`;
    } else if (step.section === 'reading') {
      passageHtml = `<div class="passage-box glass-card">${bank.reading_passage}</div>`;
    }
    area.innerHTML = `
      <div class="step-tag">${step.section}</div>
      ${passageHtml}
      <div class="q-card glass-card">
        <div class="q-text">${q.question_text}</div>
        ${opts.map(([key, text]) => `<button class="option ${answers[q.id] === key ? 'selected' : ''}" data-key="${key}">${text}</button>`).join('')}
      </div>
    `;
    area.querySelectorAll('.option').forEach(btn => {
      btn.addEventListener('click', () => { answers[q.id] = btn.dataset.key; renderStep(); });
    });
  }

  document.getElementById('progressFill').style.width = `${((currentStep + 1) / steps.length) * 100}%`;
  document.getElementById('prevBtn').style.visibility = currentStep === 0 ? 'hidden' : 'visible';
  document.getElementById('nextBtn').textContent = currentStep === steps.length - 1 ? 'Submit Assessment' : 'Next';
}

document.getElementById('prevBtn').addEventListener('click', () => { if (currentStep > 0) { currentStep--; renderStep(); } });
document.getElementById('nextBtn').addEventListener('click', () => {
  const step = steps[currentStep];
  if (step.type === 'question' && !answers[step.q.id]) { showToast('Please select an answer.', 'error'); return; }
  if (step.type === 'writing' && writingText.trim().length < 10) { showToast('Please write a bit more before continuing.', 'error'); return; }

  if (currentStep < steps.length - 1) { currentStep++; renderStep(); }
  else { submitAssessment(); }
});

async function submitAssessment() {
  document.getElementById('nextBtn').disabled = true;
  document.getElementById('nextBtn').textContent = 'Submitting…';

  const payload = Object.entries(answers).map(([question_id, selected]) => ({ question_id: Number(question_id), selected }));
  const res = await apiCall('../api/final_assessment.php', 'POST', { answers: payload, writing_text: writingText });

  if (!res.success) {
    showToast(res.message || 'Submission failed.', 'error');
    document.getElementById('nextBtn').disabled = false;
    document.getElementById('nextBtn').textContent = 'Submit Assessment';
    return;
  }

  document.getElementById('testView').style.display = 'none';
  const resultView = document.getElementById('resultView');
  resultView.style.display = 'block';
  resultView.innerHTML = `
    <div class="result-card glass-card">
      <div class="text-muted">Your Final Score</div>
      <div class="final-score gradient-text">${res.scores.final}/100</div>
      <div class="level-badge">${res.level}</div>
      <div class="score-breakdown">
        <div class="score-item"><div class="score-item-label">Grammar</div><div class="score-item-value">${res.scores.grammar}</div></div>
        <div class="score-item"><div class="score-item-label">Vocabulary</div><div class="score-item-value">${res.scores.vocabulary}</div></div>
        <div class="score-item"><div class="score-item-label">Reading</div><div class="score-item-value">${res.scores.reading}</div></div>
        <div class="score-item"><div class="score-item-label">Writing</div><div class="score-item-value">${res.scores.writing}</div></div>
        <div class="score-item"><div class="score-item-label">General</div><div class="score-item-value">${res.scores.general}</div></div>
      </div>
      <div style="margin-top:28px;">
        <a href="certificate.php" class="btn btn-primary">View Your Certificate 🎓</a>
      </div>
    </div>
  `;
}
</script>
</body>
</html>
