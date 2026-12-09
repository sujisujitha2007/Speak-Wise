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
<title>Homophones — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 800px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header h1 { font-size: 28px; margin-bottom: 6px; }
  .page-header p { color: var(--text-secondary); font-size: 14px; margin-bottom: 20px; }

  .search-row { margin-bottom: 22px; }
  .search-row input {
    width: 100%; padding: 13px 18px; border-radius: var(--radius-sm);
    background: var(--surface); border: 1px solid var(--border-glass);
    color: var(--text-primary); font-size: 14.5px; outline: none;
  }
  .search-row input:focus { border-color: var(--accent-blue); }

  .pair-card { padding: 20px 22px; margin-bottom: 14px; }
  .pair-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
  .pair-words { display: flex; align-items: center; gap: 10px; font-size: 18px; font-weight: 700; }
  .pair-vs { font-size: 12px; color: var(--text-muted); font-weight: 400; }
  .star-btn { background: none; border: none; font-size: 20px; color: var(--text-muted); cursor: pointer; }
  .star-btn.active { color: #fbbf24; }

  .pair-body { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .word-col { padding: 14px 16px; border-radius: var(--radius-sm); background: var(--surface); border: 1px solid var(--border-glass); }
  .word-col .word-en { font-weight: 600; font-size: 15px; margin-bottom: 4px; }
  .word-col .word-ta { color: var(--accent-violet); font-size: 13px; margin-bottom: 8px; }
  .word-col .word-ex { font-size: 12.5px; color: var(--text-muted); line-height: 1.5; }
  .word-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
  .audio-btn {
    background: none; border: 1px solid var(--border-glass); border-radius: 999px;
    width: 30px; height: 30px; font-size: 13px; color: var(--accent-cyan); cursor: pointer;
    display: flex; align-items: center; justify-content: center; transition: background 0.15s ease; flex: 0 0 auto;
  }
  .audio-btn:hover { background: var(--surface-hover); }
  .audio-btn.speaking { background: var(--accent-cyan); color: var(--bg-void); }

  .no-results { text-align: center; color: var(--text-muted); padding: 40px 0; display: none; }
  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }

  @media (max-width: 560px) {
    .pair-body { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="dashboard.php" class="back-link">← Dashboard</a>
</div>

<div class="wrap">
  <div class="page-header">
    <h1>Homophones</h1>
    <p>50 word pairs that sound the same but have different meanings and spellings.</p>
  </div>

  <div class="search-row">
    <input type="text" id="searchInput" placeholder="Search a word, e.g. 'their' or 'sea'…">
  </div>

  <div id="pairList"><div class="loading">Loading homophones…</div></div>
  <div class="no-results" id="noResults">No matches found. Try another word.</div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let allPairs = [];

function escapeAttr(str) {
  return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;');
}

async function loadHomophones() {
  const res = await apiCall('../api/homophones.php');
  if (!res.success) { showToast('Failed to load homophones.', 'error'); return; }
  allPairs = res.homophones;
  renderPairs(allPairs);
}

function renderPairs(pairs) {
  const list = document.getElementById('pairList');
  const noResults = document.getElementById('noResults');

  if (!pairs.length) {
    list.innerHTML = '';
    noResults.style.display = 'block';
    return;
  }
  noResults.style.display = 'none';

  list.innerHTML = pairs.map(p => `
    <div class="pair-card glass-card">
      <div class="pair-top">
        <div class="pair-words">${p.word_one} <span class="pair-vs">sounds like</span> ${p.word_two}</div>
        <button class="star-btn ${p.is_favorite ? 'active' : ''}" data-id="${p.id}">★</button>
      </div>
      <div class="pair-body">
        <div class="word-col">
          <div class="word-head">
            <div class="word-en">${p.word_one}</div>
            <button class="audio-btn" data-speak="${escapeAttr(p.word_one)}" title="Listen to pronunciation">🔊</button>
          </div>
          <div class="word-ta">${p.word_one_tamil_meaning}</div>
          <div class="word-ex">"${p.word_one_example}"</div>
        </div>
        <div class="word-col">
          <div class="word-head">
            <div class="word-en">${p.word_two}</div>
            <button class="audio-btn" data-speak="${escapeAttr(p.word_two)}" title="Listen to pronunciation">🔊</button>
          </div>
          <div class="word-ta">${p.word_two_tamil_meaning}</div>
          <div class="word-ex">"${p.word_two_example}"</div>
        </div>
      </div>
    </div>
  `).join('');

  document.querySelectorAll('.star-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const favorited = await toggleFavorite('homophone', Number(btn.dataset.id));
      if (favorited !== null) btn.classList.toggle('active', favorited);
    });
  });

  document.querySelectorAll('.audio-btn').forEach(btn => {
    btn.addEventListener('click', () => speakText(btn.dataset.speak, 'en', btn));
  });
}

document.getElementById('searchInput').addEventListener('input', (e) => {
  const q = e.target.value.trim().toLowerCase();
  if (!q) { renderPairs(allPairs); return; }
  const filtered = allPairs.filter(p =>
    p.word_one.toLowerCase().includes(q) || p.word_two.toLowerCase().includes(q)
  );
  renderPairs(filtered);
});

loadHomophones();
</script>
</body>
</html>
