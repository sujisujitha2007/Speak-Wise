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
<title>Listening — SpeakWise</title>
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

  .clip-list { display: flex; flex-direction: column; gap: 12px; }
  .clip-card { padding: 20px 22px; display: flex; align-items: center; justify-content: space-between; cursor: pointer; }
  .clip-card:hover { transform: translateY(-2px); }
  .clip-title { font-weight: 600; font-size: 15.5px; }
  .level-badge { font-size: 11px; padding: 4px 12px; border-radius: 999px; background: rgba(139,63,243,0.15); color: var(--accent-violet); text-transform: capitalize; font-weight: 600; }

  #listenView { display: none; }
  .player-box { padding: 34px; text-align: center; margin-bottom: 22px; }
  .play-btn {
    width: 76px; height: 76px; border-radius: 50%; border: none; background: var(--gradient-main);
    color: #061018; font-size: 28px; cursor: pointer; box-shadow: 0 8px 24px rgba(79,105,251,0.35);
  }
  .player-controls { display: flex; align-items: flex-start; justify-content: center; gap: 28px; }
  .speed-control { display: flex; flex-direction: column; align-items: center; gap: 6px; }
  .speed-label { font-size: 11.5px; font-weight: 600; color: var(--text-secondary); letter-spacing: 0.02em; }
  .speed-label .rate { color: var(--text-primary); }
  .turtle-btn {
    width: 40px; height: 40px; border-radius: 50%; border: 1.5px solid #d99a2b;
    background: rgba(217,154,43,0.12); color: var(--text-primary); font-size: 18px; cursor: pointer;
    display: flex; align-items: center; justify-content: center; transition: background 0.15s ease, border-color 0.15s ease;
  }
  .turtle-btn:hover { border-color: #f0b83f; background: rgba(217,154,43,0.2); }
  .turtle-btn.speaking { background: rgba(217,154,43,0.32); border-color: #f0b83f; }
  .turtle-btn:disabled { opacity: 0.6; cursor: default; }
  .play-status { margin-top: 14px; font-size: 13.5px; color: var(--text-secondary); }
  .transcript-reveal { margin-top: 16px; font-size: 12.5px; color: var(--text-muted); display: none; }
  .transcript-reveal.show { display: block; }

  .q-block { padding: 18px 20px; margin-bottom: 14px; }
  .q-text { font-size: 14.5px; margin-bottom: 12px; }
  .option-inline { display: block; width: 100%; text-align: left; padding: 10px 14px; margin-bottom: 8px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); color: var(--text-primary); font-size: 13.5px; }
  .option-inline.selected { border-color: var(--accent-blue); background: rgba(79,105,251,0.12); }
  .short-answer-input { width: 100%; padding: 10px 14px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); color: var(--text-primary); font-size: 13.5px; outline: none; }

  .result-summary { padding: 30px; text-align: center; margin-bottom: 20px; }
  .result-score { font-size: 40px; font-family: var(--font-display); }
  .review-line { font-size: 13px; margin-top: 6px; text-align: left; }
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
      <h1>Listening</h1>
      <p>Listen carefully, then answer the questions.</p>
    </div>
    <div class="clip-list" id="clipList"><div class="loading">Loading clips…</div></div>
  </div>

  <div id="listenView">
    <div class="player-box glass-card">
      <div class="player-controls">
        <div class="speed-control">
          <button class="play-btn" id="playBtn" title="Normal speed (1.0x)">▶</button>
          <span class="speed-label">Normal <span class="rate">1.0x</span></span>
        </div>
        <div class="speed-control">
          <button class="turtle-btn" id="turtleBtn" title="Slow speech (0.5x)">🐢</button>
          <span class="speed-label">🐢 Slow <span class="rate">0.5x</span></span>
        </div>
      </div>
      <div class="play-status" id="playStatus">Tap play to listen</div>
      <div class="transcript-reveal" id="transcriptReveal"></div>
    </div>
    <div id="questionsArea"></div>
    <div style="text-align:right; margin-top:10px;">
      <button class="btn btn-primary" id="submitListeningBtn">Submit Answers</button>
    </div>
    <div id="resultArea"></div>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let currentListeningId = null;
let currentQuestions = [];
let currentTranscript = '';

async function loadClips() {
  const res = await apiCall('../api/listening.php');
  if (!res.success) { showToast('Failed to load clips.', 'error'); return; }
  document.getElementById('clipList').innerHTML = res.clips.map(c => `
    <div class="clip-card glass-card" data-id="${c.id}">
      <div class="clip-title">🎧 ${c.title}</div>
      <span class="level-badge">${c.level}</span>
    </div>
  `).join('');
  document.querySelectorAll('.clip-card').forEach(card => {
    card.addEventListener('click', () => openClip(Number(card.dataset.id)));
  });
}

async function openClip(id) {
  const res = await apiCall(`../api/listening.php?id=${id}`);
  if (!res.success) { showToast('Failed to load clip.', 'error'); return; }

  currentListeningId = id;
  currentQuestions = res.questions;
  currentTranscript = res.clip.transcript;

  document.getElementById('listView').style.display = 'none';
  document.getElementById('listenView').style.display = 'block';
  document.getElementById('resultArea').innerHTML = '';
  document.getElementById('playStatus').textContent = 'Tap play to listen';
  document.getElementById('transcriptReveal').classList.remove('show');

  document.getElementById('questionsArea').innerHTML = res.questions.map((q, i) => {
    if (q.question_type === 'short_answer' || q.question_type === 'fill_blank') {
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

function playTranscript(rate, btn) {
  if (!window.speechSynthesis) { showToast('Voice playback is not supported in this browser.', 'error'); return; }
  window.speechSynthesis.cancel();
  const utterance = new SpeechSynthesisUtterance(currentTranscript);
  utterance.lang = 'en-IN';
  utterance.rate = rate; // actual playbackRate-equivalent for speech synthesis: 1.0 = normal, 0.5 = turtle/slow
  document.getElementById('playStatus').textContent = rate < 1 ? 'Playing slowly (0.5x)…' : 'Playing (1.0x)…';
  if (btn) btn.classList.add('speaking');
  utterance.onend = utterance.onerror = () => {
    document.getElementById('playStatus').textContent = 'Tap play to listen again';
    if (btn) btn.classList.remove('speaking');
  };
  window.speechSynthesis.speak(utterance);
}

// Normal — always plays at exactly 1.0x.
document.getElementById('playBtn').addEventListener('click', () => {
  playTranscript(1.0, document.getElementById('playBtn'));
});

// 🐢 Turtle — always plays at exactly 0.5x. Two distinct, fixed speeds only: 1.0x and 0.5x.
document.getElementById('turtleBtn').addEventListener('click', () => {
  playTranscript(0.5, document.getElementById('turtleBtn'));
});

document.getElementById('submitListeningBtn').addEventListener('click', async () => {
  const answers = currentQuestions.map(q => {
    if (q.question_type === 'short_answer' || q.question_type === 'fill_blank') {
      const input = document.querySelector(`.short-answer-input[data-qid="${q.id}"]`);
      return { question_id: q.id, answer_text: input ? input.value.trim() : '' };
    }
    const selected = document.querySelector(`.option-inline.selected[data-qid="${q.id}"]`);
    return { question_id: q.id, answer_text: selected ? selected.dataset.text : '' };
  });

  const res = await apiCall('../api/listening.php', 'POST', { listening_id: currentListeningId, answers });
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
      <div style="margin-top:16px;">${lines}</div>
    </div>
  `;
  document.getElementById('transcriptReveal').classList.add('show');
  document.getElementById('transcriptReveal').textContent = 'Transcript: ' + currentTranscript;
  document.getElementById('resultArea').scrollIntoView({ behavior: 'smooth' });
});

document.getElementById('topBack').addEventListener('click', () => {
  if (document.getElementById('listenView').style.display === 'block') {
    window.speechSynthesis?.cancel();
    document.getElementById('listenView').style.display = 'none';
    document.getElementById('listView').style.display = 'block';
  } else {
    window.location.href = 'dashboard.php';
  }
});

loadClips();
</script>
</body>
</html>
