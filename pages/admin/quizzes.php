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
<title>Admin — Quizzes — SpeakWise</title>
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
  .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
  .toolbar h2 { font-size: 22px; }

  .row-card { padding: 16px 18px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; gap: 14px; cursor: pointer; }
  .row-title { font-weight: 600; font-size: 14.5px; }
  .row-sub { font-size: 12px; color: var(--text-muted); margin-top: 3px; }
  .type-tag { font-size: 11px; padding: 3px 10px; border-radius: 999px; background: rgba(79,105,251,0.15); color: var(--accent-blue); text-transform: capitalize; }
  .action-btn { font-size: 12px; padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-glass); background: var(--surface); color: var(--text-secondary); cursor: pointer; }
  .action-btn.danger:hover { color: var(--error); border-color: rgba(248,113,113,0.4); }

  #detailView { display: none; }
  .back-btn { font-size: 13px; color: var(--accent-blue); cursor: pointer; margin-bottom: 16px; display: inline-block; }
  .quiz-form { padding: 22px; margin-bottom: 20px; }
  .field select, .field input { width: 100%; padding: 12px 14px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); color: var(--text-primary); }

  .q-row { padding: 16px 18px; margin-bottom: 10px; }
  .q-row-top { display: flex; justify-content: space-between; align-items: flex-start; }
  .warn-note { font-size: 12.5px; color: var(--text-muted); margin-bottom: 12px; }

  .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.6); display: none; align-items: center; justify-content: center; z-index: 100; padding: 20px; }
  .modal-overlay.show { display: flex; }
  .modal-box { padding: 28px; max-width: 520px; width: 100%; max-height: 85vh; overflow-y: auto; }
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
    <a href="quizzes.php" class="active">Quizzes</a>
    <a href="picture_description.php">Pictures</a>
    <a href="grammar.php">Grammar</a>
    <a href="settings.php">Settings</a>
    <a href="../dashboard.php" class="back-link">← Exit Admin</a>
  </div>
</div>

<div class="wrap">
  <div id="listView">
    <div class="toolbar"><h2>Quizzes</h2><button class="btn btn-primary" id="addQuizBtn">+ Add Quiz</button></div>
    <div id="quizList"><div class="loading">Loading…</div></div>
  </div>

  <div id="detailView">
    <span class="back-btn" id="backToList">← Back to Quizzes</span>
    <div class="quiz-form glass-card" id="quizForm"></div>
    <div class="toolbar"><h2>Questions (max 6)</h2><button class="btn btn-primary" id="addQuestionBtn">+ Add Question</button></div>
    <div class="warn-note">Every quiz in SpeakWise uses a fixed 6-question format.</div>
    <div id="questionList"></div>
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
let currentQuizId = null;
let editingQuestionId = null;
let currentTopics = [];

async function loadQuizzes() {
  const res = await apiCall('../../api/admin/quizzes.php?action=list');
  if (!res.success) return;
  document.getElementById('quizList').innerHTML = res.quizzes.map(q => `
    <div class="row-card glass-card" data-id="${q.id}">
      <div><div class="row-title">${q.title}</div><div class="row-sub">${q.question_count} / 6 questions</div></div>
      <span class="type-tag">${q.quiz_type}</span>
    </div>
  `).join('') || '<div class="loading">No quizzes yet.</div>';

  document.querySelectorAll('#quizList .row-card').forEach(card => {
    card.addEventListener('click', () => openQuiz(Number(card.dataset.id)));
  });
}

document.getElementById('addQuizBtn').addEventListener('click', () => openQuiz(null));

async function openQuiz(id) {
  document.getElementById('listView').style.display = 'none';
  document.getElementById('detailView').style.display = 'block';
  currentQuizId = id;

  let quiz = { title: '', quiz_type: 'mixed', related_topic_id: null };
  let questions = [];
  if (id) {
    const res = await apiCall(`../../api/admin/quizzes.php?action=detail&id=${id}`);
    if (res.success) { quiz = res.quiz; questions = res.questions; currentTopics = res.topics; }
  } else {
    const res = await apiCall(`../../api/admin/quizzes.php?action=detail&id=0`);
    if (res.success) currentTopics = res.topics;
  }

  document.getElementById('quizForm').innerHTML = `
    <div class="field"><label>Title</label><input type="text" id="qzTitle" value="${quiz.title.replace(/"/g,'&quot;')}"></div>
    <div class="field"><label>Type</label>
      <select id="qzType">
        ${['grammar','vocabulary','mixed','topic'].map(t => `<option value="${t}" ${quiz.quiz_type===t?'selected':''}>${t}</option>`).join('')}
      </select>
    </div>
    <div class="field"><label>Related Grammar Topic (optional, for "topic" type)</label>
      <select id="qzTopic">
        <option value="">— None —</option>
        ${currentTopics.map(t => `<option value="${t.id}" ${quiz.related_topic_id==t.id?'selected':''}>${t.name}</option>`).join('')}
      </select>
    </div>
    <div style="display:flex; gap:10px; margin-top:10px;">
      <button class="btn btn-primary" id="saveQuizBtn">Save Quiz</button>
      ${id ? '<button class="btn btn-ghost" id="deleteQuizBtn" style="color:var(--error);">Delete Quiz</button>' : ''}
    </div>
  `;

  document.getElementById('saveQuizBtn').addEventListener('click', async () => {
    const res = await apiCall('../../api/admin/quizzes.php', 'POST', {
      action: 'save_quiz', id: currentQuizId, title: document.getElementById('qzTitle').value,
      quiz_type: document.getElementById('qzType').value, related_topic_id: document.getElementById('qzTopic').value,
    });
    if (res.success) { showToast('Saved.'); openQuiz(res.id); } else showToast(res.message, 'error');
  });

  document.getElementById('deleteQuizBtn')?.addEventListener('click', async () => {
    if (!confirm('Delete this quiz and all its questions?')) return;
    await apiCall('../../api/admin/quizzes.php', 'POST', { action: 'delete_quiz', id });
    backToList();
  });

  renderQuestions(questions);
}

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
      await apiCall('../../api/admin/quizzes.php', 'POST', { action: 'delete_question', id: Number(btn.dataset.delete) });
      openQuiz(currentQuizId);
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
  const res = await apiCall('../../api/admin/quizzes.php', 'POST', {
    action: 'save_question', id: editingQuestionId, quiz_id: currentQuizId,
    question_order: form.question_order.value, question_text: form.question_text.value,
    option_a: form.option_a.value, option_b: form.option_b.value, option_c: form.option_c.value, option_d: form.option_d.value,
    correct_option: form.correct_option.value, explanation: form.explanation.value,
  });
  if (res.success) { document.getElementById('qModal').classList.remove('show'); showToast('Saved.'); openQuiz(currentQuizId); }
  else showToast(res.message, 'error');
});

function backToList() {
  document.getElementById('detailView').style.display = 'none';
  document.getElementById('listView').style.display = 'block';
  loadQuizzes();
}
document.getElementById('backToList').addEventListener('click', backToList);

loadQuizzes();
</script>
</body>
</html>
