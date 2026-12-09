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
<title>Admin — Content — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .admin-nav { display: flex; gap: 8px; }
  .admin-nav a { font-size: 13.5px; padding: 8px 16px; border-radius: 10px; background: var(--surface); border: 1px solid var(--border-glass); color: var(--text-secondary); }
  .admin-nav a.active { background: var(--gradient-main); color: #061018; font-weight: 600; border-color: transparent; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 1000px; margin: 0 auto; padding: 40px 24px 100px; }
  .tab-row { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 22px; }
  .tab-chip { padding: 9px 18px; border-radius: 999px; font-size: 13px; cursor: pointer; background: var(--surface); border: 1px solid var(--border-glass); color: var(--text-secondary); }
  .tab-chip.active { background: var(--gradient-main); color: #061018; font-weight: 600; border-color: transparent; }

  .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
  .toolbar h2 { font-size: 20px; }

  .row-card { padding: 16px 18px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; }
  .row-main { flex: 1; min-width: 0; }
  .row-title { font-weight: 600; font-size: 14.5px; }
  .row-sub { font-size: 12.5px; color: var(--text-muted); margin-top: 3px; }
  .row-actions { display: flex; gap: 8px; flex: 0 0 auto; }
  .action-btn { font-size: 12px; padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-glass); background: var(--surface); color: var(--text-secondary); cursor: pointer; }
  .action-btn:hover { background: var(--surface-hover); }
  .action-btn.danger:hover { color: var(--error); border-color: rgba(248,113,113,0.4); }
  .audio-btn {
    background: none; border: 1px solid var(--border-glass); border-radius: 8px;
    width: 30px; height: 30px; font-size: 13px; color: var(--accent-cyan); cursor: pointer;
    display: flex; align-items: center; justify-content: center; transition: background 0.15s ease;
  }
  .audio-btn:hover { background: var(--surface-hover); }
  .audio-btn.speaking { background: var(--accent-cyan); color: var(--bg-void); }

  .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.6); display: none; align-items: center; justify-content: center; z-index: 100; padding: 20px; }
  .modal-overlay.show { display: flex; }
  .modal-box { padding: 28px; max-width: 520px; width: 100%; max-height: 85vh; overflow-y: auto; }
  .modal-box h3 { margin-bottom: 18px; }
  .modal-box .field textarea { width: 100%; min-height: 80px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); padding: 10px 14px; color: var(--text-primary); font-size: 13.5px; font-family: var(--font-body); resize: vertical; }
  .modal-box .field select { width: 100%; padding: 12px 14px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); color: var(--text-primary); font-size: 14px; }
  .modal-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px; }

  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise Admin</div>
  <div class="admin-nav">
    <a href="index.php">Dashboard</a>
    <a href="users.php">Users</a>
    <a href="content.php" class="active">Content</a>
    <a href="reading.php">Reading</a>
    <a href="listening.php">Listening</a>
    <a href="quizzes.php">Quizzes</a>
    <a href="picture_description.php">Pictures</a>
    <a href="grammar.php">Grammar</a>
    <a href="settings.php">Settings</a>
    <a href="../dashboard.php" class="back-link">← Exit Admin</a>
  </div>
</div>

<div class="wrap">
  <div class="tab-row" id="tabRow">
    <div class="tab-chip active" data-type="vocabulary">Vocabulary</div>
    <div class="tab-chip" data-type="idioms">Idioms</div>
    <div class="tab-chip" data-type="phrases">Phrases</div>
    <div class="tab-chip" data-type="phrasal_verbs">Phrasal Verbs</div>
    <div class="tab-chip" data-type="homophones">Homophones</div>
    <div class="tab-chip" data-type="achievements">Achievements</div>
    <div class="tab-chip" data-type="daily_conversations">Daily Conversations</div>
  </div>

  <div class="toolbar">
    <h2 id="resourceTitle">Vocabulary</h2>
    <button class="btn btn-primary" id="addBtn">+ Add New</button>
  </div>

  <div id="rowsArea"><div class="loading">Loading…</div></div>
</div>

<div class="modal-overlay" id="formModal">
  <div class="modal-box glass-card">
    <h3 id="modalTitle">Add Item</h3>
    <form id="itemForm"></form>
    <div class="modal-actions">
      <button class="btn btn-ghost" id="cancelModal">Cancel</button>
      <button class="btn btn-primary" id="saveModal">Save</button>
    </div>
  </div>
</div>

<script src="../../assets/js/common.js"></script>
<script>
let currentType = 'vocabulary';
let currentFields = {};
let currentRows = [];
let editingId = null;

// Content types that have learner-facing pronunciation audio in the app —
// only these get a preview 🔊 button here, so admins can proof-listen.
const PRONOUNCE_TYPES = ['vocabulary', 'idioms', 'phrases', 'phrasal_verbs', 'homophones'];

function escapeAttr(str) {
  return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;');
}

async function loadResource(type) {
  currentType = type;
  const res = await apiCall(`../../api/admin/content.php?type=${type}`);
  if (!res.success) { showToast(res.message || 'Failed to load.', 'error'); return; }

  currentFields = res.fields;
  currentRows = res.rows;
  document.getElementById('resourceTitle').textContent = res.label;
  renderRows();
}

function primaryText(row) {
  return row.english_word || row.idiom_text || row.phrase_text || row.phrasal_verb_text || row.word_one || row.title || row.english_sentence || `#${row.id}`;
}
function secondaryText(row) {
  return row.tamil_word || row.tamil_meaning || row.word_one_tamil_meaning || row.description || row.scenario || '';
}

function renderRows() {
  const area = document.getElementById('rowsArea');
  if (!currentRows.length) { area.innerHTML = '<div class="loading">No items yet. Click "+ Add New" to create one.</div>'; return; }

  area.innerHTML = currentRows.map(row => `
    <div class="row-card glass-card">
      <div class="row-main">
        <div class="row-title">${primaryText(row)}</div>
        ${secondaryText(row) ? `<div class="row-sub">${secondaryText(row)}</div>` : ''}
      </div>
      <div class="row-actions">
        ${PRONOUNCE_TYPES.includes(currentType) ? `<button class="audio-btn" data-speak="${escapeAttr(primaryText(row))}" title="Preview pronunciation">🔊</button>` : ''}
        ${currentType === 'homophones' && row.word_two ? `<button class="audio-btn" data-speak="${escapeAttr(row.word_two)}" title="Preview pronunciation (word two)">🔊₂</button>` : ''}
        <button class="action-btn" data-action="edit" data-id="${row.id}">Edit</button>
        <button class="action-btn danger" data-action="delete" data-id="${row.id}">Delete</button>
      </div>
    </div>
  `).join('');

  area.querySelectorAll('.audio-btn').forEach(btn => {
    btn.addEventListener('click', () => speakText(btn.dataset.speak, 'en', btn));
  });
  area.querySelectorAll('[data-action="edit"]').forEach(btn => {
    btn.addEventListener('click', () => openModal(Number(btn.dataset.id)));
  });
  area.querySelectorAll('[data-action="delete"]').forEach(btn => {
    btn.addEventListener('click', () => deleteRow(Number(btn.dataset.id)));
  });
}

function fieldInputHtml(col, def, value) {
  const val = value ?? '';
  if (def.type === 'select') {
    const opts = def.options.map(o => `<option value="${o.value}" ${String(o.value) === String(val) ? 'selected' : ''}>${o.label}</option>`).join('');
    return `<select name="${col}">${opts}</select>`;
  }
  if (def.type === 'textarea' || def.type === 'json') {
    const displayVal = def.type === 'json' && typeof val === 'object' ? JSON.stringify(val) : val;
    return `<textarea name="${col}" placeholder="${def.label}">${displayVal || ''}</textarea>`;
  }
  return `<input type="text" name="${col}" value="${(val + '').replace(/"/g, '&quot;')}" placeholder="${def.label}">`;
}

function openModal(id) {
  editingId = id;
  const row = id ? currentRows.find(r => r.id === id) : {};
  document.getElementById('modalTitle').textContent = id ? 'Edit Item' : 'Add New Item';

  document.getElementById('itemForm').innerHTML = Object.entries(currentFields).map(([col, def]) => `
    <div class="field">
      <label>${def.label}${def.required ? ' *' : ''}</label>
      ${fieldInputHtml(col, def, row[col])}
    </div>
  `).join('');

  document.getElementById('formModal').classList.add('show');
}

document.getElementById('addBtn').addEventListener('click', () => openModal(null));
document.getElementById('cancelModal').addEventListener('click', () => document.getElementById('formModal').classList.remove('show'));

document.getElementById('saveModal').addEventListener('click', async () => {
  const form = document.getElementById('itemForm');
  const values = {};
  Object.keys(currentFields).forEach(col => {
    const el = form.querySelector(`[name="${col}"]`);
    values[col] = el ? el.value : '';
  });

  const payload = { type: currentType, action: editingId ? 'update' : 'create', values };
  if (editingId) payload.id = editingId;

  const res = await apiCall('../../api/admin/content.php', 'POST', payload);
  if (!res.success) { showToast(res.message || 'Save failed.', 'error'); return; }

  document.getElementById('formModal').classList.remove('show');
  showToast('Saved.');
  loadResource(currentType);
});

async function deleteRow(id) {
  if (!confirm('Delete this item permanently?')) return;
  const res = await apiCall('../../api/admin/content.php', 'POST', { type: currentType, action: 'delete', id });
  if (res.success) { loadResource(currentType); } else { showToast(res.message || 'Delete failed.', 'error'); }
}

document.querySelectorAll('.tab-chip').forEach(chip => {
  chip.addEventListener('click', () => {
    document.querySelectorAll('.tab-chip').forEach(c => c.classList.remove('active'));
    chip.classList.add('active');
    loadResource(chip.dataset.type);
  });
});

loadResource('vocabulary');
</script>
</body>
</html>
