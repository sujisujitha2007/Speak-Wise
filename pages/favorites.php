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
<title>Favorites — SpeakWise</title>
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

  .filter-row { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 22px; }
  .filter-chip { padding: 8px 16px; border-radius: 999px; font-size: 13px; cursor: pointer; background: var(--surface); border: 1px solid var(--border-glass); color: var(--text-secondary); }
  .filter-chip.active { background: var(--gradient-main); color: #061018; font-weight: 600; border-color: transparent; }

  .fav-item { padding: 16px 18px; margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; gap: 14px; }
  .fav-main { flex: 1 1 auto; min-width: 0; }
  .fav-title { font-weight: 600; font-size: 15px; }
  .fav-subtitle { font-size: 13px; color: var(--accent-violet); margin-top: 2px; }
  .fav-detail { font-size: 12px; color: var(--text-muted); margin-top: 4px; }
  .type-tag { font-size: 10.5px; padding: 3px 10px; border-radius: 999px; background: rgba(79,105,251,0.15); color: var(--accent-blue); text-transform: capitalize; flex: 0 0 auto; }
  .remove-btn { background: none; border: none; color: var(--text-muted); font-size: 18px; cursor: pointer; flex: 0 0 auto; }
  .remove-btn:hover { color: var(--error); }

  .empty-state { text-align: center; color: var(--text-muted); padding: 50px 0; }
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
    <h1>Favorites</h1>
    <p>Everything you've starred, in one place.</p>
  </div>

  <div class="filter-row" id="filterRow">
    <div class="filter-chip active" data-type="all">All</div>
    <div class="filter-chip" data-type="vocabulary">Vocabulary</div>
    <div class="filter-chip" data-type="idiom">Idioms</div>
    <div class="filter-chip" data-type="phrase">Phrases</div>
    <div class="filter-chip" data-type="phrasal_verb">Phrasal Verbs</div>
    <div class="filter-chip" data-type="homophone">Homophones</div>
    <div class="filter-chip" data-type="grammar">Grammar</div>
  </div>

  <div id="favList"><div class="loading">Loading favorites…</div></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let allFavorites = [];

async function loadFavorites() {
  const res = await apiCall('../api/favorites.php?details=1');
  if (!res.success) { showToast('Failed to load favorites.', 'error'); return; }
  allFavorites = res.favorites;
  renderFavorites('all');
}

function renderFavorites(filterType) {
  const list = filterType === 'all' ? allFavorites : allFavorites.filter(f => f.item_type === filterType);
  const container = document.getElementById('favList');

  if (!list.length) {
    container.innerHTML = `<div class="empty-state">No favorites here yet. Tap ★ on anything you want to save.</div>`;
    return;
  }

  container.innerHTML = list.map(f => `
    <div class="fav-item glass-card" data-type="${f.item_type}" data-id="${f.item_id}">
      <div class="fav-main">
        <div class="fav-title">${f.title}</div>
        ${f.subtitle ? `<div class="fav-subtitle">${f.subtitle}</div>` : ''}
        ${f.detail ? `<div class="fav-detail">${f.detail}</div>` : ''}
      </div>
      <span class="type-tag">${f.item_type.replace('_', ' ')}</span>
      <button class="remove-btn" data-type="${f.item_type}" data-id="${f.item_id}" title="Remove">✕</button>
    </div>
  `).join('');

  container.querySelectorAll('.remove-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      await toggleFavorite(btn.dataset.type, Number(btn.dataset.id));
      allFavorites = allFavorites.filter(f => !(f.item_type === btn.dataset.type && f.item_id === Number(btn.dataset.id)));
      const activeChip = document.querySelector('.filter-chip.active');
      renderFavorites(activeChip ? activeChip.dataset.type : 'all');
      showToast('Removed from favorites.');
    });
  });
}

document.querySelectorAll('.filter-chip').forEach(chip => {
  chip.addEventListener('click', () => {
    document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
    chip.classList.add('active');
    renderFavorites(chip.dataset.type);
  });
});

loadFavorites();
</script>
</body>
</html>
