<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
requireAdmin(false);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('sw_theme') || 'dark');</script>
<title>Admin — Grammar — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .admin-nav { display: flex; gap: 8px; flex-wrap: wrap; }
  .admin-nav a { font-size: 13px; padding: 8px 14px; border-radius: 10px; background: var(--surface); border: 1px solid var(--border-glass); color: var(--text-secondary); }
  .admin-nav a.active { background: var(--gradient-main); color: #061018; font-weight: 600; border-color: transparent; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 900px; margin: 0 auto; padding: 40px 24px 100px; }
  .breadcrumb { font-size: 13px; color: var(--text-muted); margin-bottom: 18px; }
  .breadcrumb a { color: var(--accent-blue); cursor: pointer; }
  .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
  .toolbar h2 { font-size: 22px; }
  .note { font-size: 12.5px; color: var(--text-muted); margin-bottom: 18px; }

  .topic-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px; }
  .topic-card { padding: 18px; cursor: pointer; }
  .topic-title { font-weight: 600; font-size: 14.5px; }
  .topic-sub { font-size: 12px; color: var(--text-muted); margin-top: 4px; }
  .edit-icon { float: right; font-size: 13px; color: var(--accent-blue); }

  .row-card { padding: 16px 18px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; gap: 14px; cursor: pointer; }
  .row-title { font-weight: 600; font-size: 14.5px; }
  .row-sub { font-size: 12px; color: var(--text-muted); margin-top: 3px; }
  .action-btn { font-size: 12px; padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-glass); background: var(--surface); color: var(--text-secondary); cursor: pointer; }
  .action-btn.danger:hover { color: var(--error); border-color: rgba(248,113,113,0.4); }

  .lesson-form .field { margin-bottom: 14px; }
  .lesson-form label { display: block; font-size: 12.5px; color: var(--text-secondary); margin-bottom: 5px; }
  .lesson-form input, .lesson-form textarea, .lesson-form select {
    width: 100%; padding: 10px 14px; background: var(--surface); border: 1px solid var(--border-glass);
    border-radius: var(--radius-sm); color: var(--text-primary); font-size: 13.5px; font-family: var(--font-body);
  }
  .lesson-form textarea { resize: vertical; }
  .lesson-form .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
  .section-divider { font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--accent-cyan); margin: 22px 0 12px; font-weight: 700; }
  .form-card { padding: 24px; margin-bottom: 20px; }

  .q-row { padding: 14px 16px; margin-bottom: 10px; }
  .q-row-top { display: flex; justify-content: space-between; align-items: flex-start; }

  .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.6); display: none; align-items: center; justify-content: center; z-index: 100; padding: 20px; }
  .modal-overlay.show { display: flex; }
  .modal-box { padding: 28px; max-width: 480px; width: 100%; max-height: 85vh; overflow-y: auto; }
  .modal-box input, .modal-box select, .modal-box textarea { width: 100%; padding: 10px 14px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); color: var(--text-primary); font-size: 13.5px; margin-bottom: 12px; }
  .modal-actions { display: flex; gap: 10px; justify-content: flex-end; }

  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise Admin</div>
  <div class="admin-nav">
    <a href="index.php">Dashboard</a>
    <a href="users.php">Users</a>
    <a href="content.php">Content</a>
    <a href="reading.php">Reading</a>
    <a href="listening.php">Listening</a>
    <a href="quizzes.php">Quizzes</a>
    <a href="picture_description.php">Pictures</a>
    <a href="grammar.php" class="active">Grammar</a>
    <a href="settings.php">Settings</a>
    <a href="../dashboard.php" class="back-link">← Exit Admin</a>
  </div>
</div>

<div class="wrap">
  <div class="breadcrumb" id="breadcrumb"></div>

  <div id="topicsView">
    <div class="toolbar"><h2>Grammar Topics</h2></div>
    <div class="note">The 21 topics themselves are fixed by design — you can edit their name, Tamil name, description, icon, and order, but not add or remove topics.</div>
    <div class="topic-grid" id="topicGrid"><div class="loading">Loading…</div></div>
  </div>

  <div id="lessonsView" style="display:none;">
    <div class="toolbar"><h2 id="lessonsTitle"></h2><button class="btn btn-primary" id="addLessonBtn">+ Add Lesson</button></div>
    <div id="lessonList"></div>
  </div>

  <div id="lessonEditView" style="display:none;">
    <div class="form-card glass-card">
      <form class="lesson-form" id="lessonForm"></form>
      <div style="display:flex; gap:10px; margin-top:16px;">
        <button class="btn btn-primary" id="saveLessonBtn">Save Lesson</button>
        <button class="btn btn-ghost" id="deleteLessonBtn" style="color:var(--error); display:none;">Delete Lesson</button>
      </div>
    </div>
    <div id="quizSection" style="display:none;">
      <div class="toolbar"><h2>Quiz Questions (max 6)</h2><button class="btn btn-primary" id="addQuestionBtn">+ Add Question</button></div>
      <div id="questionList"></div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="topicModal">
  <div class="modal-box glass-card">
    <h3 style="margin-bottom:16px;">Edit Topic</h3>
    <form id="topicForm">
      <input type="text" name="name" placeholder="Topic Name">
      <input type="text" name="tamil_name" placeholder="Tamil Name">
      <textarea name="short_description" placeholder="Short Description" rows="2"></textarea>
      <input type="text" name="icon" placeholder="Icon name (e.g. book-open)">
      <input type="number" name="display_order" placeholder="Display Order">
    </form>
    <div class="modal-actions">
      <button class="btn btn-ghost" id="cancelTopicModal">Cancel</button>
      <button class="btn btn-primary" id="saveTopicModal">Save</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="qModal">
  <div class="modal-box glass-card">
    <h3 style="margin-bottom:16px;">Question</h3>
    <form id="qForm">
      <input type="number" name="question_order" placeholder="Order (1-6)" min="1" max="6">
      <textarea name="question_text" placeholder="Question text" rows="2"></textarea>
      <input type="text" name="option_a" placeholder="Option A">
      <input type="text" name="option_b" placeholder="Option B">
      <input type="text" name="option_c" placeholder="Option C (optional)">
      <input type="text" name="option_d" placeholder="Option D (optional)">
      <select name="correct_option">
        <option value="a">Correct: A</option><option value="b">Correct: B</option>
        <option value="c">Correct: C</option><option value="d">Correct: D</option>
      </select>
      <textarea name="explanation" placeholder="Explanation" rows="2"></textarea>
    </form>
    <div class="modal-actions">
      <button class="btn btn-ghost" id="cancelQModal">Cancel</button>
      <button class="btn btn-primary" id="saveQModal">Save</button>
    </div>
  </div>
</div>

<script src="../../assets/js/common.js"></script>
<script>
let currentTopicId = null;
let currentTopicName = '';
let currentLessonId = null;
let editingTopicId = null;
let editingQuestionId = null;

async function loadTopics() {
  const res = await apiCall('../../api/admin/grammar.php?action=list_topics');
  if (!res.success) return;

  document.getElementById('topicGrid').innerHTML = res.topics.map(t => `
    <div class="topic-card glass-card">
      <span class="edit-icon" data-edit-topic="${t.id}">✎</span>
      <div class="topic-title" data-open-topic="${t.id}" data-name="${t.name}">${t.name}</div>
      <div class="topic-sub">${t.lesson_count} lesson${t.lesson_count == 1 ? '' : 's'}</div>
    </div>
  `).join('');

  document.querySelectorAll('[data-open-topic]').forEach(el => {
    el.addEventListener('click', () => openTopicLessons(Number(el.dataset.openTopic), el.dataset.name));
  });
  document.querySelectorAll('[data-edit-topic]').forEach(el => {
    el.addEventListener('click', (e) => { e.stopPropagation(); openTopicModal(res.topics.find(t => t.id === Number(el.dataset.editTopic))); });
  });
}

function openTopicModal(t) {
  editingTopicId = t.id;
  const form = document.getElementById('topicForm');
  form.name.value = t.name; form.tamil_name.value = t.tamil_name || '';
  form.short_description.value = t.short_description || ''; form.icon.value = t.icon || '';
  form.display_order.value = t.display_order;
  document.getElementById('topicModal').classList.add('show');
}
document.getElementById('cancelTopicModal').addEventListener('click', () => document.getElementById('topicModal').classList.remove('show'));
document.getElementById('saveTopicModal').addEventListener('click', async () => {
  const form = document.getElementById('topicForm');
  const res = await apiCall('../../api/admin/grammar.php', 'POST', {
    action: 'save_topic', id: editingTopicId, name: form.name.value, tamil_name: form.tamil_name.value,
    short_description: form.short_description.value, icon: form.icon.value, display_order: form.display_order.value,
  });
  if (res.success) { document.getElementById('topicModal').classList.remove('show'); showToast('Saved.'); loadTopics(); }
});

async function openTopicLessons(topicId, topicName) {
  currentTopicId = topicId; currentTopicName = topicName;
  document.getElementById('topicsView').style.display = 'none';
  document.getElementById('lessonsView').style.display = 'block';
  document.getElementById('lessonEditView').style.display = 'none';
  document.getElementById('lessonsTitle').textContent = topicName + ' — Lessons';
  document.getElementById('breadcrumb').innerHTML = `<a onclick="backToTopics()">Topics</a> / ${topicName}`;

  const res = await apiCall(`../../api/admin/grammar.php?action=list_lessons&topic_id=${topicId}`);
  if (!res.success) return;
  document.getElementById('lessonList').innerHTML = res.lessons.map(l => `
    <div class="row-card glass-card" data-id="${l.id}">
      <div><div class="row-title">${l.display_order}. ${l.title}</div><div class="row-sub">${l.tamil_title || ''}</div></div>
      <span class="action-btn">Edit →</span>
    </div>
  `).join('') || '<div class="loading">No lessons yet.</div>';

  document.querySelectorAll('#lessonList .row-card').forEach(card => {
    card.addEventListener('click', () => openLessonEdit(Number(card.dataset.id)));
  });
}

function backToTopics() {
  document.getElementById('lessonsView').style.display = 'none';
  document.getElementById('lessonEditView').style.display = 'none';
  document.getElementById('topicsView').style.display = 'block';
  document.getElementById('breadcrumb').innerHTML = '';
  loadTopics();
}

document.getElementById('addLessonBtn').addEventListener('click', () => openLessonEdit(null));

async function openLessonEdit(id) {
  currentLessonId = id;
  document.getElementById('lessonsView').style.display = 'none';
  document.getElementById('lessonEditView').style.display = 'block';
  document.getElementById('breadcrumb').innerHTML = `<a onclick="backToTopics()">Topics</a> / <a onclick="openTopicLessons(${currentTopicId}, '${currentTopicName}')">${currentTopicName}</a> / ${id ? 'Edit Lesson' : 'New Lesson'}`;

  let lesson = {
    slug: '', title: '', tamil_title: '', display_order: 0, explanation: '', when_to_use: '', when_not_to_use: '',
    structure_formula: '', structure_positive: '', structure_negative: '', structure_question: '',
    examples_positive: '[]', examples_negative: '[]', examples_question: '[]',
    tamil_explanation: '', common_mistakes: '[]', usage_tips: '', practice_content: '[]',
  };
  let questions = [];
  let hasQuiz = false;

  if (id) {
    const res = await apiCall(`../../api/admin/grammar.php?action=lesson_detail&id=${id}`);
    if (res.success) { lesson = res.lesson; questions = res.questions; hasQuiz = !!res.quiz; }
  }

  const f = document.getElementById('lessonForm');
  f.innerHTML = `
    <div class="grid2">
      <div class="field"><label>Title</label><input name="title" value="${(lesson.title||'').replace(/"/g,'&quot;')}"></div>
      <div class="field"><label>Tamil Title</label><input name="tamil_title" value="${lesson.tamil_title||''}"></div>
    </div>
    <div class="grid2">
      <div class="field"><label>Slug (URL-safe, unique per topic)</label><input name="slug" value="${lesson.slug||''}"></div>
      <div class="field"><label>Display Order</label><input type="number" name="display_order" value="${lesson.display_order||0}"></div>
    </div>
    <div class="field"><label>Explanation ("What is it?")</label><textarea name="explanation" rows="3">${lesson.explanation||''}</textarea></div>
    <div class="field"><label>When to Use</label><textarea name="when_to_use" rows="2">${lesson.when_to_use||''}</textarea></div>
    <div class="field"><label>When NOT to Use</label><textarea name="when_not_to_use" rows="2">${lesson.when_not_to_use||''}</textarea></div>

    <div class="section-divider">Structure</div>
    <div class="field"><label>Formula</label><input name="structure_formula" value="${lesson.structure_formula||''}"></div>
    <div class="grid2">
      <div class="field"><label>Positive</label><textarea name="structure_positive" rows="2">${lesson.structure_positive||''}</textarea></div>
      <div class="field"><label>Negative</label><textarea name="structure_negative" rows="2">${lesson.structure_negative||''}</textarea></div>
    </div>
    <div class="field"><label>Question</label><textarea name="structure_question" rows="2">${lesson.structure_question||''}</textarea></div>

    <div class="section-divider">Examples (JSON arrays of {"en": "...", "ta": "..."})</div>
    <div class="field"><label>Positive Examples</label><textarea name="examples_positive" rows="4">${lesson.examples_positive}</textarea></div>
    <div class="field"><label>Negative Examples</label><textarea name="examples_negative" rows="3">${lesson.examples_negative}</textarea></div>
    <div class="field"><label>Question Examples</label><textarea name="examples_question" rows="3">${lesson.examples_question}</textarea></div>

    <div class="section-divider">Tamil, Mistakes & Practice</div>
    <div class="field"><label>Tamil Explanation</label><textarea name="tamil_explanation" rows="2">${lesson.tamil_explanation||''}</textarea></div>
    <div class="field"><label>Common Mistakes (JSON array of {"wrong","correct","note"})</label><textarea name="common_mistakes" rows="4">${lesson.common_mistakes}</textarea></div>
    <div class="field"><label>Usage Tips</label><textarea name="usage_tips" rows="2">${lesson.usage_tips||''}</textarea></div>
    <div class="field"><label>Practice Content (JSON array of {"prompt","answer"})</label><textarea name="practice_content" rows="3">${lesson.practice_content}</textarea></div>
  `;

  document.getElementById('deleteLessonBtn').style.display = id ? 'inline-flex' : 'none';
  document.getElementById('quizSection').style.display = id ? 'block' : 'none';
  if (id) renderQuestions(questions);
}

document.getElementById('saveLessonBtn').addEventListener('click', async () => {
  const f = document.getElementById('lessonForm');
  const values = {};
  ['title','tamil_title','slug','display_order','explanation','when_to_use','when_not_to_use',
   'structure_formula','structure_positive','structure_negative','structure_question',
   'examples_positive','examples_negative','examples_question','tamil_explanation','common_mistakes',
   'usage_tips','practice_content'].forEach(name => { values[name] = f[name].value; });

  const res = await apiCall('../../api/admin/grammar.php', 'POST', {
    action: 'save_lesson', id: currentLessonId, topic_id: currentTopicId, ...values,
  });
  if (res.success) { showToast('Saved.'); openLessonEdit(res.id); }
  else showToast(res.message, 'error');
});

document.getElementById('deleteLessonBtn').addEventListener('click', async () => {
  if (!confirm('Delete this lesson and its quiz?')) return;
  await apiCall('../../api/admin/grammar.php', 'POST', { action: 'delete_lesson', id: currentLessonId });
  openTopicLessons(currentTopicId, currentTopicName);
});

function renderQuestions(questions) {
  document.getElementById('questionList').innerHTML = questions.map(q => `
    <div class="q-row glass-card">
      <div class="q-row-top">
        <div><div class="row-title">${q.question_order}. ${q.question_text}</div><div class="row-sub">Correct: ${q.correct_option.toUpperCase()}</div></div>
        <div style="display:flex; gap:8px;">
          <button class="action-btn" data-edit="${q.id}">Edit</button>
          <button class="action-btn danger" data-delete="${q.id}">Delete</button>
        </div>
      </div>
    </div>
  `).join('') || '<div class="loading">No questions yet.</div>';

  document.querySelectorAll('[data-edit]').forEach(btn => {
    btn.addEventListener('click', () => openQModal(questions.find(x => x.id === Number(btn.dataset.edit))));
  });
  document.querySelectorAll('[data-delete]').forEach(btn => {
    btn.addEventListener('click', async () => {
      if (!confirm('Delete this question?')) return;
      await apiCall('../../api/admin/grammar.php', 'POST', { action: 'delete_quiz_question', id: Number(btn.dataset.delete) });
      openLessonEdit(currentLessonId);
    });
  });
}

function openQModal(q) {
  editingQuestionId = q ? q.id : null;
  const form = document.getElementById('qForm');
  form.question_order.value = q?.question_order || '';
  form.question_text.value = q?.question_text || '';
  form.option_a.value = q?.option_a || ''; form.option_b.value = q?.option_b || '';
  form.option_c.value = q?.option_c || ''; form.option_d.value = q?.option_d || '';
  form.correct_option.value = q?.correct_option || 'a';
  form.explanation.value = q?.explanation || '';
  document.getElementById('qModal').classList.add('show');
}

document.getElementById('addQuestionBtn').addEventListener('click', () => openQModal(null));
document.getElementById('cancelQModal').addEventListener('click', () => document.getElementById('qModal').classList.remove('show'));
document.getElementById('saveQModal').addEventListener('click', async () => {
  const form = document.getElementById('qForm');
  const res = await apiCall('../../api/admin/grammar.php', 'POST', {
    action: 'save_quiz_question', id: editingQuestionId, lesson_id: currentLessonId,
    question_order: form.question_order.value, question_text: form.question_text.value,
    option_a: form.option_a.value, option_b: form.option_b.value, option_c: form.option_c.value, option_d: form.option_d.value,
    correct_option: form.correct_option.value, explanation: form.explanation.value,
  });
  if (res.success) { document.getElementById('qModal').classList.remove('show'); showToast('Saved.'); openLessonEdit(currentLessonId); }
  else showToast(res.message, 'error');
});

loadTopics();
</script>
</body>
</html>
