<?php
require_once __DIR__ . '/../config/app.php';
startSecureSession();
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
$token = htmlspecialchars($_GET['token'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('sw_theme') || 'dark');</script>
<title>Reset Password — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .auth-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
  .auth-card { width: 100%; max-width: 420px; padding: 48px 40px; }
  .auth-logo { font-family: var(--font-display); font-size: 22px; font-weight: 700; margin-bottom: 6px; }
  .auth-sub { color: var(--text-secondary); font-size: 14px; margin-bottom: 32px; }
  .auth-links { text-align: center; font-size: 13px; margin-top: 18px; color: var(--text-secondary); }
  .auth-links a { color: var(--accent-blue); }
  .success-box { text-align: center; color: var(--success); font-size: 14px; line-height: 1.6; }
</style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card glass-card">
    <div class="auth-logo gradient-text">SpeakWise</div>
    <p class="auth-sub">Choose a new password for your account.</p>

    <?php if (!$token): ?>
      <div class="field-error">This reset link is missing its token. Please request a new one from the Forgot Password page.</div>
    <?php else: ?>
      <form id="resetForm">
        <input type="hidden" id="token" value="<?= $token ?>">
        <div class="field">
          <label for="password">New Password</label>
          <input type="password" id="password" required autocomplete="new-password" placeholder="At least 8 characters">
        </div>
        <div class="field">
          <label for="confirmPassword">Confirm New Password</label>
          <input type="password" id="confirmPassword" required autocomplete="new-password" placeholder="Re-enter your new password">
        </div>
        <div class="field-error" id="formError"></div>
        <button type="submit" class="btn btn-primary btn-block" id="submitBtn">Reset Password</button>
      </form>
      <div class="success-box" id="successBox" style="display:none;"></div>
    <?php endif; ?>

    <div class="auth-links"><a href="login.php">← Back to Login</a></div>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script>
document.getElementById('resetForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const token = document.getElementById('token').value;
  const password = document.getElementById('password').value;
  const confirm_password = document.getElementById('confirmPassword').value;
  const errEl = document.getElementById('formError');
  errEl.textContent = '';

  const res = await apiCall('../api/reset_password.php', 'POST', { token, password, confirm_password });

  if (res.success) {
    document.getElementById('resetForm').style.display = 'none';
    document.getElementById('successBox').style.display = 'block';
    document.getElementById('successBox').textContent = res.message + ' Redirecting to login…';
    setTimeout(() => { window.location.href = 'login.php'; }, 2000);
  } else {
    errEl.textContent = res.message || 'Something went wrong.';
  }
});
</script>
</body>
</html>
