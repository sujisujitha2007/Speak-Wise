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
<title>Certificate — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  .topbar { display: flex; align-items: center; justify-content: space-between; padding: 20px 32px; border-bottom: 1px solid var(--border-glass); }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 18px; }
  .back-link { font-size: 14px; color: var(--text-secondary); }

  .wrap { max-width: 820px; margin: 0 auto; padding: 40px 24px 80px; text-align: center; }
  .action-row { margin-bottom: 24px; display: flex; gap: 10px; justify-content: center; }

  .cert-frame {
    background: linear-gradient(135deg, #2f69fb, #8b3ff3);
    border-radius: 14px;
    padding: 10px;
    box-shadow: 0 30px 60px -20px rgba(47, 105, 251, 0.35);
  }
  .certificate {
    background: #ffffff;
    color: #16181d;
    border-radius: 8px;
    padding: 48px 52px 40px;
    text-align: left;
  }
  .cert-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; }
  .cert-intro { font-size: 15px; color: #4b5563; max-width: 360px; line-height: 1.5; }
  .cert-badge {
    flex: 0 0 auto; width: 78px; height: 92px; border-radius: 8px;
    background: linear-gradient(160deg, #2f69fb, #8b3ff3);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-family: var(--font-display); font-weight: 700; font-size: 12px;
    text-align: center; line-height: 1.3; padding: 6px;
  }
  .cert-name { font-family: var(--font-display); font-size: 40px; font-weight: 700; color: #16181d; margin: 34px 0 16px; }
  .cert-sub { font-size: 14px; color: #6b7280; margin-bottom: 10px; }
  .cert-divider { height: 1px; background: #e5e7eb; border: none; margin: 0; }
  .cert-level { font-size: 22px; font-weight: 700; color: #16181d; padding: 16px 0; }
  .cert-footer { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 36px; gap: 16px; }
  .cert-meta { font-size: 12.5px; color: #6b7280; line-height: 1.8; }
  .cert-meta b { color: #16181d; }
  .cert-code { font-size: 11.5px; color: #2f69fb; }
  .cert-mark { font-family: var(--font-display); font-weight: 700; font-size: 20px; color: #16181d; letter-spacing: -0.02em; }
  .cert-mark span { color: #2f69fb; }

  .empty-state { padding: 60px 0; color: var(--text-muted); }
  .loading { text-align: center; padding: 60px 0; color: var(--text-muted); }

  @media print {
    .topbar, .action-row { display: none !important; }
    body { background: white; }
    .wrap { padding: 0; max-width: none; }
    .cert-frame { box-shadow: none; }
  }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-logo gradient-text">SpeakWise</div>
  <a href="dashboard.php" class="back-link">← Dashboard</a>
</div>

<div class="wrap">
  <div class="action-row" id="actionRow" style="display:none;">
    <button class="btn btn-primary" onclick="window.print()">🖨️ Print / Save as PDF</button>
  </div>
  <div id="content"><div class="loading">Loading certificate…</div></div>
</div>

<script src="../assets/js/common.js"></script>
<script>
async function loadCertificate() {
  const res = await apiCall('../api/certificate.php');
  if (!res.success) {
    document.getElementById('content').innerHTML = `
      <div class="empty-state">
        <p>${res.message}</p>
        <a href="final_assessment.php" class="btn btn-primary" style="margin-top:16px; display:inline-block;">Take Final Assessment</a>
      </div>
    `;
    return;
  }

  document.getElementById('actionRow').style.display = 'flex';
  const c = res.certificate;
  const date = new Date(c.issued_at.replace(' ', 'T')).toLocaleDateString('en-IN', { year: 'numeric', month: 'long', day: 'numeric' });

  document.getElementById('content').innerHTML = `
    <div class="cert-frame">
      <div class="certificate">
        <div class="cert-header">
          <div class="cert-intro">In recognition of the commitment to achieve professional excellence in spoken and written English.</div>
          <div class="cert-badge">SpeakWise<br>English<br>Program</div>
        </div>
        <div class="cert-name">${c.student_name}</div>
        <div class="cert-sub">Has successfully completed the requirements for:</div>
        <hr class="cert-divider">
        <div class="cert-level">${c.level} Level — English Communication (Score: ${c.score}/100)</div>
        <hr class="cert-divider">
        <div class="cert-footer">
          <div class="cert-meta">
            Issued on: <b>${date}</b><br>
            Issued by: <b>SpeakWise</b><br>
            <span class="cert-code">Certificate ID: ${c.certificate_code}</span>
          </div>
          <div class="cert-mark">Speak<span>Wise</span></div>
        </div>
      </div>
    </div>
  `;
}

loadCertificate();
</script>
</body>
</html>
