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
<title>Admin — Listening — SpeakWise</title>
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
  .clip-form { padding: 22px; margin-bottom: 20px; }
  .clip-form textarea { width: 100%; min-height: 100px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); padding: 12px; color: var(--text-primary); font-size: 14px; font-family: var(--font-body); resize: vertical; }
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
    <a href="reading.php">Reading</a>
    <a href="listening.php" class="active">Listening</a>
    <a href="quizzes.php">Quizzes</a>
    <a href="picture_description.php">Pictures</a>
    <a href="grammar.php">Grammar</a>
    <a href="settings.php">Settings</a>
    <a href="../dashboard.php" class="back-link">← Exit Admin</a>
  </div>
</div>

<div class="wrap">
  <div id="listView">
    <div class="toolbar"><h2>Listening Clips</h2><button class="btn btn-primary" id="addClipBtn">+ Add Clip</button></div>
    <div id="clipList"><div class="loading">Loading…</div></div>
  </div>

  <div id="detailView">
    <span class="back-btn" id="backToList">← Back to Clips</span>
    <div class="clip-form glass-card" id="clipForm"></div>
    <div class="toolbar"><h2>Questions</h2><button class="btn btn-primary" id="addQuestionBtn">+ Add Question</button></div>
    <div id="questionList"></div>
  </div>
</div>

<div class="modal-overlay" id="qModal">
  <div class="modal-box glass-card">
    <h3 style="margin-bottom:16px;">Question</h3>
    <form id="qForm">
      <select name="question_type">
        <option value="mcq">Multiple Choice</option>
        <option value="fill_blank">Fill in the Blank</option>
        <option value="short_answer">Short Answer</option>
      </select>
      <textarea name="question_text" placeholder="Question text" rows="2"></textarea>
      <input type="text" name="option_a" placeholder="Option A (leave blank if not MCQ)">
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
let currentClipId = null;
let editingQuestionId = null;

async function loadClips() {
  const res = await apiCall('../../api/admin/listening.php?action=list');
  if (!res.success) return;
  document.getElementById('clipList').innerHTML = res.clips.map(c => `
    <div class="row-card glass-card" data-id="${c.id}">
      <div><div class="row-title">🎧 ${c.title}</div><div class="row-sub">${c.question_count} questions</div></div>
      <span class="level-tag">${c.level}</span>
    </div>
  `).join('') || '<div class="loading">No clips yet.</div>';

  document.querySelectorAll('#clipList .row-card').forEach(card => {
    card.addEventListener('click', () => openClip(Number(card.dataset.id)));
  });
}

document.getElementById('addClipBtn').addEventListener('click', () => openClip(null));

async function openClip(id) {
  document.getElementById('listView').style.display = 'none';
  document.getElementById('detailView').style.display = 'block';
  currentClipId = id;

  let clip = { title: '', transcript: '', level: 'beginner' };
  let questions = [];
  if (id) {
    const res = await apiCall(`../../api/admin/listening.php?action=detail&id=${id}`);
    if (res.success) { clip = res.clip; questions = res.questions; }
  }

  document.getElementById('clipForm').innerHTML = `
    <div class="field"><label>Title</label><input type="text" id="cTitle" value="${clip.title.replace(/"/g,'&quot;')}"></div>
    <div class="field"><label>Level</label>
      <select id="cLevel">
        <option value="beginner" ${clip.level==='beginner'?'selected':''}>Beginner</option>
        <option value="intermediate" ${clip.level==='intermediate'?'selected':''}>Intermediate</option>
        <option value="advanced" ${clip.level==='advanced'?'selected':''}>Advanced</option>
      </select>
    </div>
    <div class="field"><label>Transcript (spoken via text-to-speech — no audio file needed)</label><textarea id="cTranscript">${clip.transcript}</textarea></div>
    <div style="display:flex; gap:10px; margin-top:10px;">
      <button class="btn btn-primary" id="saveClipBtn">Save Clip</button>
      ${id ? '<button class="btn btn-ghost" id="deleteClipBtn" style="color:var(--error);">Delete Clip</button>' : ''}
    </div>
  `;

  document.getElementById('saveClipBtn').addEventListener('click', async () => {
    const res = await apiCall('../../api/admin/listening.php', 'POST', {
      action: 'save_clip', id: currentClipId,
      title: document.getElementById('cTitle').value, transcript: document.getElementById('cTranscript').value,
      level: document.getElementById('cLevel').value,
    });
    if (res.success) { showToast('Saved.'); openClip(res.id); } else showToast(res.message, 'error');
  });

  document.getElementById('deleteClipBtn')?.addEventListener('click', async () => {
    if (!confirm('Delete this clip and all its questions?')) return;
    await apiCall('../../api/admin/listening.php', 'POST', { action: 'delete_clip', id });
    backToList();
  });

  renderQuestions(questions);
}

function renderQuestions(questions) {
  document.getElementById('questionList').innerHTML = questions.map(q => `
    <div class="q-row glass-card">
      <div class="q-row-top">
        <div><div class="row-title">${q.question_text}</div><div class="row-sub">${q.question_type} · Correct: ${q.correct_answer}</div></div>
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
      await apiCall('../../api/admin/listening.php', 'POST', { action: 'delete_question', id: Number(btn.dataset.delete) });
      openClip(currentClipId);
    });
  });
}

function openQModal(q) {
  editingQuestionId = q ? q.id : null;
  const form = document.getElementById('qForm');
  form.question_type.value = q?.question_type || 'mcq';
  form.question_text.value = q?.question_text || '';
  form.option_a.value = q?.option_a || ''; form.option_b.value = q?.option_b || '';
  form.option_c.value = q?.option_c || ''; form.option_d.value = q?.option_d || '';
  form.correct_answer.value = q?.correct_answer || '';
  document.getElementById('qModal').classList.add('show');
}

document.getElementById('addQuestionBtn').addEventListener('click', () => openQModal(null));
document.getElementById('cancelQModal').addEventListener('click', () => document.getElementById('qModal').classList.remove('show'));
document.getElementById('saveQModal').addEventListener('click', async () => {
  const form = document.getElementById('qForm');
  const res = await apiCall('../../api/admin/listening.php', 'POST', {
    action: 'save_question', id: editingQuestionId, listening_id: currentClipId,
    question_type: form.question_type.value, question_text: form.question_text.value,
    option_a: form.option_a.value, option_b: form.option_b.value, option_c: form.option_c.value, option_d: form.option_d.value,
    correct_answer: form.correct_answer.value,
  });
  if (res.success) { document.getElementById('qModal').classList.remove('show'); showToast('Saved.'); openClip(currentClipId); }
  else showToast(res.message, 'error');
});

function backToList() {
  document.getElementById('detailView').style.display = 'none';
  document.getElementById('listView').style.display = 'block';
  loadClips();
}
document.getElementById('backToList').addEventListener('click', backToList);

loadClips();
</script>
</body>
</html>
