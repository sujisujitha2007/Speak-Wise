<?php
require_once __DIR__ . '/../config/app.php';
startSecureSession();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$topic  = htmlspecialchars($_GET['topic'] ?? '');
$lesson = htmlspecialchars($_GET['lesson'] ?? '');
if (!$topic || !$lesson) { header('Location: grammar.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('sw_theme') || 'dark');</script>
<title>Grammar Lesson — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .lesson-wrap { max-width: 760px; margin: 0 auto; padding: 40px 24px 100px; }
  .lesson-header { margin-bottom: 28px; }
  .lesson-header h1 { font-size: 30px; }
  .lesson-header .tamil { color: var(--text-secondary); font-size: 15px; margin-top: 4px; }

  .section { padding: 26px 28px; margin-bottom: 18px; }
  .section h2 {
    font-size: 13px; text-transform: uppercase; letter-spacing: 0.06em;
    color: var(--accent-cyan); margin-bottom: 12px; font-weight: 700;
  }
  .section p { line-height: 1.65; font-size: 15px; color: var(--text-primary); }
  .section p + p { margin-top: 10px; }

  .formula-box {
    font-family: var(--font-display); font-size: 16px; text-align: center;
    padding: 16px; border-radius: var(--radius-sm); background: rgba(79,105,251,0.1);
    border: 1px solid var(--border-glow); margin-bottom: 16px;
  }
  .structure-row { display: grid; grid-template-columns: 1fr; gap: 10px; }
  .structure-item { font-size: 14px; color: var(--text-secondary); }
  .structure-item b { color: var(--text-primary); }

  .example-list { display: flex; flex-direction: column; gap: 10px; }
  .example-item {
    padding: 12px 16px; border-radius: var(--radius-sm);
    background: var(--surface); border: 1px solid var(--border-glass);
  }
  .example-en { font-size: 14.5px; }
  .example-ta { font-size: 13px; color: var(--text-muted); margin-top: 3px; }
  .example-group-label { font-size: 12px; color: var(--text-muted); margin: 14px 0 8px; text-transform: uppercase; letter-spacing: 0.04em; }
  .example-group-label:first-child { margin-top: 0; }

  .mistake-item {
    padding: 14px 16px; border-radius: var(--radius-sm); margin-bottom: 10px;
    background: rgba(248,113,113,0.06); border: 1px solid rgba(248,113,113,0.25);
  }
  .mistake-wrong { color: var(--error); font-size: 14px; text-decoration: line-through; }
  .mistake-correct { color: var(--success); font-size: 14px; margin-top: 4px; }
  .mistake-note { color: var(--text-secondary); font-size: 13px; margin-top: 6px; }

  .practice-item {
    padding: 14px 16px; border-radius: var(--radius-sm); margin-bottom: 10px;
    background: var(--surface); border: 1px solid var(--border-glass);
  }
  .practice-prompt { font-size: 14px; }
  .practice-reveal { font-size: 13px; color: var(--accent-cyan); margin-top: 8px; cursor: pointer; }
  .practice-answer { font-size: 13.5px; color: var(--success); margin-top: 6px; display: none; }

  .quiz-cta { text-align: center; margin-top: 32px; }
  .loading { text-align: center; padding: 80px 0; color: var(--text-muted); }

  .tamil-note {
    margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--border-glass);
    color: var(--text-secondary); font-family: var(--font-tamil, inherit); font-size: 14px; line-height: 1.6;
  }
</style>
</head>
<body>

<div class="topbar">

  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="grammar.php" class="back-link">← Back to Grammar</a>
</div>

<div class="lesson-wrap" id="lessonWrap">
  <div class="loading">Loading lesson…</div>
</div>

<script src="../assets/js/common.js"></script>
<script>
const topicSlug = <?= json_encode($topic) ?>;
const lessonSlug = <?= json_encode($lesson) ?>;

function exampleGroup(label, items) {
  if (!items || !items.length) return '';
  return `
    <div class="example-group-label">${label}</div>
    <div class="example-list">
      ${items.map(ex => `
        <div class="example-item">
          <div class="example-en">${ex.en}</div>
          ${ex.ta ? `<div class="example-ta">${ex.ta}</div>` : ''}
        </div>
      `).join('')}
    </div>
  `;
}

async function loadLesson() {
  const res = await apiCall(`../api/grammar_lesson.php?topic=${encodeURIComponent(topicSlug)}&lesson=${encodeURIComponent(lessonSlug)}`);
  if (!res.success) {
    document.getElementById('lessonWrap').innerHTML = `<div class="loading">Lesson not found.</div>`;
    return;
  }
  const l = res.lesson;
  const wrap = document.getElementById('lessonWrap');

  wrap.innerHTML = `
    <div class="lesson-header">
      <h1>${l.title}</h1>
      ${l.tamil_title ? `<div class="tamil">${l.tamil_title}</div>` : ''}
    </div>

    <div class="section glass-card">
      <h2>What is it?</h2>
      <p>${l.explanation}</p>
    </div>

    <div class="section glass-card">
      <h2>When to use it</h2>
      <p>${l.when_to_use}</p>
      ${l.tamil_when_to_use ? `<p class="tamil-note">${l.tamil_when_to_use}</p>` : ''}
    </div>

    <div class="section glass-card">
      <h2>When NOT to use it</h2>
      <p>${l.when_not_to_use}</p>
      ${l.tamil_when_not_to_use ? `<p class="tamil-note">${l.tamil_when_not_to_use}</p>` : ''}
    </div>

    <div class="section glass-card">
      <h2>Structure</h2>
      ${l.structure_formula ? `<div class="formula-box">${l.structure_formula}</div>` : ''}
      <div class="structure-row">
        ${l.structure_positive ? `<div class="structure-item"><b>Positive:</b> ${l.structure_positive}</div>` : ''}
        ${l.structure_negative ? `<div class="structure-item"><b>Negative:</b> ${l.structure_negative}</div>` : ''}
        ${l.structure_question ? `<div class="structure-item"><b>Question:</b> ${l.structure_question}</div>` : ''}
      </div>
    </div>

    <div class="section glass-card">
      <h2>Examples</h2>
      ${exampleGroup('Positive', l.examples_positive)}
      ${exampleGroup('Negative', l.examples_negative)}
      ${exampleGroup('Question', l.examples_question)}
    </div>

    ${l.tamil_explanation ? `
    <div class="section glass-card">
      <h2>தமிழில் விளக்கம்</h2>
      <p>${l.tamil_explanation}</p>
    </div>` : ''}

    ${l.common_mistakes && l.common_mistakes.length ? `
    <div class="section glass-card">
      <h2>Common Mistakes</h2>
      ${l.common_mistakes.map(m => `
        <div class="mistake-item">
          <div class="mistake-wrong">✗ ${m.wrong}</div>
          <div class="mistake-correct">✓ ${m.correct}</div>
          ${m.note ? `<div class="mistake-note">${m.note}</div>` : ''}
        </div>
      `).join('')}
    </div>` : ''}

    ${l.usage_tips ? `
    <div class="section glass-card">
      <h2>Usage Tips</h2>
      <p>${l.usage_tips}</p>
    </div>` : ''}

    ${l.practice_content && l.practice_content.length ? `
    <div class="section glass-card">
      <h2>Practice</h2>
      ${l.practice_content.map((p, i) => `
        <div class="practice-item">
          <div class="practice-prompt">${p.prompt}</div>
          <div class="practice-reveal" data-i="${i}">Show answer</div>
          <div class="practice-answer" id="practiceAns${i}">${p.answer}</div>
        </div>
      `).join('')}
    </div>` : ''}

    <div class="quiz-cta">
      ${res.quiz ? `<button class="btn btn-primary" id="attemptQuizBtn">Attempt Quiz (6 Questions)</button>` : ''}
    </div>
  `;

  wrap.querySelectorAll('.practice-reveal').forEach(el => {
    el.addEventListener('click', () => {
      document.getElementById('practiceAns' + el.dataset.i).style.display = 'block';
      el.style.display = 'none';
    });
  });

  if (res.quiz) {
    document.getElementById('attemptQuizBtn').addEventListener('click', () => {
      window.location.href = `grammar_quiz.php?quiz_id=${res.quiz.id}&topic=${topicSlug}&lesson=${lessonSlug}`;
    });
  }
}

loadLesson();
</script>
</body>
</html>
