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
<title>Grammar — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); display: inline-flex; align-items: center; gap: 6px; }

  .gm-wrap { max-width: 1100px; margin: 0 auto; padding: 40px 24px 80px; }
  .gm-header { margin-bottom: 28px; }
  .gm-header h1 { font-size: 28px; }
  .gm-header p { color: var(--text-secondary); margin-top: 6px; font-size: 14px; }

  .breadcrumb { font-size: 13px; color: var(--text-muted); margin-bottom: 20px; display: none; }
  .breadcrumb a { color: var(--accent-blue); }
  .breadcrumb.show { display: block; }

  .topic-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 16px;
  }
  .topic-card {
    padding: 22px; cursor: pointer; transition: transform 0.15s ease;
    display: flex; flex-direction: column; gap: 10px;
  }
  .topic-card:hover { transform: translateY(-3px); }
  .topic-num {
    font-family: var(--font-display); font-size: 12px; font-weight: 700;
    color: var(--accent-violet); letter-spacing: 0.05em;
  }
  .topic-name { font-weight: 600; font-size: 15.5px; }
  .topic-tamil { font-size: 12.5px; color: var(--text-muted); }
  .topic-desc { font-size: 12.5px; color: var(--text-secondary); line-height: 1.4; }
  .topic-badge {
    align-self: flex-start; font-size: 10.5px; padding: 3px 10px; border-radius: 999px;
    background: rgba(139,63,243,0.15); color: var(--accent-violet); font-weight: 600;
  }

  #subLessonsView { display: none; }
  .sublesson-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 14px; }
  .sublesson-card { padding: 18px; cursor: pointer; display: flex; align-items: center; gap: 12px; }
  .sublesson-order {
    width: 34px; height: 34px; border-radius: 10px; flex: 0 0 auto;
    background: var(--gradient-glow); display: flex; align-items: center; justify-content: center;
    font-family: var(--font-display); font-weight: 700; font-size: 13px;
  }
  .sublesson-title { font-size: 14px; font-weight: 600; }
  .sublesson-tamil { font-size: 11.5px; color: var(--text-muted); }

  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="dashboard.php" class="back-link">← Dashboard</a>
</div>

<div class="gm-wrap">
  <div class="breadcrumb" id="breadcrumb"><a href="#" id="backToTopics">Grammar</a> <span id="breadcrumbCurrent"></span></div>

  <div id="topicsView">
    <div class="gm-header">
      <h1>Grammar</h1>
      <p>21 topics to build a complete foundation in English grammar.</p>
    </div>
    <div class="topic-grid" id="topicGrid">
      <div class="loading">Loading topics…</div>
    </div>
  </div>

  <div id="subLessonsView">
    <div class="gm-header">
      <h1 id="subLessonsTitle"></h1>
      <p id="subLessonsTamil"></p>
    </div>
    <div class="sublesson-grid" id="subLessonGrid"></div>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script>
async function loadTopics() {
  const res = await apiCall('../api/grammar_topics.php');
  if (!res.success) { showToast('Failed to load grammar topics.', 'error'); return; }

  const grid = document.getElementById('topicGrid');
  grid.innerHTML = res.topics.map(t => `
    <div class="topic-card glass-card" data-slug="${t.slug}" data-has-sub="${t.has_sublessons}">
      <div class="topic-num">TOPIC ${String(t.display_order).padStart(2, '0')}</div>
      <div>
        <div class="topic-name">${t.name}</div>
        <div class="topic-tamil">${t.tamil_name || ''}</div>
      </div>
      <div class="topic-desc">${t.short_description || ''}</div>
      ${t.has_sublessons == 1 ? `<div class="topic-badge">12 Lessons</div>` : ''}
    </div>
  `).join('');

  grid.querySelectorAll('.topic-card').forEach(card => {
    card.addEventListener('click', () => openTopic(card.dataset.slug, card.dataset.hasSub === '1'));
  });
}

async function openTopic(slug, hasSub) {
  const res = await apiCall(`../api/grammar_topics.php?topic=${encodeURIComponent(slug)}`);
  if (!res.success) { showToast('Failed to load topic.', 'error'); return; }

  if (!hasSub && res.lessons.length === 1) {
    // Single-lesson topic: go straight to the lesson
    window.location.href = `grammar_lesson.php?topic=${slug}&lesson=${res.lessons[0].slug}`;
    return;
  }

  // Multi-lesson topic (Tenses): show sub-lesson picker
  document.getElementById('topicsView').style.display = 'none';
  document.getElementById('subLessonsView').style.display = 'block';
  document.getElementById('breadcrumb').classList.add('show');
  document.getElementById('breadcrumbCurrent').textContent = '/ ' + res.topic.name;

  document.getElementById('subLessonsTitle').textContent = res.topic.name;
  document.getElementById('subLessonsTamil').textContent = res.topic.tamil_name || '';

  const grid = document.getElementById('subLessonGrid');
  grid.innerHTML = res.lessons.map((l, i) => `
    <div class="sublesson-card glass-card" data-lesson="${l.slug}">
      <div class="sublesson-order">${i + 1}</div>
      <div>
        <div class="sublesson-title">${l.title}</div>
        <div class="sublesson-tamil">${l.tamil_title || ''}</div>
      </div>
    </div>
  `).join('');

  grid.querySelectorAll('.sublesson-card').forEach(card => {
    card.addEventListener('click', () => {
      window.location.href = `grammar_lesson.php?topic=${slug}&lesson=${card.dataset.lesson}`;
    });
  });
}

document.getElementById('backToTopics').addEventListener('click', (e) => {
  e.preventDefault();
  document.getElementById('subLessonsView').style.display = 'none';
  document.getElementById('topicsView').style.display = 'block';
  document.getElementById('breadcrumb').classList.remove('show');
});

loadTopics();
</script>
</body>
</html>
