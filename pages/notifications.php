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
<title>Notifications — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 640px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; }
  .page-header h1 { font-size: 28px; }
  .header-actions { display: flex; gap: 8px; }
  .small-btn { font-size: 12.5px; padding: 8px 14px; border-radius: 10px; border: 1px solid var(--border-glass); background: var(--surface); color: var(--text-secondary); }
  .small-btn:hover { background: var(--surface-hover); }

  .notif-item { padding: 16px 18px; margin-bottom: 10px; display: flex; gap: 12px; align-items: flex-start; cursor: pointer; }
  .notif-item.unread { border-color: var(--accent-blue); background: rgba(79,105,251,0.06); }
  .notif-icon { font-size: 20px; flex: 0 0 auto; }
  .notif-title { font-weight: 600; font-size: 14.5px; }
  .notif-message { font-size: 13px; color: var(--text-secondary); margin-top: 3px; }
  .notif-time { font-size: 11px; color: var(--text-muted); margin-top: 6px; }
  .unread-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--accent-blue); flex: 0 0 auto; margin-top: 6px; }

  .empty-state { text-align: center; color: var(--text-muted); padding: 60px 0; }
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
    <h1>Notifications</h1>
    <div class="header-actions">
      <button class="small-btn" id="markAllBtn">Mark all read</button>
      <button class="small-btn" id="clearAllBtn">Clear all</button>
    </div>
  </div>
  <div id="notifList"><div class="loading">Loading…</div></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
const icons = { daily_challenge: '🔥', learning_reminder: '📚', achievement: '🏆', quiz_result: '📝', certificate: '🎓', other: '🔔' };

async function loadNotifications() {
  const res = await apiCall('../api/notifications.php');
  if (!res.success) { showToast('Failed to load notifications.', 'error'); return; }

  const list = document.getElementById('notifList');
  if (!res.notifications.length) {
    list.innerHTML = `<div class="empty-state">No notifications yet.</div>`;
    return;
  }

  list.innerHTML = res.notifications.map(n => `
    <div class="notif-item glass-card ${n.is_read ? '' : 'unread'}" data-id="${n.id}">
      <div class="notif-icon">${icons[n.notif_type] || '🔔'}</div>
      <div style="flex:1;">
        <div class="notif-title">${n.title}</div>
        <div class="notif-message">${n.message}</div>
        <div class="notif-time">${new Date(n.created_at.replace(' ', 'T')).toLocaleString()}</div>
      </div>
      ${n.is_read ? '' : '<div class="unread-dot"></div>'}
    </div>
  `).join('');

  list.querySelectorAll('.notif-item').forEach(item => {
    item.addEventListener('click', async () => {
      if (item.classList.contains('unread')) {
        await apiCall('../api/notifications.php', 'POST', { action: 'mark_read', id: Number(item.dataset.id) });
        item.classList.remove('unread');
        item.querySelector('.unread-dot')?.remove();
      }
    });
  });
}

document.getElementById('markAllBtn').addEventListener('click', async () => {
  await apiCall('../api/notifications.php', 'POST', { action: 'mark_all_read' });
  loadNotifications();
});
document.getElementById('clearAllBtn').addEventListener('click', async () => {
  await apiCall('../api/notifications.php', 'POST', { action: 'clear' });
  loadNotifications();
});

loadNotifications();
</script>
</body>
</html>
