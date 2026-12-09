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
<title>Profile — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 480px; margin: 0 auto; padding: 40px 24px 80px; }
  .page-header h1 { font-size: 28px; margin-bottom: 22px; }

  .profile-card { padding: 32px; text-align: center; }
  .avatar-wrap { position: relative; width: 100px; height: 100px; margin: 0 auto 20px; }
  .avatar-img {
    width: 100px; height: 100px; border-radius: 50%; object-fit: cover;
    background: var(--gradient-main); display: flex; align-items: center; justify-content: center;
    font-size: 34px; font-weight: 700; color: #061018;
  }
  .avatar-edit {
    position: absolute; bottom: 0; right: 0; width: 32px; height: 32px; border-radius: 50%;
    background: var(--bg-navy-light); border: 2px solid var(--bg-void); display: flex;
    align-items: center; justify-content: center; cursor: pointer; font-size: 14px;
  }
  .avatar-delete {
    position: absolute; bottom: 0; left: 0; width: 32px; height: 32px; border-radius: 50%;
    background: var(--bg-navy-light); border: 2px solid var(--bg-void); display: none;
    align-items: center; justify-content: center; cursor: pointer; font-size: 13px; color: var(--error);
  }
  .avatar-delete.show { display: flex; }
  #imageInput { display: none; }

  .form-area { text-align: left; margin-top: 10px; }
  .readonly-field { padding: 12px 16px; border-radius: var(--radius-sm); background: var(--surface); color: var(--text-muted); font-size: 14px; margin-bottom: 18px; }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="dashboard.php" class="back-link">← Dashboard</a>
</div>

<div class="wrap">
  <div class="page-header"><h1>Profile</h1></div>

  <div class="profile-card glass-card">
    <div class="avatar-wrap">
      <div class="avatar-img" id="avatarImg"></div>
      <div class="avatar-edit" id="avatarEditBtn" title="Change photo">✎</div>
      <div class="avatar-delete" id="avatarDeleteBtn" title="Remove photo">🗑</div>
      <input type="file" id="imageInput" accept="image/jpeg,image/png,image/webp">
    </div>

    <form id="profileForm" class="form-area">
      <div class="field">
        <label for="nameInput">Name</label>
        <input type="text" id="nameInput" required>
      </div>
      <label style="font-size:13px; color:var(--text-secondary); font-weight:500;">Email</label>
      <div class="readonly-field" id="emailDisplay"></div>
      <button type="submit" class="btn btn-primary btn-block">Save Changes</button>
    </form>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script>
let selectedFile = null;
let hasAvatarImage = false;

async function loadProfile() {
  const res = await apiCall('../api/profile_update.php');
  if (!res.success) { showToast('Failed to load profile.', 'error'); return; }
  const p = res.profile;
  document.getElementById('nameInput').value = p.name;
  document.getElementById('emailDisplay').textContent = p.email;
  renderAvatar(p.profile_image, p.name);
}

function renderAvatar(imagePath, name) {
  const el = document.getElementById('avatarImg');
  hasAvatarImage = !!imagePath;
  document.getElementById('avatarDeleteBtn').classList.toggle('show', hasAvatarImage);
  if (imagePath) {
    el.style.backgroundImage = `url(../${imagePath})`;
    el.style.backgroundSize = 'cover';
    el.style.backgroundPosition = 'center';
    el.textContent = '';
  } else {
    el.style.backgroundImage = '';
    el.textContent = (name || '?').charAt(0).toUpperCase();
  }
}

document.getElementById('avatarEditBtn').addEventListener('click', () => {
  document.getElementById('imageInput').click();
});

document.getElementById('avatarDeleteBtn').addEventListener('click', async () => {
  if (!confirm('Remove your profile photo?')) return;

  const formData = new FormData();
  formData.append('action', 'delete_avatar');
  const res = await fetch('../api/profile_update.php', { method: 'POST', body: formData, credentials: 'same-origin' });
  const data = await res.json();

  if (data.success) {
    selectedFile = null;
    document.getElementById('imageInput').value = '';
    renderAvatar(null, document.getElementById('nameInput').value);
    showToast('Profile photo removed.');
  } else {
    showToast(data.message || 'Could not remove the photo.', 'error');
  }
});

document.getElementById('imageInput').addEventListener('change', (e) => {
  selectedFile = e.target.files[0] || null;
  if (selectedFile) {
    const reader = new FileReader();
    reader.onload = (ev) => {
      const el = document.getElementById('avatarImg');
      el.style.backgroundImage = `url(${ev.target.result})`;
      el.style.backgroundSize = 'cover';
      el.style.backgroundPosition = 'center';
      el.textContent = '';
      hasAvatarImage = true;
      document.getElementById('avatarDeleteBtn').classList.add('show');
    };
    reader.readAsDataURL(selectedFile);
  }
});

document.getElementById('profileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const formData = new FormData();
  formData.append('name', document.getElementById('nameInput').value.trim());
  if (selectedFile) formData.append('profile_image', selectedFile);

  const res = await fetch('../api/profile_update.php', { method: 'POST', body: formData, credentials: 'same-origin' });
  const data = await res.json();

  if (data.success) {
    showToast('Profile updated.');
    selectedFile = null;
  } else {
    showToast(data.message || 'Could not update profile.', 'error');
  }
});

loadProfile();
</script>
</body>
</html>
