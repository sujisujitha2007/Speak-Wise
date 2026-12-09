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
<title>Admin — Users — SpeakWise</title>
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

  .wrap { max-width: 1100px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; }
  .page-header h1 { font-size: 28px; }
  .search-input {
    padding: 10px 16px; border-radius: var(--radius-sm); background: var(--surface);
    border: 1px solid var(--border-glass); color: var(--text-primary); font-size: 14px; width: 260px; outline: none;
  }

  table { width: 100%; border-collapse: collapse; }
  th, td { text-align: left; padding: 12px 14px; font-size: 13.5px; border-bottom: 1px solid var(--border-glass); }
  th { color: var(--text-muted); font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em; }
  .status-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 6px; }
  .status-dot.active { background: var(--success); }
  .status-dot.inactive { background: var(--error); }
  .level-tag { font-size: 11px; padding: 3px 10px; border-radius: 999px; background: rgba(139,63,243,0.15); color: var(--accent-violet); text-transform: capitalize; }
  .role-tag { font-size: 11px; padding: 3px 10px; border-radius: 999px; background: rgba(79,105,251,0.15); color: var(--accent-blue); }
  .action-btn { font-size: 12px; padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-glass); background: var(--surface); color: var(--text-secondary); cursor: pointer; }
  .action-btn:hover { background: var(--surface-hover); }

  .table-card { padding: 8px; overflow-x: auto; }
  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise Admin</div>
  <div class="admin-nav">
    <a href="index.php">Dashboard</a>
    <a href="users.php" class="active">Users</a>
    <a href="content.php">Content</a>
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
  <div class="page-header">
    <h1>Users</h1>
    <input type="text" class="search-input" id="searchInput" placeholder="Search by name or email…">
  </div>
  <div class="table-card glass-card">
    <div id="tableArea"><div class="loading">Loading users…</div></div>
  </div>
</div>

<script src="../../assets/js/common.js"></script>
<script>
let searchTimer = null;

async function loadUsers(search = '') {
  const res = await apiCall(`../../api/admin/users.php?search=${encodeURIComponent(search)}`);
  if (!res.success) { showToast(res.message || 'Failed to load users.', 'error'); return; }

  document.getElementById('tableArea').innerHTML = `
    <table>
      <thead><tr>
        <th>Name</th><th>Email</th><th>Level</th><th>Role</th><th>Status</th><th>Joined</th><th>Last Login</th><th></th>
      </tr></thead>
      <tbody>
        ${res.users.map(u => `
          <tr data-id="${u.id}">
            <td>${u.name}</td>
            <td>${u.email}</td>
            <td>${u.placement_done == 1 ? `<span class="level-tag">${u.english_level}</span>` : '<span class="text-muted">Not assessed</span>'}</td>
            <td><span class="role-tag">${u.role}</span></td>
            <td><span class="status-dot ${u.is_active == 1 ? 'active' : 'inactive'}"></span>${u.is_active == 1 ? 'Active' : 'Inactive'}</td>
            <td>${new Date(u.created_at.replace(' ', 'T')).toLocaleDateString()}</td>
            <td>${u.last_login_at ? new Date(u.last_login_at.replace(' ', 'T')).toLocaleDateString() : '—'}</td>
            <td><button class="action-btn" data-action="toggle" data-id="${u.id}">${u.is_active == 1 ? 'Deactivate' : 'Activate'}</button></td>
          </tr>
        `).join('')}
      </tbody>
    </table>
    ${!res.users.length ? '<div class="loading">No users found.</div>' : ''}
  `;

  document.querySelectorAll('[data-action="toggle"]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const res2 = await apiCall('../../api/admin/users.php', 'POST', { action: 'toggle_active', user_id: Number(btn.dataset.id) });
      if (res2.success) {
        loadUsers(document.getElementById('searchInput').value.trim());
      } else {
        showToast(res2.message || 'Could not update user.', 'error');
      }
    });
  });
}

document.getElementById('searchInput').addEventListener('input', (e) => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadUsers(e.target.value.trim()), 300);
});

loadUsers();
</script>
</body>
</html>
