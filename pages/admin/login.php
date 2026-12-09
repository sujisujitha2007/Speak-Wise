<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
startSecureSession();
if (!empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'admin') {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('sw_theme') || 'dark');</script>
<title>Admin Login — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/main.css">
<style>
  .auth-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
  .auth-card { width: 100%; max-width: 420px; padding: 48px 40px; }
  .admin-badge {
    display: inline-flex; align-items: center; gap: 6px; padding: 5px 14px; border-radius: 999px;
    background: rgba(139,63,243,0.15); color: var(--accent-violet); font-size: 12px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 14px;
  }
  .auth-logo { font-family: var(--font-display); font-size: 22px; font-weight: 700; margin-bottom: 6px; }
  .auth-sub { color: var(--text-secondary); font-size: 14px; margin-bottom: 32px; }
  .auth-links { text-align: center; font-size: 13px; margin-top: 18px; color: var(--text-secondary); }
  .auth-links a { color: var(--accent-blue); }
</style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card glass-card">
    <div class="admin-badge">🛠 Admin</div>
    <div class="auth-logo gradient-text">SpeakWise</div>
    <p class="auth-sub">Sign in with an administrator account.</p>

    <form id="adminLoginForm">
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" required autocomplete="email" placeholder="admin@example.com">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" required autocomplete="current-password" placeholder="••••••••">
      </div>
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary);margin:4px 0 14px;cursor:pointer;">
        <input type="checkbox" id="remember" checked> Keep me signed in on this device
      </label>
      <div class="field-error" id="formError"></div>
      <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </form>

    <div class="auth-links"><a href="../login.php">← Back to regular login</a></div>
  </div>
</div>

<script src="../../assets/js/common.js"></script>
<script>
document.getElementById('adminLoginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value;
  const errEl = document.getElementById('formError');
  errEl.textContent = '';

  const res = await apiCall('../../api/login.php', 'POST', { email, password, remember: document.getElementById('remember').checked });

  if (!res.success) {
    errEl.textContent = res.message || 'Login failed.';
    return;
  }

  if (res.user.role !== 'admin') {
    // This account is valid but isn't an admin — don't leave them silently
    // signed in on an admin-only entry point.
    await apiCall('../../api/logout.php', 'POST');
    errEl.textContent = 'This account does not have admin access.';
    return;
  }

  if (res.user.theme) localStorage.setItem('sw_theme', res.user.theme);
  window.location.href = 'index.php';
});
</script>
</body>
</html>
