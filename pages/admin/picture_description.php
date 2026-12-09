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
<title>Admin — Picture Description — SpeakWise</title>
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
  .note { font-size: 12.5px; color: var(--text-muted); margin-bottom: 18px; }

  .pic-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
  .pic-card { padding: 14px; }
  .pic-thumb { width: 100%; height: 130px; border-radius: 10px; overflow: hidden; background: #fff; margin-bottom: 10px; }
  .pic-thumb img { width: 100%; height: 100%; object-fit: cover; }
  .pic-title { font-size: 12.5px; color: var(--text-muted); margin-bottom: 8px; }
  .pic-actions { display: flex; gap: 8px; }
  .action-btn { font-size: 12px; padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-glass); background: var(--surface); color: var(--text-secondary); cursor: pointer; flex: 1; }
  .action-btn.danger:hover { color: var(--error); border-color: rgba(248,113,113,0.4); }

  .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.6); display: none; align-items: center; justify-content: center; z-index: 100; padding: 20px; }
  .modal-overlay.show { display: flex; }
  .modal-box { padding: 28px; max-width: 480px; width: 100%; max-height: 85vh; overflow-y: auto; }
  .modal-box input, .modal-box textarea { width: 100%; padding: 10px 14px; background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-sm); color: var(--text-primary); font-size: 13.5px; margin-bottom: 12px; }
  .modal-actions { display: flex; gap: 10px; justify-content: flex-end; }
  .field-hint { font-size: 11.5px; color: var(--text-muted); margin: -8px 0 12px; }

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
    <a href="picture_description.php" class="active">Pictures</a>
    <a href="grammar.php">Grammar</a>
    <a href="settings.php">Settings</a>
    <a href="../dashboard.php" class="back-link">← Exit Admin</a>
  </div>
</div>

<div class="wrap">
  <div class="toolbar"><h2>Picture Description</h2><button class="btn btn-primary" id="addBtn">+ Add Picture</button></div>
  <div class="note">The "Reference Description" is never shown to students — it's used internally so the AI can judge how accurately their writing matches the picture.</div>
  <div id="picGrid"><div class="loading">Loading…</div></div>
</div>

<div class="modal-overlay" id="picModal">
  <div class="modal-box glass-card">
    <h3 id="modalTitle" style="margin-bottom:16px;">Add Picture</h3>
    <form id="picForm">
      <label style="font-size:13px; color:var(--text-secondary);">Image file (JPG, JPEG, PNG, or WEBP) <span id="imageRequiredNote"></span></label>
      <input type="file" id="imageFile" accept="image/jpeg,image/png,image/webp">
      <label style="font-size:13px; color:var(--text-secondary);">Title (shown in this admin list only)</label>
      <input type="text" id="pictureTitle" placeholder="e.g. Restaurant scene">
      <label style="font-size:13px; color:var(--text-secondary);">Instruction shown to students</label>
      <textarea id="instructionText" rows="2">Look at the picture and describe what you see in English.</textarea>
      <label style="font-size:13px; color:var(--text-secondary);">Reference Description (internal — what the picture actually shows)</label>
      <div class="field-hint">Written in plain English. Used only by the AI to judge relevance.</div>
      <textarea id="referenceDescription" rows="3" placeholder="e.g. A family having breakfast at a table."></textarea>
      <label style="font-size:13px; color:var(--text-secondary);">Status</label>
      <select id="pictureStatus" style="width:100%; padding:10px 14px; background:var(--surface); border:1px solid var(--border-glass); border-radius:var(--radius-sm); color:var(--text-primary); font-size:13.5px; margin-bottom:12px;">
        <option value="active">Active — visible to students</option>
        <option value="inactive">Inactive — hidden from students</option>
      </select>
      <label style="font-size:13px; color:var(--text-secondary);">Display Order</label>
      <input type="number" id="displayOrder" value="0">
    </form>
    <div class="modal-actions">
      <button class="btn btn-ghost" id="cancelModal">Cancel</button>
      <button class="btn btn-primary" id="saveModal">Save</button>
    </div>
  </div>
</div>

<script src="../../assets/js/common.js"></script>
<script>
let pictures = [];
let editingId = null;

function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c]));
}

async function loadPictures() {
  const res = await apiCall('../../api/admin/picture_description.php');
  if (!res.success) return;
  pictures = res.pictures;

  document.getElementById('picGrid').innerHTML = pictures.map(p => `
    <div class="pic-card glass-card">
      <div class="pic-thumb"><img src="../../${p.image_path}" alt=""></div>
      <div class="pic-title">${(p.title ? escapeHtml(p.title) + ' — ' : '') + escapeHtml(p.reference_description.slice(0, 50)) + '…'}</div>
      <div class="pic-title" style="margin-top:-6px;">${p.status === 'inactive' ? '<span style="color:var(--error);">Inactive</span>' : '<span style="color:var(--success, #34d399);">Active</span>'}</div>
      <div class="pic-actions">
        <button class="action-btn" data-edit="${p.id}">Edit</button>
        <button class="action-btn danger" data-delete="${p.id}">Delete</button>
      </div>
    </div>
  `).join('') || '<div class="loading">No pictures yet.</div>';

  document.querySelectorAll('[data-edit]').forEach(btn => {
    btn.addEventListener('click', () => openModal(pictures.find(p => p.id === Number(btn.dataset.edit))));
  });
  document.querySelectorAll('[data-delete]').forEach(btn => {
    btn.addEventListener('click', async () => {
      if (!confirm('Delete this picture?')) return;
      const fd = new FormData(); fd.append('action', 'delete'); fd.append('id', btn.dataset.delete);
      await fetch('../../api/admin/picture_description.php', { method: 'POST', body: fd, credentials: 'same-origin' });
      loadPictures();
    });
  });
}

function openModal(p) {
  editingId = p ? p.id : null;
  document.getElementById('modalTitle').textContent = p ? 'Edit Picture' : 'Add Picture';
  document.getElementById('imageRequiredNote').textContent = p ? '(leave blank to keep current image)' : '(required)';
  document.getElementById('imageFile').value = '';
  document.getElementById('pictureTitle').value = p?.title || '';
  document.getElementById('instructionText').value = p?.instruction_text || 'Look at the picture and describe what you see in English.';
  document.getElementById('referenceDescription').value = p?.reference_description || '';
  document.getElementById('pictureStatus').value = p?.status || 'active';
  document.getElementById('displayOrder').value = p?.display_order ?? 0;
  document.getElementById('picModal').classList.add('show');
}

document.getElementById('addBtn').addEventListener('click', () => openModal(null));
document.getElementById('cancelModal').addEventListener('click', () => document.getElementById('picModal').classList.remove('show'));

document.getElementById('saveModal').addEventListener('click', async () => {
  const fd = new FormData();
  if (editingId) fd.append('id', editingId);
  fd.append('title', document.getElementById('pictureTitle').value);
  fd.append('instruction_text', document.getElementById('instructionText').value);
  fd.append('reference_description', document.getElementById('referenceDescription').value);
  fd.append('status', document.getElementById('pictureStatus').value);
  fd.append('display_order', document.getElementById('displayOrder').value);
  const file = document.getElementById('imageFile').files[0];
  if (file) fd.append('image', file);

  const res = await fetch('../../api/admin/picture_description.php', { method: 'POST', body: fd, credentials: 'same-origin' });
  const data = await res.json();

  if (data.success) { document.getElementById('picModal').classList.remove('show'); showToast('Saved.'); loadPictures(); }
  else showToast(data.message || 'Save failed.', 'error');
});

loadPictures();
</script>
</body>
</html>
