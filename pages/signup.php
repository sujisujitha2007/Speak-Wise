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
<title>Create Account — SpeakWise</title>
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
  .auth-links { text-align: center; font-size: 13px; margin-top: 18px; color: var(--text-secondary); }
  .btn-google { display: flex; align-items: center; justify-content: center; gap: 10px; }
  .auth-links a { color: var(--accent-blue); }
</style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card glass-card">
    <div class="auth-logo gradient-text">SpeakWise</div>
    <p class="auth-sub">Create your account and start learning English today.</p>

    <form id="signupForm">
      <div class="field">
        <label for="name">Name</label>
        <input type="text" id="name" required placeholder="Your full name">
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" required autocomplete="email" placeholder="you@example.com">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" required autocomplete="new-password" placeholder="At least 8 characters">
      </div>
      <div class="field">
        <label for="confirmPassword">Confirm Password</label>
        <input type="password" id="confirmPassword" required autocomplete="new-password" placeholder="Re-enter your password">
      </div>
      <div class="field-error" id="formError"></div>
      <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <div class="divider">or</div>
    <a href="../api/google_login.php" class="btn btn-ghost btn-block btn-google">
      <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg">
        <path d="M17.64 9.2c0-.64-.06-1.25-.16-1.84H9v3.48h4.84a4.14 4.14 0 0 1-1.8 2.72v2.26h2.92c1.7-1.57 2.68-3.88 2.68-6.62z" fill="#4285F4"/>
        <path d="M9 18c2.43 0 4.47-.8 5.96-2.18l-2.92-2.26c-.81.54-1.85.86-3.04.86-2.34 0-4.32-1.58-5.03-3.7H.96v2.33A9 9 0 0 0 9 18z" fill="#34A853"/>
        <path d="M3.97 10.72A5.4 5.4 0 0 1 3.68 9c0-.6.1-1.18.29-1.72V4.95H.96A9 9 0 0 0 0 9c0 1.45.35 2.83.96 4.05l3.01-2.33z" fill="#FBBC05"/>
        <path d="M9 3.58c1.32 0 2.51.45 3.44 1.35l2.59-2.59C13.46.89 11.43 0 9 0A9 9 0 0 0 .96 4.95l3.01 2.33C4.68 5.16 6.66 3.58 9 3.58z" fill="#EA4335"/>
      </svg>
      Continue with Google
    </a>

    <div class="auth-links">Already have an account? <a href="login.php">Log in</a></div>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script>
document.getElementById('signupForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const name = document.getElementById('name').value.trim();
  const email = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value;
  const confirm_password = document.getElementById('confirmPassword').value;
  const errEl = document.getElementById('formError');
  errEl.textContent = '';

  const res = await apiCall('../api/register.php', 'POST', { name, email, password, confirm_password });
  if (res.success) {
    window.location.href = 'dashboard.php';
  } else {
    errEl.textContent = res.message || 'Registration failed.';
  }
});
</script>
</body>
</html>
