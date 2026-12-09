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
<title>Idioms — SpeakWise</title>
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
  .page-header p { color: var(--text-secondary); font-size: 14px; margin-bottom: 28px; }

  .item-card { padding: 22px 24px; margin-bottom: 16px; }
  .item-top { display: flex; align-items: flex-start; justify-content: space-between; cursor: pointer; }
  .item-title-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
  .item-title { font-size: 18px; font-weight: 600; }
  .type-badge {
    font-size: 10px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase;
    padding: 3px 9px; border-radius: 999px; flex: 0 0 auto;
  }
  .type-badge.idiom { background: rgba(139,63,243,0.18); color: var(--accent-violet); }
  .type-badge.phrasal_verb { background: rgba(79,105,251,0.18); color: var(--accent-blue); }
  .item-tamil { color: var(--accent-violet); font-size: 14px; margin-top: 4px; }
  .star-btn { background: none; border: none; font-size: 20px; color: var(--text-muted); cursor: pointer; flex: 0 0 auto; }
  .star-btn.active { color: #fbbf24; }
  .item-actions { display: flex; align-items: center; gap: 8px; flex: 0 0 auto; }
  .audio-btn {
    background: none; border: 1px solid var(--border-glass); border-radius: 999px;
    width: 34px; height: 34px; font-size: 15px; color: var(--accent-cyan); cursor: pointer;
    display: flex; align-items: center; justify-content: center; transition: background 0.15s ease;
  }
  .audio-btn:hover { background: var(--surface-hover); }
  .audio-btn.speaking { background: var(--accent-cyan); color: var(--bg-void); }
  .pronounce-row { font-size: 12.5px; color: var(--text-muted); margin-top: 6px; }

  .item-body { display: none; margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border-glass); }
  .item-body.show { display: block; }
  .item-meaning { font-size: 14.5px; line-height: 1.6; margin-bottom: 12px; }
  .item-label { font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--accent-cyan); margin-bottom: 8px; font-weight: 700; }
  .example-item { padding: 10px 14px; border-radius: var(--radius-sm); background: var(--surface); margin-bottom: 8px; font-size: 14px; }
  .example-ta { color: var(--text-muted); font-size: 12.5px; margin-top: 2px; }
  .uses-text { font-size: 13.5px; color: var(--text-secondary); margin-top: 12px; }
  .expand-hint { font-size: 12px; color: var(--text-muted); margin-top: 4px; }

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
    <h1>Idioms</h1>
    <p>Tap any idiom or phrasal verb to reveal its meaning, Tamil translation, and examples.</p>
  </div>
  <div id="idiomList"><div class="loading">Loading idioms…</div></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
function escapeAttr(str) {
  return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;');
}

async function loadIdioms() {
  const [idiomsRes, pvRes] = await Promise.all([
    apiCall('../api/idioms.php'),
    apiCall('../api/phrasal_verbs.php')
  ]);
  if (!idiomsRes.success && !pvRes.success) { showToast('Failed to load idioms.', 'error'); return; }

  const idiomItems = (idiomsRes.success ? idiomsRes.idioms : []).map(it => ({
    type: 'idiom',
    id: it.id,
    text: it.idiom_text,
    tamil_meaning: it.tamil_meaning,
    explanation: it.explanation,
    examples: it.examples,
    uses: it.uses,
    is_favorite: it.is_favorite,
  }));
  const pvItems = (pvRes.success ? pvRes.phrasal_verbs : []).map(it => ({
    type: 'phrasal_verb',
    id: it.id,
    text: it.phrasal_verb_text,
    tamil_meaning: it.tamil_meaning,
    explanation: it.explanation,
    examples: it.examples,
    uses: it.uses,
    is_favorite: it.is_favorite,
  }));

  // Same card, same toggle-on-tap behaviour as before — items are just merged
  // from two sources now, each tagged with its type for the badge below.
  const items = idiomItems.concat(pvItems);

  document.getElementById('idiomList').innerHTML = items.map(item => {
    const key = `${item.type}-${item.id}`;
    const badgeLabel = item.type === 'idiom' ? 'IDIOM' : 'PHRASAL VERB';
    return `
    <div class="item-card glass-card">
      <div class="item-top" data-toggle="${key}">
        <div>
          <div class="item-title-row">
            <div class="item-title">${item.text}</div>
            <span class="type-badge ${item.type}">${badgeLabel}</span>
          </div>
          <div class="item-tamil">${item.tamil_meaning}</div>
          <div class="pronounce-row">How to pronounce: ${item.text}</div>
          <div class="expand-hint">Tap to see meaning & examples</div>
        </div>
        <div class="item-actions">
          <button class="audio-btn" data-speak="${escapeAttr(item.text)}" title="Listen to pronunciation">🔊</button>
          <button class="star-btn ${item.is_favorite ? 'active' : ''}" data-type="${item.type}" data-id="${item.id}">★</button>
        </div>
      </div>
      <div class="item-body" id="body-${key}">
        <div class="item-label">Meaning</div>
        <div class="item-meaning">${item.explanation}</div>
        <div class="item-label">Examples</div>
        ${item.examples.map(ex => `
          <div class="example-item">
            <div>${ex.en}</div>
            ${ex.ta ? `<div class="example-ta">${ex.ta}</div>` : ''}
          </div>
        `).join('')}
        ${item.uses ? `<div class="uses-text">${item.uses}</div>` : ''}
      </div>
    </div>
  `;
  }).join('');

  document.querySelectorAll('.item-top').forEach(top => {
    top.addEventListener('click', (e) => {
      if (e.target.classList.contains('star-btn')) return;
      const key = top.dataset.toggle;
      document.getElementById('body-' + key).classList.toggle('show');
    });
  });

  document.querySelectorAll('.star-btn').forEach(btn => {
    btn.addEventListener('click', async (e) => {
      e.stopPropagation();
      const favorited = await toggleFavorite(btn.dataset.type, Number(btn.dataset.id));
      if (favorited !== null) btn.classList.toggle('active', favorited);
    });
  });

  document.querySelectorAll('.audio-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      speakText(btn.dataset.speak, 'en', btn);
    });
  });
}

loadIdioms();
</script>
</body>
</html>
