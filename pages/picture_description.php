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
<title>Picture Description — SpeakWise</title>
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

  .thumb-row { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 8px; margin-bottom: 22px; }
  .thumb {
    flex: 0 0 auto; width: 64px; height: 64px; border-radius: 10px; overflow: hidden; cursor: pointer;
    border: 2px solid transparent; opacity: 0.55; transition: opacity 0.15s ease, border-color 0.15s ease;
  }
  .thumb img { width: 100%; height: 100%; object-fit: cover; }
  .thumb:hover { opacity: 0.85; }
  .thumb.active { opacity: 1; border-color: var(--accent-blue); }

  .picture-card { padding: 20px; margin-bottom: 18px; }
  .picture-display { border-radius: var(--radius-sm); overflow: hidden; margin-bottom: 14px; background: #fff; }
  .picture-display img { width: 100%; display: block; }
  .instruction-text { font-size: 14px; color: var(--text-secondary); text-align: center; }

  .writing-card { padding: 22px; }
  textarea#descInput {
    width: 100%; min-height: 140px; background: var(--surface); border: 1px solid var(--border-glass);
    border-radius: var(--radius-sm); padding: 16px; color: var(--text-primary); font-size: 14.5px;
    font-family: var(--font-body); resize: vertical; outline: none;
  }
  textarea#descInput:focus { border-color: var(--accent-blue); }
  .char-count { text-align: right; font-size: 12px; color: var(--text-muted); margin-top: 6px; }
  .submit-row { text-align: right; margin-top: 14px; }

  .loading-inline { text-align: center; color: var(--text-muted); font-size: 13.5px; padding: 20px 0; display: none; }
  .loading-inline.show { display: block; }

  .result-wrap { margin-top: 24px; display: none; }
  .result-wrap.show { display: block; }
  .result-section { padding: 20px 22px; margin-bottom: 14px; }
  .result-label { font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--accent-cyan); font-weight: 700; margin-bottom: 8px; }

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
    <h1>Picture Description</h1>
    <p>Look at the picture and describe what you see in English. Get AI grammar feedback after you submit.</p>
  </div>

  <div class="thumb-row" id="thumbRow"><div class="loading">Loading pictures…</div></div>

  <div class="picture-card glass-card">
    <div class="picture-display" id="pictureDisplay"></div>
    <div class="instruction-text" id="instructionText"></div>
  </div>

  <div class="writing-card glass-card">
    <textarea id="descInput" placeholder="Write your description in English…"></textarea>
    <div class="char-count"><span id="charCount">0</span> / 2000</div>
    <div class="submit-row">
      <button class="btn btn-primary" id="submitBtn">Check Description</button>
    </div>
  </div>

  <div class="loading-inline" id="loadingInline">Checking your description…</div>
  <div class="result-wrap" id="resultWrap"></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let pictures = [];
let currentPicture = null;

async function loadPictures() {
  const res = await apiCall('../api/picture_description.php');
  if (!res.success) { showToast('Failed to load pictures.', 'error'); return; }
  pictures = res.pictures;
  renderThumbs();
  selectPicture(pictures[0]);
}

function renderThumbs() {
  document.getElementById('thumbRow').innerHTML = pictures.map(p => `
    <div class="thumb" data-id="${p.id}"><img src="../${p.image_path}" alt="Scene ${p.display_order}"></div>
  `).join('');

  document.querySelectorAll('.thumb').forEach(t => {
    t.addEventListener('click', () => {
      const pic = pictures.find(p => p.id === Number(t.dataset.id));
      selectPicture(pic);
    });
  });
}

function selectPicture(pic) {
  currentPicture = pic;
  document.querySelectorAll('.thumb').forEach(t => t.classList.toggle('active', Number(t.dataset.id) === pic.id));
  document.getElementById('pictureDisplay').innerHTML = `<img src="../${pic.image_path}" alt="Picture to describe">`;
  document.getElementById('instructionText').textContent = pic.instruction_text;
  document.getElementById('descInput').value = '';
  document.getElementById('charCount').textContent = '0';
  document.getElementById('resultWrap').classList.remove('show');
}

document.getElementById('descInput').addEventListener('input', (e) => {
  document.getElementById('charCount').textContent = e.target.value.length;
});

document.getElementById('submitBtn').addEventListener('click', async () => {
  const text = document.getElementById('descInput').value.trim();
  if (!text) { showToast('Please write a description first.', 'error'); return; }
  if (!currentPicture) return;

  document.getElementById('resultWrap').classList.remove('show');
  document.getElementById('loadingInline').classList.add('show');

  const res = await apiCall('../api/picture_description.php', 'POST', {
    picture_id: currentPicture.id,
    submitted_text: text,
  });

  document.getElementById('loadingInline').classList.remove('show');

  if (!res.success) { showToast(res.message || 'Something went wrong. Please try again.', 'error'); return; }
  renderResult(res.result);
});

function renderResult(r) {
  const wrap = document.getElementById('resultWrap');
  const issuesHtml = r.issues.length
    ? r.issues.map(issue => `
        <div class="issue-row">
          <span class="issue-type">${escapeHtml(issue.type)}</span>
          <div class="issue-original">${escapeHtml(issue.original)}</div>
          <div class="issue-correction">→ ${escapeHtml(issue.correction)}</div>
          ${issue.explanation ? `<div class="issue-explanation">${escapeHtml(issue.explanation)}</div>` : ''}
        </div>
      `).join('')
    : '<div class="no-issues">✅ No issues found — great description!</div>';

  wrap.innerHTML = `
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
      <div class="result-label">Corrected Description</div>
      <div class="corrected-text-box">${escapeHtml(r.corrected_description)}</div>
    </div>

    <div class="btn-row">
      <button class="btn-secondary" id="copyDescBtn">📋 Copy Corrected Text</button>
      <button class="btn-secondary" id="tryAgainDescBtn">🔁 Try Again</button>
    </div>
  `;
  wrap.classList.add('show');
  wrap.scrollIntoView({ behavior: 'smooth', block: 'start' });

  document.getElementById('copyDescBtn').addEventListener('click', () => {
    navigator.clipboard.writeText(r.corrected_description).then(() => {
      showToast('Corrected text copied!', 'success');
    }).catch(() => showToast('Could not copy text.', 'error'));
  });

  document.getElementById('tryAgainDescBtn').addEventListener('click', () => {
    document.getElementById('descInput').value = '';
    document.getElementById('charCount').textContent = '0';
    wrap.classList.remove('show');
    wrap.innerHTML = '';
    document.getElementById('descInput').focus();
  });
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

loadPictures();
</script>
</body>
</html>
