<?php
require_once __DIR__ . '/../config/app.php';
startSecureSession();
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('sw_theme') || 'dark');</script>
<title>Login — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .auth-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
  .auth-card { width: 100%; max-width: 420px; padding: 48px 40px; }
  .auth-logo { font-family: var(--font-display); font-size: 22px; font-weight: 700; margin-bottom: 6px; }
  .auth-sub { color: var(--text-secondary); font-size: 14px; margin-bottom: 32px; }
  .divider { display: flex; align-items: center; gap: 12px; margin: 20px 0; color: var(--text-muted); font-size: 13px; }
  .divider::before, .divider::after { content: ""; flex: 1; height: 1px; background: var(--border-glass); }
  .auth-links { display: flex; justify-content: space-between; font-size: 13px; margin-top: 18px; color: var(--text-secondary); }
  .auth-links a { color: var(--accent-blue); }
</style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card glass-card">
    <div class="auth-logo gradient-text">SpeakWise</div>
    <p class="auth-sub">Welcome back — log in to continue learning.</p>

    <form id="loginForm">
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" required autocomplete="email" placeholder="you@example.com">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" required autocomplete="current-password" placeholder="••••••••">
      </div>
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary);margin:4px 0 14px;cursor:pointer;">
        <input type="checkbox" id="remember" checked> Keep me signed in on this device
      </label>
      <div class="field-error" id="formError"></div>
      <button type="submit" class="btn btn-primary btn-block">Login</button>
    </form>

    <div class="auth-links">
      <a href="forgot_password.php">Forgot Password?</a>
      <a href="signup.php">Create Account</a>
    </div>
    <div class="auth-links" style="justify-content: center; margin-top: 10px;">
      <a href="admin/login.php" style="color: var(--text-muted);">Admin Login</a>
    </div>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script>
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('error')) {
  document.getElementById('formError').textContent = urlParams.get('error');
}

document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value;
  const errEl = document.getElementById('formError');
  errEl.textContent = '';

  const res = await apiCall('../api/login.php', 'POST', { email, password, remember: document.getElementById('remember').checked });
  if (res.success) {
    if (res.user.theme) localStorage.setItem('sw_theme', res.user.theme);
    window.location.href = 'dashboard.php';
  } else {
    errEl.textContent = res.message || 'Login failed.';
  }
});
</script>
</body>
</html>
