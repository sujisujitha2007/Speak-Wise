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
<title>Document Grammar Checker — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 760px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header h1 { font-size: 28px; margin-bottom: 6px; }
  .page-header p { color: var(--text-secondary); font-size: 14px; margin-bottom: 24px; }

  .upload-card { padding: 26px; text-align: center; }
  .upload-area {
    border: 2px dashed var(--border-glass); border-radius: var(--radius-sm); padding: 36px 20px;
    cursor: pointer; transition: border-color 0.15s ease, background 0.15s ease;
  }
  .upload-area:hover, .upload-area.dragover { border-color: var(--accent-blue); background: rgba(79,156,255,0.06); }
  .upload-icon { font-size: 34px; margin-bottom: 10px; }
  .upload-hint { color: var(--text-secondary); font-size: 13.5px; margin-top: 6px; }
  .upload-formats { color: var(--text-muted); font-size: 12px; margin-top: 4px; }
  #fileInput { display: none; }

  .file-chip {
    display: none; align-items: center; justify-content: space-between; gap: 10px;
    margin-top: 16px; padding: 12px 16px; border-radius: var(--radius-sm);
    background: var(--surface); border: 1px solid var(--border-glass); font-size: 13.5px;
  }
  .file-chip.show { display: flex; }
  .file-chip-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .file-chip-remove { background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 16px; }

  .submit-row { text-align: right; margin-top: 18px; }
  .btn-row { display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap; margin-top: 14px; }
  .btn-secondary {
    padding: 11px 20px; border-radius: 12px; border: 1px solid var(--border-glass); background: var(--surface);
    color: var(--text-primary); font-weight: 600; font-size: 13.5px; cursor: pointer;
  }
  .btn-secondary:hover { border-color: var(--accent-blue); }

  .loading-inline { text-align: center; color: var(--text-muted); font-size: 13.5px; padding: 20px 0; display: none; }
  .loading-inline.show { display: block; }

  .result-wrap { margin-top: 24px; display: none; }
  .result-wrap.show { display: block; }
  .truncated-note { font-size: 12.5px; color: var(--text-muted); margin-bottom: 14px; }

  .summary-row { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
  .summary-card { flex: 1; min-width: 120px; padding: 16px; text-align: center; }
  .summary-value { font-family: var(--font-display); font-size: 24px; }
  .summary-label { font-size: 11.5px; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.04em; margin-top: 4px; }

  .result-section { padding: 20px 22px; margin-bottom: 14px; }
  .result-label { font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--accent-cyan); font-weight: 700; margin-bottom: 8px; }

  .issue-row { padding: 14px 0; border-top: 1px solid var(--border-glass); }
  .issue-row:first-child { border-top: none; padding-top: 0; }
  .issue-type { display: inline-block; padding: 3px 10px; border-radius: 999px; background: rgba(139,63,243,0.15); color: var(--accent-violet); font-size: 11.5px; font-weight: 600; margin-bottom: 8px; }
  .issue-original { color: var(--error); background: rgba(248,113,113,0.1); padding: 8px 12px; border-radius: 8px; font-size: 14px; margin-bottom: 6px; }
  .issue-correction { color: var(--success); font-size: 14px; margin-bottom: 6px; }
  .issue-explanation { color: var(--text-secondary); font-size: 13px; }
  .no-issues { color: var(--success); font-size: 14.5px; }

  .corrected-text-box { white-space: pre-wrap; font-size: 14.5px; line-height: 1.6; }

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
    <h1>Document Grammar Checker</h1>
    <p>Upload a PDF, DOCX, or TXT file and get AI grammar correction for the whole document.</p>
  </div>

  <div class="upload-card glass-card">
    <div class="upload-area" id="uploadArea">
      <div class="upload-icon">📄</div>
      <div>Click to choose a file, or drag and drop</div>
      <div class="upload-hint">One document at a time</div>
      <div class="upload-formats">Supported: PDF, DOCX, TXT — max 5 MB</div>
    </div>
    <input type="file" id="fileInput" accept=".pdf,.docx,.txt">

    <div class="file-chip" id="fileChip">
      <span class="file-chip-name" id="fileChipName"></span>
      <button class="file-chip-remove" id="fileChipRemove" title="Remove file">✕</button>
    </div>

    <div class="submit-row">
      <button class="btn btn-primary" id="checkBtn" disabled>Check Grammar</button>
    </div>
  </div>

  <div class="loading-inline" id="loadingInline">Reading your document and checking grammar…</div>

  <div class="result-wrap" id="resultWrap"></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
const uploadArea    = document.getElementById('uploadArea');
const fileInput     = document.getElementById('fileInput');
const fileChip      = document.getElementById('fileChip');
const fileChipName  = document.getElementById('fileChipName');
const checkBtn      = document.getElementById('checkBtn');
const loadingInline = document.getElementById('loadingInline');
const resultWrap    = document.getElementById('resultWrap');

let selectedFile = null;
let lastResult = null;

uploadArea.addEventListener('click', () => fileInput.click());

uploadArea.addEventListener('dragover', (e) => { e.preventDefault(); uploadArea.classList.add('dragover'); });
uploadArea.addEventListener('dragleave', () => uploadArea.classList.remove('dragover'));
uploadArea.addEventListener('drop', (e) => {
  e.preventDefault();
  uploadArea.classList.remove('dragover');
  if (e.dataTransfer.files.length) setFile(e.dataTransfer.files[0]);
});

fileInput.addEventListener('change', () => {
  if (fileInput.files.length) setFile(fileInput.files[0]);
});

document.getElementById('fileChipRemove').addEventListener('click', (e) => {
  e.stopPropagation();
  clearFile();
});

function setFile(file) {
  const ext = file.name.split('.').pop().toLowerCase();
  if (!['pdf', 'docx', 'txt'].includes(ext)) {
    showToast('Please choose a PDF, DOCX, or TXT file.', 'error');
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    showToast('Please choose a file smaller than 5 MB.', 'error');
    return;
  }
  selectedFile = file;
  fileChipName.textContent = file.name;
  fileChip.classList.add('show');
  checkBtn.disabled = false;
  resultWrap.classList.remove('show');
}

function clearFile() {
  selectedFile = null;
  fileInput.value = '';
  fileChip.classList.remove('show');
  checkBtn.disabled = true;
  resultWrap.classList.remove('show');
}

checkBtn.addEventListener('click', async () => {
  if (!selectedFile) return;

  resultWrap.classList.remove('show');
  loadingInline.classList.add('show');
  checkBtn.disabled = true;

  const formData = new FormData();
  formData.append('document', selectedFile);

  try {
    const res = await fetch('../api/document_grammar.php', {
      method: 'POST',
      credentials: 'same-origin',
      body: formData,
    });
    const data = await res.json();

    loadingInline.classList.remove('show');
    checkBtn.disabled = false;

    if (!data.success) {
      showToast(data.message || 'Something went wrong. Please try again.', 'error');
      return;
    }
    lastResult = data.result;
    renderResult(data.result, data.truncated);
  } catch (err) {
    loadingInline.classList.remove('show');
    checkBtn.disabled = false;
    showToast('Something went wrong. Please try again.', 'error');
  }
});

function renderResult(r, truncated) {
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
    ${truncated ? '<div class="truncated-note">This document was long, so only the first part was checked.</div>' : ''}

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
      <div class="result-label">Corrected Document</div>
      <div class="corrected-text-box">${escapeHtml(r.corrected_text)}</div>
    </div>

    <div class="btn-row">
      <button class="btn-secondary" id="copyBtn">📋 Copy Corrected Text</button>
      <button class="btn-secondary" id="downloadBtn">⬇️ Download Corrected Text</button>
    </div>
  `;
  resultWrap.classList.add('show');
  resultWrap.scrollIntoView({ behavior: 'smooth', block: 'start' });

  document.getElementById('copyBtn').addEventListener('click', () => {
    navigator.clipboard.writeText(r.corrected_text).then(() => {
      showToast('Corrected text copied!', 'success');
    }).catch(() => showToast('Could not copy text.', 'error'));
  });

  document.getElementById('downloadBtn').addEventListener('click', () => {
    const blob = new Blob([r.corrected_text], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'corrected-document.txt';
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  });
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}
</script>
</body>
</html>
