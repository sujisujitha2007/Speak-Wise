<?php
require_once __DIR__ . '/../config/app.php';
startSecureSession();
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('sw_theme') || 'dark');</script>
<title>Forgot Password — SpeakWise</title>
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
  .otp-input { letter-spacing: 8px; font-size: 20px; text-align: center; }
  .step { display: none; }
  .step.active { display: block; }
  .resend-link { background: none; border: none; color: var(--accent-blue); font-size: 13px; cursor: pointer; padding: 0; }
  .resend-link:disabled { color: var(--text-muted); cursor: default; }
</style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card glass-card">
    <div class="auth-logo gradient-text">SpeakWise</div>

    <!-- Step 1: email -->
    <div class="step active" id="step1">
      <p class="auth-sub">Enter your registered email and we'll send you a 6-digit verification code.</p>
      <form id="emailForm">
        <div class="field">
          <label for="email">Email</label>
          <input type="email" id="email" required autocomplete="email" placeholder="you@example.com">
        </div>
        <div class="field-error" id="emailError"></div>
        <button type="submit" class="btn btn-primary btn-block" id="emailBtn">Send Code</button>
      </form>
    </div>

    <!-- Step 2: OTP -->
    <div class="step" id="step2">
      <p class="auth-sub">We sent a 6-digit code to <strong id="otpEmailLabel"></strong>. It expires in 10 minutes.</p>
      <form id="otpForm">
        <div class="field">
          <label for="otp">Verification Code</label>
          <input type="text" id="otp" class="otp-input" required maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="000000" autocomplete="one-time-code">
        </div>
        <div class="field-error" id="otpError"></div>
        <button type="submit" class="btn btn-primary btn-block" id="otpBtn">Verify Code</button>
      </form>
      <p style="text-align:center; margin-top: 14px;">
        <button type="button" class="resend-link" id="resendBtn">Resend code</button>
      </p>
    </div>

    <!-- Step 3: new password -->
    <div class="step" id="step3">
      <p class="auth-sub">Choose a new password for your account.</p>
      <form id="passwordForm">
        <div class="field">
          <label for="newPassword">New Password</label>
          <input type="password" id="newPassword" required autocomplete="new-password" placeholder="At least 8 characters">
        </div>
        <div class="field">
          <label for="confirmPassword">Confirm New Password</label>
          <input type="password" id="confirmPassword" required autocomplete="new-password" placeholder="••••••••">
        </div>
        <div class="field-error" id="passwordError"></div>
        <button type="submit" class="btn btn-primary btn-block" id="passwordBtn">Reset Password</button>
      </form>
    </div>

    <!-- Step 4: done -->
    <div class="step" id="step4">
      <p style="text-align:center; color: var(--success); font-size: 14px; line-height: 1.6;">
        Your password has been reset. You can now log in with your new password.
      </p>
      <a href="login.php" class="btn btn-primary btn-block" style="margin-top: 16px;">Back to Login</a>
    </div>

    <div class="auth-links" id="backToLoginLink"><a href="login.php">← Back to Login</a></div>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let verifiedEmail = '';
let resetToken = '';

function showStep(n) {
  document.querySelectorAll('.step').forEach(el => el.classList.remove('active'));
  document.getElementById('step' + n).classList.add('active');
  document.getElementById('backToLoginLink').style.display = (n === 4) ? 'none' : 'block';
}

async function sendCode(email) {
  return apiCall('../api/forgot_password.php', 'POST', { email });
}

document.getElementById('emailForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = document.getElementById('email').value.trim();
  const btn = document.getElementById('emailBtn');
  const err = document.getElementById('emailError');
  err.textContent = '';
  btn.disabled = true;
  btn.textContent = 'Sending…';

  const res = await sendCode(email);
  btn.disabled = false;
  btn.textContent = 'Send Code';

  if (res.success) {
    verifiedEmail = email;
    document.getElementById('otpEmailLabel').textContent = email;
    showStep(2);
  } else {
    err.textContent = res.message || 'Something went wrong. Please try again.';
  }
});

document.getElementById('resendBtn').addEventListener('click', async () => {
  const btn = document.getElementById('resendBtn');
  btn.disabled = true;
  btn.textContent = 'Sending…';
  await sendCode(verifiedEmail);
  btn.textContent = 'Code sent';
  setTimeout(() => { btn.disabled = false; btn.textContent = 'Resend code'; }, 20000);
});

document.getElementById('otpForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const otp = document.getElementById('otp').value.trim();
  const btn = document.getElementById('otpBtn');
  const err = document.getElementById('otpError');
  err.textContent = '';
  btn.disabled = true;
  btn.textContent = 'Verifying…';

  const res = await apiCall('../api/verify_otp.php', 'POST', { email: verifiedEmail, otp });
  btn.disabled = false;
  btn.textContent = 'Verify Code';

  if (res.success) {
    resetToken = res.reset_token;
    showStep(3);
  } else {
    err.textContent = res.message || 'Invalid code.';
  }
});

document.getElementById('passwordForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const password = document.getElementById('newPassword').value;
  const confirmPassword = document.getElementById('confirmPassword').value;
  const btn = document.getElementById('passwordBtn');
  const err = document.getElementById('passwordError');
  err.textContent = '';

  if (password.length < 8) { err.textContent = 'Password must be at least 8 characters long.'; return; }
  if (password !== confirmPassword) { err.textContent = 'Passwords do not match.'; return; }

  btn.disabled = true;
  btn.textContent = 'Saving…';
  const res = await apiCall('../api/reset_password.php', 'POST', { token: resetToken, password, confirm_password: confirmPassword });
  btn.disabled = false;
  btn.textContent = 'Reset Password';

  if (res.success) {
    showStep(4);
  } else {
    err.textContent = res.message || 'Something went wrong. Please request a new code.';
  }
});
</script>
</body>
</html>
