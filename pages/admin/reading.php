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
<title>Admin — Reading — SpeakWise</title>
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
  .level-tag { font-size: 11px; padding: 3px 10px; border-radius: 999px; background: rgba(139,63,243,0.15); color: var(--accent-violet); text-transform: capitalize; }
  .action-btn { font-size: 12px; padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-glass); background: var(--surface); color: var(--text-secondary); cursor: pointer; }
  .action-btn.danger:hover { color: var(--error); border-color: rgba(248,113,113,0.4); }

  #detailView { display: none; }
  .back-btn { font-size: 13px; color: var(--accent-blue); cursor: pointer; margin-bottom: 16px; display: inline-block; }
  .passage-form { padding: 22px; margin-bottom: 20px; }
  .passage-form textarea { width: 100%; min-height: 120px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); padding: 12px; color: var(--text-primary); font-size: 14px; font-family: var(--font-body); resize: vertical; }
  .field select { width: 100%; padding: 12px 14px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); color: var(--text-primary); }

  .q-row { padding: 16px 18px; margin-bottom: 10px; }
  .q-row-top { display: flex; justify-content: space-between; align-items: flex-start; }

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
    <a href="reading.php" class="active">Reading</a>
    <a href="listening.php">Listening</a>
    <a href="quizzes.php">Quizzes</a>
    <a href="picture_description.php">Pictures</a>
    <a href="grammar.php">Grammar</a>
    <a href="settings.php">Settings</a>
    <a href="../dashboard.php" class="back-link">← Exit Admin</a>
  </div>
</div>

<div class="wrap">
  <div id="listView">
    <div class="toolbar"><h2>Reading Passages</h2><button class="btn btn-primary" id="addPassageBtn">+ Add Passage</button></div>
    <div id="passageList"><div class="loading">Loading…</div></div>
  </div>

  <div id="detailView">
    <span class="back-btn" id="backToList">← Back to Passages</span>
    <div class="passage-form glass-card" id="passageForm"></div>
    <div class="toolbar"><h2>Questions</h2><button class="btn btn-primary" id="addQuestionBtn">+ Add Question</button></div>
    <div id="questionList"></div>
  </div>
</div>

<div class="modal-overlay" id="qModal">
  <div class="modal-box glass-card">
    <h3 id="qModalTitle" style="margin-bottom:16px;">Add Question</h3>
    <form id="qForm">
      <select name="question_type">
        <option value="mcq">Multiple Choice</option>
        <option value="short_answer">Short Answer</option>
        <option value="main_idea">Main Idea</option>
        <option value="detail">Detail</option>
      </select>
      <textarea name="question_text" placeholder="Question text" rows="2"></textarea>
      <input type="text" name="option_a" placeholder="Option A (leave blank for short answer)">
      <input type="text" name="option_b" placeholder="Option B">
      <input type="text" name="option_c" placeholder="Option C">
      <input type="text" name="option_d" placeholder="Option D">
      <input type="text" name="correct_answer" placeholder="Correct answer (exact text)">
    </form>
    <div class="modal-actions">
      <button class="btn btn-ghost" id="cancelQModal">Cancel</button>
      <button class="btn btn-primary" id="saveQModal">Save</button>
    </div>
  </div>
</div>

<script src="../../assets/js/common.js"></script>
<script>
let currentPassageId = null;
let editingQuestionId = null;

async function loadPassages() {
  const res = await apiCall('../../api/admin/reading.php?action=list');
  if (!res.success) return;
  document.getElementById('passageList').innerHTML = res.passages.map(p => `
    <div class="row-card glass-card" data-id="${p.id}">
      <div>
        <div class="row-title">${p.title}</div>
        <div class="row-sub">${p.question_count} questions</div>
      </div>
      <span class="level-tag">${p.level}</span>
    </div>
  `).join('') || '<div class="loading">No passages yet.</div>';

  document.querySelectorAll('#passageList .row-card').forEach(card => {
    card.addEventListener('click', () => openPassage(Number(card.dataset.id)));
  });
}

document.getElementById('addPassageBtn').addEventListener('click', () => openPassage(null));

async function openPassage(id) {
  document.getElementById('listView').style.display = 'none';
  document.getElementById('detailView').style.display = 'block';
  currentPassageId = id;

  let passage = { title: '', paragraph_text: '', level: 'beginner' };
  let questions = [];
  if (id) {
    const res = await apiCall(`../../api/admin/reading.php?action=detail&id=${id}`);
    if (res.success) { passage = res.passage; questions = res.questions; }
  }

  document.getElementById('passageForm').innerHTML = `
    <div class="field"><label>Title</label><input type="text" id="pTitle" value="${passage.title.replace(/"/g,'&quot;')}"></div>
    <div class="field"><label>Level</label>
      <select id="pLevel">
        <option value="beginner" ${passage.level==='beginner'?'selected':''}>Beginner</option>
        <option value="intermediate" ${passage.level==='intermediate'?'selected':''}>Intermediate</option>
        <option value="advanced" ${passage.level==='advanced'?'selected':''}>Advanced</option>
      </select>
    </div>
    <div class="field"><label>Passage Text</label><textarea id="pText">${passage.paragraph_text}</textarea></div>
    <div style="display:flex; gap:10px; margin-top:10px;">
      <button class="btn btn-primary" id="savePassageBtn">Save Passage</button>
      ${id ? '<button class="btn btn-ghost" id="deletePassageBtn" style="color:var(--error);">Delete Passage</button>' : ''}
    </div>
  `;

  document.getElementById('savePassageBtn').addEventListener('click', async () => {
    const res = await apiCall('../../api/admin/reading.php', 'POST', {
      action: 'save_passage', id: currentPassageId,
      title: document.getElementById('pTitle').value, paragraph_text: document.getElementById('pText').value,
      level: document.getElementById('pLevel').value,
    });
    if (res.success) { currentPassageId = res.id; showToast('Saved.'); openPassage(res.id); }
    else showToast(res.message, 'error');
  });

  document.getElementById('deletePassageBtn')?.addEventListener('click', async () => {
    if (!confirm('Delete this passage and all its questions?')) return;
    await apiCall('../../api/admin/reading.php', 'POST', { action: 'delete_passage', id });
    backToList();
  });

  renderQuestions(questions);
}

function renderQuestions(questions) {
  document.getElementById('questionList').innerHTML = questions.map(q => `
    <div class="q-row glass-card">
      <div class="q-row-top">
        <div>
          <div class="row-title">${q.question_text}</div>
          <div class="row-sub">${q.question_type} · Correct: ${q.correct_answer}</div>
        </div>
        <div style="display:flex; gap:8px;">
          <button class="action-btn" data-edit="${q.id}">Edit</button>
          <button class="action-btn danger" data-delete="${q.id}">Delete</button>
        </div>
      </div>
    </div>
  `).join('') || '<div class="loading">No questions yet.</div>';

  document.querySelectorAll('[data-edit]').forEach(btn => {
    btn.addEventListener('click', () => {
      const q = questions.find(x => x.id === Number(btn.dataset.edit));
      openQModal(q);
    });
  });
  document.querySelectorAll('[data-delete]').forEach(btn => {
    btn.addEventListener('click', async () => {
      if (!confirm('Delete this question?')) return;
      await apiCall('../../api/admin/reading.php', 'POST', { action: 'delete_question', id: Number(btn.dataset.delete) });
      openPassage(currentPassageId);
    });
  });
}

function openQModal(q) {
  editingQuestionId = q ? q.id : null;
  const form = document.getElementById('qForm');
  form.question_type.value = q?.question_type || 'mcq';
  form.question_text.value = q?.question_text || '';
  form.option_a.value = q?.option_a || '';
  form.option_b.value = q?.option_b || '';
  form.option_c.value = q?.option_c || '';
  form.option_d.value = q?.option_d || '';
  form.correct_answer.value = q?.correct_answer || '';
  document.getElementById('qModal').classList.add('show');
}

document.getElementById('addQuestionBtn').addEventListener('click', () => openQModal(null));
document.getElementById('cancelQModal').addEventListener('click', () => document.getElementById('qModal').classList.remove('show'));
document.getElementById('saveQModal').addEventListener('click', async () => {
  const form = document.getElementById('qForm');
  const res = await apiCall('../../api/admin/reading.php', 'POST', {
    action: 'save_question', id: editingQuestionId, reading_id: currentPassageId,
    question_type: form.question_type.value, question_text: form.question_text.value,
    option_a: form.option_a.value, option_b: form.option_b.value, option_c: form.option_c.value, option_d: form.option_d.value,
    correct_answer: form.correct_answer.value,
  });
  if (res.success) { document.getElementById('qModal').classList.remove('show'); showToast('Saved.'); openPassage(currentPassageId); }
  else showToast(res.message, 'error');
});

function backToList() {
  document.getElementById('detailView').style.display = 'none';
  document.getElementById('listView').style.display = 'block';
  loadPassages();
}
document.getElementById('backToList').addEventListener('click', backToList);

loadPassages();
</script>
</body>
</html>
