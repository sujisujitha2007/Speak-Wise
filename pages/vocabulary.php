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
<title>Vocabulary — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 1000px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header h1 { font-size: 28px; margin-bottom: 6px; }
  .page-header p { color: var(--text-secondary); font-size: 14px; margin-bottom: 28px; }

  .cat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 16px; }
  .cat-card { padding: 22px; cursor: pointer; text-align: center; transition: transform 0.15s ease; }
  .cat-card:hover { transform: translateY(-3px); }
  .cat-icon { font-size: 26px; margin-bottom: 10px; }
  .cat-name { font-weight: 600; font-size: 15px; }
  .cat-tamil { font-size: 12px; color: var(--text-muted); margin-top: 2px; }
  .cat-count { font-size: 11px; color: var(--accent-cyan); margin-top: 8px; }

  #wordsView { display: none; }
  .word-list { display: flex; flex-direction: column; gap: 10px; }
  .word-row {
    display: flex; align-items: center; justify-content: space-between;
    padding: 16px 20px;
  }
  .word-main { display: flex; align-items: baseline; gap: 16px; flex-wrap: wrap; }
  .word-en { font-weight: 600; font-size: 16px; }
  .word-ta { color: var(--accent-violet); font-size: 15px; }
  .word-example { font-size: 12.5px; color: var(--text-muted); margin-top: 4px; }
  .star-btn { background: none; border: none; font-size: 20px; color: var(--text-muted); cursor: pointer; flex: 0 0 auto; }
  .star-btn.active { color: #fbbf24; }
  .word-actions { display: flex; align-items: center; gap: 8px; flex: 0 0 auto; }
  .audio-btn {
    background: none; border: 1px solid var(--border-glass); border-radius: 999px;
    width: 34px; height: 34px; font-size: 15px; color: var(--accent-cyan); cursor: pointer;
    display: flex; align-items: center; justify-content: center; transition: background 0.15s ease;
  }
  .audio-btn:hover { background: var(--surface-hover); }
  .audio-btn.speaking { background: var(--accent-cyan); color: var(--bg-void); }

  .breadcrumb { font-size: 13px; color: var(--text-muted); margin-bottom: 16px; }
  .breadcrumb a { color: var(--accent-blue); }
  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="dashboard.php" class="back-link">← Dashboard</a>
</div>

<div class="wrap">
  <div id="categoriesView">
    <div class="page-header">
      <h1>Vocabulary</h1>
      <p>21 categories of everyday English words with Tamil meanings.</p>
    </div>
    <div class="cat-grid" id="catGrid"><div class="loading">Loading categories…</div></div>
  </div>

  <div id="wordsView">
    <div class="breadcrumb"><a href="#" id="backToCats">Vocabulary</a> / <span id="currentCatName"></span></div>
    <div class="page-header">
      <h1 id="catTitle"></h1>
      <p id="catTamil"></p>
    </div>
    <div class="word-list" id="wordList"></div>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script>
async function loadCategories() {
  const res = await apiCall('../api/vocabulary.php');
  if (!res.success) { showToast('Failed to load categories.', 'error'); return; }

  document.getElementById('catGrid').innerHTML = res.categories.map(c => `
    <div class="cat-card glass-card" data-slug="${c.slug}">
      <div class="cat-icon">📘</div>
      <div class="cat-name">${c.name}</div>
      <div class="cat-tamil">${c.tamil_name || ''}</div>
      <div class="cat-count">${c.word_count} words</div>
    </div>
  `).join('');

  document.querySelectorAll('.cat-card').forEach(card => {
    card.addEventListener('click', () => openCategory(card.dataset.slug));
  });
}

async function openCategory(slug) {
  const res = await apiCall(`../api/vocabulary.php?category=${encodeURIComponent(slug)}`);
  if (!res.success) { showToast('Failed to load words.', 'error'); return; }

  document.getElementById('categoriesView').style.display = 'none';
  document.getElementById('wordsView').style.display = 'block';
  document.getElementById('catTitle').textContent = res.category.name;
  document.getElementById('catTamil').textContent = res.category.tamil_name || '';
  document.getElementById('currentCatName').textContent = res.category.name;

  renderWords(res.words);
}

function escapeAttr(str) {
  return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;');
}

function renderWords(words) {
  document.getElementById('wordList').innerHTML = words.map(w => `
    <div class="word-row glass-card">
      <div class="word-main">
        <span class="word-en">${w.english_word}</span>
        <span class="word-ta">${w.tamil_word}</span>
        ${w.example_sentence_en ? `<div class="word-example" style="width:100%;">"${w.example_sentence_en}"</div>` : ''}
      </div>
      <div class="word-actions">
        <button class="audio-btn" data-speak="${escapeAttr(w.english_word)}" title="Listen to pronunciation">🔊</button>
        <button class="star-btn ${w.is_favorite ? 'active' : ''}" data-id="${w.id}">★</button>
      </div>
    </div>
  `).join('');

  document.querySelectorAll('.audio-btn').forEach(btn => {
    btn.addEventListener('click', () => speakText(btn.dataset.speak, 'en', btn));
  });

  document.querySelectorAll('.star-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const favorited = await toggleFavorite('vocabulary', Number(btn.dataset.id));
      if (favorited !== null) btn.classList.toggle('active', favorited);
    });
  });
}

document.getElementById('backToCats').addEventListener('click', (e) => {
  e.preventDefault();
  document.getElementById('wordsView').style.display = 'none';
  document.getElementById('categoriesView').style.display = 'block';
});

loadCategories().then(() => {
  const preselect = new URLSearchParams(window.location.search).get('category');
  if (preselect) openCategory(preselect);
});
</script>
</body>
</html>
