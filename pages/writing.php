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
<title>Writing — SpeakWise</title>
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
  .page-header p { color: var(--text-secondary); font-size: 14px; margin-bottom: 24px; }

  .mode-tabs { display: flex; gap: 8px; margin-bottom: 20px; }
  .mode-tab {
    flex: 1; text-align: center; padding: 11px; border-radius: var(--radius-sm);
    background: var(--surface); border: 1px solid var(--border-glass); font-size: 13.5px; cursor: pointer;
    color: var(--text-secondary);
  }
  .mode-tab.active { background: rgba(79,105,251,0.14); border-color: var(--accent-blue); color: var(--text-primary); }

  .activity-row { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
  .activity-chip {
    padding: 8px 16px; border-radius: 999px; font-size: 13px; cursor: pointer;
    background: var(--surface); border: 1px solid var(--border-glass); color: var(--text-secondary);
  }
  .activity-chip.active { background: var(--gradient-main); color: #061018; border-color: transparent; font-weight: 600; }

  .prompt-box { padding: 14px 18px; margin-bottom: 16px; font-size: 13.5px; color: var(--text-secondary); display: none; }
  .prompt-box.show { display: block; }

  .writing-card { padding: 22px; }
  textarea#writingInput {
    width: 100%; min-height: 180px; background: var(--surface); border: 1px solid var(--border-glass);
    border-radius: var(--radius-sm); padding: 16px; color: var(--text-primary); font-size: 14.5px;
    font-family: var(--font-body); resize: vertical; outline: none;
  }
  textarea#writingInput:focus { border-color: var(--accent-blue); }
  .char-count { text-align: right; font-size: 12px; color: var(--text-muted); margin-top: 6px; }
  .submit-row { text-align: right; margin-top: 14px; }

  /* Results */
  .result-wrap { margin-top: 24px; display: none; }
  .result-wrap.show { display: block; }
  .result-status {
    display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 999px;
    font-size: 13.5px; font-weight: 600; margin-bottom: 18px;
  }
  .result-status.correct { background: rgba(52,211,153,0.12); color: var(--success); }
  .result-status.incorrect { background: rgba(248,113,113,0.12); color: var(--error); }

  .result-section { padding: 20px 22px; margin-bottom: 14px; }
  .result-label { font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--accent-cyan); font-weight: 700; margin-bottom: 8px; }
  .topic-badge { display: inline-block; padding: 5px 14px; border-radius: 999px; background: rgba(139,63,243,0.15); color: var(--accent-violet); font-size: 12.5px; font-weight: 600; }
  .score-row { display: flex; align-items: center; gap: 10px; }
  .score-value { font-family: var(--font-display); font-size: 22px; }

  .summary-row { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
  .summary-card { flex: 1; min-width: 100px; padding: 16px; text-align: center; }
  .summary-value { font-family: var(--font-display); font-size: 22px; }
  .summary-label { font-size: 11px; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.04em; margin-top: 4px; }

  .issue-row { padding: 14px 0; border-top: 1px solid var(--border-glass); }
  .issue-row:first-child { border-top: none; padding-top: 0; }
  .issue-type { display: inline-block; padding: 3px 10px; border-radius: 999px; background: rgba(139,63,243,0.15); color: var(--accent-violet); font-size: 11.5px; font-weight: 600; margin-bottom: 8px; }
  .issue-original { color: var(--error); background: rgba(248,113,113,0.1); padding: 8px 12px; border-radius: 8px; font-size: 14px; margin-bottom: 6px; }
  .issue-correction { color: var(--success); font-size: 14px; margin-bottom: 6px; }
  .issue-explanation { color: var(--text-secondary); font-size: 13px; }
  .no-issues { color: var(--success); font-size: 14.5px; }
  .corrected-text-box { white-space: pre-wrap; font-size: 14.5px; line-height: 1.6; }

  .btn-row { display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap; margin-top: 14px; }
  .btn-secondary {
    padding: 11px 20px; border-radius: 12px; border: 1px solid var(--border-glass); background: var(--surface);
    color: var(--text-primary); font-weight: 600; font-size: 13.5px; cursor: pointer;
  }
  .btn-secondary:hover { border-color: var(--accent-blue); }

  .loading-inline { text-align: center; color: var(--text-muted); font-size: 13.5px; padding: 20px 0; display: none; }
  .loading-inline.show { display: block; }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="dashboard.php" class="back-link">← Dashboard</a>
</div>

<div class="wrap">
  <div class="page-header">
    <h1>Writing</h1>
    <p>Write freely or paste any sentence — get AI grammar correction, a better version, and the grammar topic behind it.</p>
  </div>

  <div class="mode-tabs">
    <div class="mode-tab active" data-mode="guided">Guided Writing</div>
    <div class="mode-tab" data-mode="quick">Quick Check</div>
  </div>

  <div id="guidedControls">
    <div class="activity-row">
      <div class="activity-chip active" data-type="sentence">Sentence</div>
      <div class="activity-chip" data-type="paragraph">Paragraph</div>
      <div class="activity-chip" data-type="daily_journal">Daily Journal</div>
      <div class="activity-chip" data-type="topic_based">Topic-based</div>
    </div>
    <div class="prompt-box glass-card" id="promptBox"></div>
  </div>

  <div class="writing-card glass-card">
    <textarea id="writingInput" placeholder="Start writing in English…"></textarea>
    <div class="char-count"><span id="charCount">0</span> / 4000</div>
    <div class="btn-row">
      <button class="btn-secondary" id="clearBtn">Clear</button>
      <button class="btn btn-primary" id="checkBtn">Check Grammar</button>
    </div>
  </div>

  <div class="loading-inline" id="loadingInline">Checking your writing…</div>

  <div class="result-wrap" id="resultWrap"></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let currentMode = 'guided';
let currentActivityType = 'sentence';

const prompts = {
  sentence: 'Write one clear English sentence about your day.',
  paragraph: 'Write a short paragraph (4–6 sentences) about your favorite place.',
  daily_journal: "Write today's journal entry: what did you do, and how did you feel?",
  topic_based: 'Topic: "The importance of learning English." Write your thoughts in a few sentences.',
};

const promptBox = document.getElementById('promptBox');
const writingInput = document.getElementById('writingInput');
const charCount = document.getElementById('charCount');
const resultWrap = document.getElementById('resultWrap');
const loadingInline = document.getElementById('loadingInline');

function updatePromptBox() {
  if (currentMode === 'guided') {
    promptBox.textContent = prompts[currentActivityType];
    promptBox.classList.add('show');
  } else {
    promptBox.classList.remove('show');
  }
}

document.querySelectorAll('.mode-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.mode-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    currentMode = tab.dataset.mode;
    document.getElementById('guidedControls').style.display = currentMode === 'guided' ? 'block' : 'none';
    updatePromptBox();
  });
});

document.querySelectorAll('.activity-chip').forEach(chip => {
  chip.addEventListener('click', () => {
    document.querySelectorAll('.activity-chip').forEach(c => c.classList.remove('active'));
    chip.classList.add('active');
    currentActivityType = chip.dataset.type;
    updatePromptBox();
  });
});

writingInput.addEventListener('input', () => {
  charCount.textContent = writingInput.value.length;
});

let lastWritingResult = null;

document.getElementById('checkBtn').addEventListener('click', async () => {
  const text = writingInput.value.trim();
  if (!text) { showToast('Please write something first.', 'error'); return; }

  resultWrap.classList.remove('show');
  loadingInline.classList.add('show');

  const activityType = currentMode === 'guided' ? currentActivityType : 'quick_check';
  const promptText = currentMode === 'guided' ? prompts[currentActivityType] : '';

  const res = await apiCall('../api/writing_submit.php', 'POST', {
    activity_type: activityType,
    prompt_text: promptText,
    submitted_text: text,
  });

  loadingInline.classList.remove('show');

  if (!res.success) {
    showToast(res.message || 'Something went wrong. Please try again.', 'error');
    return;
  }

  lastWritingResult = res.result;
  renderResult(res.result);
});

document.getElementById('clearBtn').addEventListener('click', () => {
  writingInput.value = '';
  charCount.textContent = '0';
  resultWrap.classList.remove('show');
  resultWrap.innerHTML = '';
});

function renderResult(r) {
  const issuesHtml = r.issues.length
    ? r.issues.map(issue => `
        <div class="issue-row">
          <span class="issue-type">${escapeHtml(issue.type)}</span>
          <div class="issue-original">${escapeHtml(issue.original)}</div>
          <div class="issue-correction">→ ${escapeHtml(issue.correction)}</div>
          ${issue.explanation ? `<div class="issue-explanation">${escapeHtml(issue.explanation)}</div>` : ''}
        </div>
      `).join('')
    : '<div class="no-issues">✅ No issues found — great job!</div>';

  resultWrap.innerHTML = `
    <div class="summary-row">
      <div class="summary-card glass-card">
        <div class="summary-value gradient-text">${r.score}/100</div>
        <div class="summary-label">Grammar Score</div>
      </div>
      <div class="summary-card glass-card">
        <div class="summary-value">${r.total_issues}</div>
        <div class="summary-label">Total Issues</div>
      </div>
      <div class="summary-card glass-card">
        <div class="summary-value">${r.grammar_issues}</div>
        <div class="summary-label">Grammar</div>
      </div>
      <div class="summary-card glass-card">
        <div class="summary-value">${r.spelling_issues}</div>
        <div class="summary-label">Spelling</div>
      </div>
      <div class="summary-card glass-card">
        <div class="summary-value">${r.punctuation_issues}</div>
        <div class="summary-label">Punctuation</div>
      </div>
    </div>

    <div class="result-section glass-card">
      <div class="result-label">Corrections</div>
      ${issuesHtml}
    </div>

    <div class="result-section glass-card">
      <div class="result-label">Complete Corrected Writing</div>
      <div class="corrected-text-box">${escapeHtml(r.corrected_text)}</div>
    </div>

    <div class="btn-row">
      <button class="btn-secondary" id="copyResultBtn">📋 Copy Corrected Text</button>
      <button class="btn-secondary" id="tryAgainBtn">🔁 Try Again</button>
    </div>
  `;
  resultWrap.classList.add('show');
  resultWrap.scrollIntoView({ behavior: 'smooth', block: 'start' });

  document.getElementById('copyResultBtn').addEventListener('click', () => {
    navigator.clipboard.writeText(r.corrected_text).then(() => {
      showToast('Corrected text copied!', 'success');
    }).catch(() => showToast('Could not copy text.', 'error'));
  });

  document.getElementById('tryAgainBtn').addEventListener('click', () => {
    writingInput.value = '';
    charCount.textContent = '0';
    resultWrap.classList.remove('show');
    resultWrap.innerHTML = '';
    writingInput.focus();
  });
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

updatePromptBox();
</script>
</body>
</html>
