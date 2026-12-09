<?php
require_once __DIR__ . '/../config/app.php';
startSecureSession();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$userName = $_SESSION['user_name'] ?? 'Learner';
$isAdmin  = ($_SESSION['user_role'] ?? '') === 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('sw_theme') || 'dark');</script>
<title>Dashboard — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  body { margin: 0; min-height: 100vh; }

  :root { --sidebar-w: 260px; }

  /* ---------- Sidebar (fixed, always exactly viewport-tall) ---------- */
  .sidebar {
    width: var(--sidebar-w); position: fixed; top: 0; left: 0; height: 100vh;
    background: linear-gradient(180deg, var(--bg-navy), var(--bg-void));
    border-right: 1px solid var(--border-glass);
    display: flex; flex-direction: column; padding: 22px 14px 14px;
    overflow: hidden; z-index: 40; /* the sidebar shell itself never scrolls */
  }
  /* Only this inner region scrolls — logo header and logout stay fixed in place,
     and its scroll position is remembered across page navigations (see script below). */
  .sidebar-scroll {
    flex: 1 1 auto; min-height: 0; overflow-y: auto; overflow-x: hidden;
    scrollbar-width: thin; scrollbar-color: var(--border-glass) transparent;
  }
  .sidebar-scroll::-webkit-scrollbar { width: 6px; }
  .sidebar-scroll::-webkit-scrollbar-thumb { background: var(--border-glass); border-radius: 999px; }
  .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }

  .sidebar-logo { display: flex; align-items: center; gap: 10px; padding: 2px 8px 22px; border-bottom: 1px solid var(--border-glass); margin-bottom: 14px; flex: 0 0 auto; }
  .sidebar-logo-badge {
    width: 36px; height: 36px; border-radius: 11px; background: var(--gradient-main);
    display: flex; align-items: center; justify-content: center; font-size: 18px; flex: 0 0 auto;
    box-shadow: var(--shadow-glow);
  }
  .sidebar-logo-text { font-family: var(--font-display); font-weight: 700; font-size: 16px; line-height: 1.2; }
  .sidebar-logo-sub { font-size: 10.5px; color: var(--text-muted); }

  .nav-group { display: flex; flex-direction: column; gap: 3px; margin-bottom: 6px; }
  .nav-label {
    font-size: 10.5px; text-transform: uppercase; font-weight: 600; letter-spacing: 0.08em; color: var(--text-muted);
    padding: 16px 12px 8px;
  }
  .nav-item {
    display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 10px;
    font-size: 13.8px; font-weight: 500; color: var(--text-secondary); cursor: pointer;
    position: relative; border: 1px solid transparent;
    transition: background 0.18s ease, color 0.18s ease, border-color 0.18s ease, transform 0.12s ease;
  }
  .nav-item .nav-icon { width: 19px; text-align: center; font-size: 15px; transition: transform 0.18s ease; flex: 0 0 auto; }
  .nav-item:hover { background: var(--surface-hover); color: var(--text-primary); transform: translateX(2px); }
  .nav-item:hover .nav-icon { transform: scale(1.08); }
  .nav-item.active {
    background: var(--gradient-glow); color: var(--text-primary); font-weight: 600;
    border-color: var(--border-glass);
  }
  .nav-item.active::before {
    content: ''; position: absolute; left: -14px; top: 50%; transform: translateY(-50%);
    width: 4px; height: 60%; border-radius: 0 4px 4px 0; background: var(--gradient-main);
  }
  .nav-item.logout { color: var(--error); margin-top: 6px; }
  .nav-item.logout:hover { background: rgba(248,113,113,0.1); }
  .nav-divider { height: 1px; background: var(--border-glass); margin: 14px 6px 4px; }
  .sidebar-bottom { margin-top: auto; padding-top: 8px; }
  .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55); z-index: 45; backdrop-filter: blur(2px); }
  .sidebar-overlay.show { display: block; }
  .menu-toggle {
    display: none; width: 38px; height: 38px; border-radius: 10px; background: var(--surface);
    border: 1px solid var(--border-glass); color: var(--text-primary); font-size: 17px;
    align-items: center; justify-content: center; flex: 0 0 auto; transition: background 0.15s ease;
  }
  .menu-toggle:hover { background: var(--surface-hover); }
  .sidebar-close {
    display: none; width: 30px; height: 30px; border-radius: 8px; background: var(--surface);
    border: 1px solid var(--border-glass); color: var(--text-secondary); font-size: 15px;
    align-items: center; justify-content: center; cursor: pointer; margin-left: auto; flex: 0 0 auto;
  }

  /* ---------- Main column (offset by the fixed sidebar's width) ---------- */
  .main-col { margin-left: var(--sidebar-w); min-height: 100vh; }
  .topbar {
    display: flex; align-items: center; gap: 16px; justify-content: space-between;
    padding: 18px 32px; border-bottom: 1px solid var(--border-glass);
    position: sticky; top: 0; background: var(--bg-void); z-index: 20;
  }
  .topbar-left { display: flex; align-items: center; gap: 14px; flex: 1 1 auto; min-width: 0; }
  .search-wrap { position: relative; width: 320px; max-width: 100%; }
  .search-input {
    width: 100%; background: var(--surface); border: 1px solid var(--border-glass);
    border-radius: 999px; padding: 10px 18px; font-size: 13.5px; color: var(--text-primary); outline: none;
  }
  .search-input:focus { border-color: var(--accent-blue); }
  .search-results {
    display: none; position: absolute; top: calc(100% + 8px); left: 0; right: 0;
    max-height: 340px; overflow-y: auto; z-index: 30; padding: 8px;
  }
  .search-results.show { display: block; }
  .search-result-item { padding: 10px 12px; border-radius: var(--radius-sm); cursor: pointer; }
  .search-result-item:hover { background: var(--surface-hover); }
  .search-result-type { font-size: 10px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--accent-cyan); }
  .search-result-title { font-size: 13.5px; font-weight: 600; }
  .search-result-sub { font-size: 12px; color: var(--text-muted); }
  .topbar-right { display: flex; align-items: center; gap: 16px; }
  .icon-btn {
    position: relative; width: 38px; height: 38px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center; font-size: 16px;
    background: var(--surface); border: 1px solid var(--border-glass); color: var(--text-secondary);
  }
  .icon-btn:hover { background: var(--surface-hover); }
  .icon-badge {
    position: absolute; top: -3px; right: -3px; background: var(--error); color: #fff;
    font-size: 9.5px; font-weight: 700; min-width: 16px; height: 16px; border-radius: 999px;
    display: flex; align-items: center; justify-content: center; padding: 0 4px; display: none;
  }
  .profile-link { display: flex; align-items: center; gap: 10px; }
  .avatar {
    width: 38px; height: 38px; border-radius: 50%;
    background: var(--gradient-main); display: flex; align-items: center; justify-content: center;
    font-weight: 700; color: #061018; font-size: 14px; flex: 0 0 auto;
  }

  .dash-wrap { max-width: 1240px; margin: 0 auto; padding: 32px 32px 80px; }

  .top-grid { display: grid; grid-template-columns: 2.1fr 1fr; gap: 20px; margin-bottom: 20px; }

  .welcome-card { padding: 30px 32px; position: relative; overflow: hidden; }
  .welcome-card h1 { font-size: 25px; margin-bottom: 6px; }
  .welcome-card p { color: var(--text-secondary); font-size: 14px; margin-bottom: 22px; }
  .stat-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
  .stat-tile {
    background: var(--surface); border: 1px solid var(--border-glass); border-radius: var(--radius-md);
    padding: 16px 14px; text-align: center;
  }
  .stat-icon {
    width: 38px; height: 38px; border-radius: 50%; margin: 0 auto 8px;
    display: flex; align-items: center; justify-content: center; font-size: 17px;
  }
  .stat-value { font-family: var(--font-display); font-size: 21px; font-weight: 700; }
  .stat-label { font-size: 11px; color: var(--text-muted); margin-top: 2px; }

  .vocab-card { padding: 24px; display: flex; flex-direction: column; }
  .vocab-card h3 { font-size: 12.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--accent-cyan); margin-bottom: 14px; }
  .vocab-word-row { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
  .vocab-word { font-family: var(--font-display); font-size: 24px; font-weight: 700; }
  .speak-btn { background: none; border: none; color: var(--accent-blue); font-size: 17px; cursor: pointer; }
  .vocab-label { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 3px; }
  .vocab-block { margin-bottom: 12px; }
  .vocab-tamil { font-size: 15px; }
  .vocab-example { font-size: 13px; color: var(--text-secondary); line-height: 1.5; }
  .vocab-card .btn { margin-top: auto; }

  .feature-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 20px; }

  .challenge-card {
    display: flex; align-items: center; justify-content: space-between; gap: 20px;
    padding: 24px 28px; margin-bottom: 20px; position: relative; overflow: hidden;
  }
  .challenge-card::before {
    content: ''; position: absolute; inset: 0;
    background: radial-gradient(circle at 15% 30%, rgba(251, 191, 36, 0.10), transparent 55%);
    pointer-events: none;
  }
  .challenge-left { position: relative; z-index: 1; min-width: 0; }
  .challenge-badge {
    display: inline-flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.04em; color: #fbbf24;
    background: rgba(251, 191, 36, 0.12); border: 1px solid rgba(251, 191, 36, 0.3);
    padding: 4px 12px; border-radius: 999px; margin-bottom: 10px;
  }
  .challenge-category {
    display: inline-block; font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.04em;
    color: var(--accent-cyan); margin-bottom: 4px;
  }
  .challenge-title { font-family: var(--font-display); font-size: 19px; font-weight: 700; margin-bottom: 4px; }
  .challenge-tamil { font-size: 13.5px; color: var(--text-secondary); margin-bottom: 8px; }
  .challenge-desc { font-size: 13.5px; color: var(--text-secondary); line-height: 1.55; max-width: 560px; }
  .challenge-right { position: relative; z-index: 1; flex: 0 0 auto; }
  .challenge-right .btn { padding: 11px 26px; font-size: 13.5px; white-space: nowrap; }
  .challenge-right .btn.completed {
    background: rgba(52, 211, 153, 0.15); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.35);
    cursor: default;
  }
  @media (max-width: 760px) {
    .challenge-card { flex-direction: column; align-items: flex-start; }
    .challenge-right { width: 100%; }
    .challenge-right .btn { width: 100%; }
  }
  .feature-card { padding: 22px; display: flex; flex-direction: column; gap: 10px; }
  .feature-head { display: flex; align-items: center; gap: 10px; }
  .feature-icon {
    width: 34px; height: 34px; border-radius: 10px; background: var(--gradient-glow);
    display: flex; align-items: center; justify-content: center; font-size: 16px;
  }
  .feature-eyebrow { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; }
  .feature-title { font-weight: 600; font-size: 15px; line-height: 1.3; }
  .feature-sub { font-size: 12.5px; color: var(--text-secondary); line-height: 1.5; flex: 1; }
  .feature-card .btn { align-self: flex-start; padding: 9px 20px; font-size: 13px; margin-top: 4px; }
  /* Placement Test card — same shape/size as other module cards, but visually
     flagged as a distinct, optional module (amber accent, matches the Daily
     Challenge card's accent color elsewhere on this page). */
  .feature-card.placement-card {
    border-color: rgba(251, 191, 36, 0.35);
    background: linear-gradient(160deg, rgba(251, 191, 36, 0.07), rgba(255,255,255,0.02));
  }
  .placement-card .placement-text { min-width: 0; flex: 1; display: flex; flex-direction: column; gap: 10px; }
  .feature-card.placement-card .feature-icon { background: rgba(251, 191, 36, 0.18); }
  .feature-card.placement-card .feature-eyebrow { color: #fbbf24; }
  .feature-card.placement-card .btn { background: rgba(251, 191, 36, 0.15); color: #fbbf24; border: 1px solid rgba(251, 191, 36, 0.35); }
  .feature-card.placement-card .btn:hover { background: rgba(251, 191, 36, 0.25); }

  .bottom-grid { display: grid; grid-template-columns: 1.3fr 1fr; gap: 20px; }
  .progress-card, .activity-card { padding: 26px; }
  .card-heading { font-size: 15.5px; font-weight: 600; margin-bottom: 18px; display: flex; align-items: center; gap: 8px; }

  .overall-row { display: flex; justify-content: space-between; font-size: 13px; color: var(--text-secondary); margin-bottom: 8px; }
  .bar-track { height: 8px; border-radius: 999px; background: var(--surface); border: 1px solid var(--border-glass); overflow: hidden; margin-bottom: 24px; }
  .bar-fill { height: 100%; background: var(--gradient-main); border-radius: 999px; }

  .ring-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; text-align: center; }
  .ring-wrap { width: 74px; height: 74px; margin: 0 auto 8px; }
  .ring-name { font-size: 12px; color: var(--text-secondary); }

  .activity-item { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--border-glass); }
  .activity-item:last-child { border-bottom: none; }
  .activity-icon {
    width: 30px; height: 30px; border-radius: 50%; flex: 0 0 auto;
    background: var(--surface); border: 1px solid var(--border-glass);
    display: flex; align-items: center; justify-content: center; font-size: 13px;
  }
  .activity-text { font-size: 13.5px; }
  .activity-time { font-size: 11.5px; color: var(--text-muted); margin-top: 2px; }
  .empty-note { color: var(--text-muted); font-size: 13px; text-align: center; padding: 20px 0; }

  @media (max-width: 1080px) {
    .top-grid, .bottom-grid { grid-template-columns: 1fr; }
    .feature-grid { grid-template-columns: repeat(2, 1fr); }
    .stat-row { grid-template-columns: repeat(2, 1fr); }
    .main-col { margin-left: 0; }
    .sidebar {
      z-index: 50; box-shadow: 0 0 40px rgba(0,0,0,0.5);
      transform: translateX(-100%); transition: transform 0.25s ease;
    }
    .sidebar.open { transform: translateX(0); }
    .menu-toggle { display: flex; }
    .sidebar-close { display: flex; }
    .search-wrap { display: none; }
  }
  @media (max-width: 640px) {
    .feature-grid { grid-template-columns: 1fr; }
    .stat-row { grid-template-columns: repeat(2, 1fr); }
    .dash-wrap { padding: 24px 16px 60px; }
    .topbar { padding: 16px 18px; }
    .sidebar { width: 82vw; max-width: 300px; }
  }

  /* Idioms & Phrases modal */
  .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.6); display: none; align-items: center; justify-content: center; z-index: 100; backdrop-filter: blur(4px); }
  .modal-overlay.show { display: flex; }
  .modal-box { padding: 40px; text-align: center; max-width: 380px; }
  .modal-title { font-size: 20px; margin-bottom: 24px; }
  .modal-choices { display: flex; gap: 20px; justify-content: center; }
  .modal-choice { width: 120px; height: 120px; border-radius: 50%; background: var(--surface); border: 1px solid var(--border-glass); display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; font-weight: 700; transition: box-shadow 0.15s ease, border-color 0.15s ease; }
  .modal-choice:hover { border-color: var(--accent-blue); box-shadow: var(--shadow-glow); }
  .modal-choice .letter { font-size: 30px; font-family: var(--font-display); }
  .modal-choice .label { font-size: 12px; color: var(--text-secondary); font-weight: 500; }
  .modal-close { margin-top: 24px; font-size: 13px; color: var(--text-muted); cursor: pointer; }
</style>
</head>
<body>

<nav class="sidebar">
  <div class="sidebar-logo">
    <div class="sidebar-logo-badge">📖</div>
    <div>
      <div class="sidebar-logo-text gradient-text">SpeakWise</div>
      <div class="sidebar-logo-sub">Learn English with Tamil</div>
    </div>
    <button class="sidebar-close" id="sidebarClose" aria-label="Close menu">✕</button>
  </div>

  <div class="sidebar-scroll" id="sidebarScroll">
    <div class="nav-group">
      <div class="nav-item active" data-href="dashboard.php"><span class="nav-icon">🏠</span> Dashboard</div>
      <div class="nav-item" data-href="vocabulary.php"><span class="nav-icon">🔤</span> Vocabulary</div>
      <div class="nav-item" data-href="grammar.php"><span class="nav-icon">📖</span> Grammar</div>
      <div class="nav-item" data-href="daily_conversation.php"><span class="nav-icon">💬</span> Conversations</div>
      <div class="nav-item" data-modal="1"><span class="nav-icon">❝❞</span> Idioms &amp; Phrases</div>
      <div class="nav-item" data-href="quizzes.php"><span class="nav-icon">❓</span> Quiz</div>
      <div class="nav-item" data-href="ai_chat.php"><span class="nav-icon">🤖</span> AI Chat Practice</div>
      <div class="nav-item" data-href="progress.php"><span class="nav-icon">📊</span> Progress</div>
      <div class="nav-item" data-href="profile.php"><span class="nav-icon">👤</span> Profile</div>
      <div class="nav-item" data-href="settings.php"><span class="nav-icon">⚙️</span> Settings</div>
    </div>

    <div class="nav-divider"></div>
    <div class="nav-group">
      <div class="nav-label">More modules</div>
      <div class="nav-item" data-href="homophones.php"><span class="nav-icon">🔊</span> Homophones</div>
      <div class="nav-item" data-href="daily_challenge.php"><span class="nav-icon">🔥</span> Daily Challenge</div>
      <div class="nav-item" data-href="placement.php"><span class="nav-icon">🎯</span> Placement Test</div>
      <div class="nav-item" data-href="reading.php"><span class="nav-icon">📚</span> Reading</div>
      <div class="nav-item" data-href="listening.php"><span class="nav-icon">🎧</span> Listening</div>
      <div class="nav-item" data-href="writing.php"><span class="nav-icon">✍️</span> Writing</div>
      <div class="nav-item" data-href="document_grammar.php"><span class="nav-icon">📄</span> Document Grammar Checker</div>
      <div class="nav-item" data-href="picture_description.php"><span class="nav-icon">🖼️</span> Picture Description</div>
      <div class="nav-item" data-href="favorites.php"><span class="nav-icon">⭐</span> Favorites</div>
      <div class="nav-item" data-href="achievements.php"><span class="nav-icon">🏆</span> Achievements</div>
      <div class="nav-item" data-href="final_assessment.php"><span class="nav-icon">🎓</span> Final Assessment</div>
      <div class="nav-item" data-href="certificate.php"><span class="nav-icon">📜</span> Certificate</div>
      <div class="nav-item" data-href="notifications.php"><span class="nav-icon">🔔</span> Notifications</div>
      <?php if ($isAdmin): ?>
      <div class="nav-item" data-href="admin/index.php"><span class="nav-icon">🛠</span> Admin Panel</div>
      <?php endif; ?>
    </div>
  </div>
  <script>
  (function() {
    // Restore the sidebar's remembered scroll position immediately, before
    // the rest of the page finishes loading, so it never visibly jumps to top.
    var scroller = document.getElementById('sidebarScroll');
    var saved = sessionStorage.getItem('sw_sidebar_scroll');
    if (saved !== null) {
      scroller.scrollTop = parseInt(saved, 10) || 0;
    } else {
      // First time in this tab: no saved position yet — just make sure the
      // active module is visible without forcing the sidebar to the top.
      var active = scroller.querySelector('.nav-item.active');
      if (active) active.scrollIntoView({ block: 'nearest' });
    }
    var persist = function() { sessionStorage.setItem('sw_sidebar_scroll', scroller.scrollTop); };
    scroller.addEventListener('scroll', persist, { passive: true });
    // Belt-and-suspenders: also save right before a full-page navigation fires.
    scroller.querySelectorAll('.nav-item').forEach(function(item) {
      item.addEventListener('click', persist);
    });
    window.addEventListener('pagehide', persist);
  })();
  </script>

  <div class="sidebar-bottom">
    <div class="nav-divider"></div>
    <div class="nav-item logout" id="logoutBtn"><span class="nav-icon">↩</span> Logout</div>
  </div>
</nav>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="main-col">
  <div class="topbar">
    <div class="topbar-left">
      <button class="menu-toggle" id="menuToggle" aria-label="Open menu">☰</button>
      <div class="search-wrap">
        <input class="search-input" type="text" id="searchInput" placeholder="Search lessons, vocabulary…" autocomplete="off">
        <div class="search-results glass-card" id="searchResults"></div>
      </div>
    </div>
    <div class="topbar-right">
      <a href="notifications.php" class="icon-btn" id="bellBtn">🔔<span class="icon-badge" id="bellBadge"></span></a>
      <a href="profile.php" class="profile-link">
        <span class="text-muted" style="font-size:14px;">Hello, <?= htmlspecialchars($userName) ?></span>
        <div class="avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
      </a>
    </div>
  </div>

  <div class="dash-wrap">

    <div class="top-grid">
      <div class="welcome-card glass-card">
        <h1>Welcome back, <span class="gradient-text"><?= htmlspecialchars($userName) ?></span> 👋</h1>
        <p>Let's learn something new today.</p>
        <div class="stat-row" id="statRow">
          <div class="stat-tile"><div class="stat-icon" style="background:rgba(79,105,251,0.15);">📘</div><div class="stat-value" id="stLessons">—</div><div class="stat-label">Lessons Completed</div></div>
          <div class="stat-tile"><div class="stat-icon" style="background:rgba(52,211,153,0.15);">🏆</div><div class="stat-value" id="stQuizzes">—</div><div class="stat-label">Quizzes Taken</div></div>
          <div class="stat-tile"><div class="stat-icon" style="background:rgba(139,63,243,0.15);">⭐</div><div class="stat-value" id="stScore">—</div><div class="stat-label">Average Score</div></div>
          <div class="stat-tile"><div class="stat-icon" style="background:rgba(251,191,36,0.15);">🔥</div><div class="stat-value" id="stStreak">—</div><div class="stat-label">Day Streak</div></div>
        </div>
      </div>

      <div class="vocab-card glass-card">
        <h3>Daily Vocabulary</h3>
        <div id="vocabBody">
          <div class="empty-note">Loading…</div>
        </div>
        <button class="btn btn-primary btn-block" id="nextWordBtn" style="display:none;">Next Word →</button>
      </div>
    </div>

    <div class="challenge-card glass-card" id="challengeCard">
      <div class="challenge-left">
        <div class="challenge-badge">🔥 <span id="challengeDayLabel">Day — Challenge</span></div>
        <div class="challenge-category" id="challengeCategory"></div>
        <div class="challenge-title" id="challengeTitle">Loading today's challenge…</div>
        <div class="challenge-tamil" id="challengeTamil"></div>
        <div class="challenge-desc" id="challengeDesc"></div>
      </div>
      <div class="challenge-right">
        <button class="btn btn-primary" id="challengeActionBtn" disabled>Loading…</button>
      </div>
    </div>

    <div class="feature-grid" id="featureGrid">
      <div class="feature-card glass-card"><div class="empty-note">Loading modules…</div></div>
    </div>

    <div class="bottom-grid">
      <div class="progress-card glass-card">
        <div class="card-heading">📊 Your Progress</div>
        <div class="overall-row"><span>Overall Progress</span><span id="overallPct">—</span></div>
        <div class="bar-track"><div class="bar-fill" id="overallBar" style="width:0%"></div></div>
        <div class="ring-row" id="ringRow"></div>
      </div>

      <div class="activity-card glass-card">
        <div class="card-heading">🕒 Recent Activity</div>
        <div id="activityList"><div class="empty-note">Loading…</div></div>
      </div>
    </div>

  </div>
</div>

<div class="modal-overlay" id="idiomsModal">
  <div class="modal-box glass-card">
    <div class="modal-title">Choose what to explore</div>
    <div class="modal-choices">
      <a href="idioms.php" class="modal-choice"><span class="letter">I</span><span class="label">Idioms</span></a>
      <a href="phrases.php" class="modal-choice"><span class="letter">P</span><span class="label">Phrases</span></a>
    </div>
    <div class="modal-close" id="closeModal">Close</div>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script>
// ---------- Sidebar navigation ----------
document.querySelectorAll('.nav-item[data-href]').forEach(item => {
  item.addEventListener('click', () => { window.location.href = item.dataset.href; });
});
document.querySelectorAll('.nav-item[data-modal]').forEach(item => {
  item.addEventListener('click', () => document.getElementById('idiomsModal').classList.add('show'));
});
document.getElementById('closeModal').addEventListener('click', () => {
  document.getElementById('idiomsModal').classList.remove('show');
});
document.getElementById('idiomsModal').addEventListener('click', (e) => {
  if (e.target.id === 'idiomsModal') e.target.classList.remove('show');
});
document.getElementById('logoutBtn').addEventListener('click', async () => {
  await apiCall('../api/logout.php', 'POST');
  window.location.href = 'login.php';
});

// ---------- Mobile sidebar drawer ----------
const sidebarEl = document.querySelector('.sidebar');
const overlayEl = document.getElementById('sidebarOverlay');
function closeSidebar() { sidebarEl.classList.remove('open'); overlayEl.classList.remove('show'); }
document.getElementById('menuToggle').addEventListener('click', () => {
  sidebarEl.classList.add('open');
  overlayEl.classList.add('show');
});
overlayEl.addEventListener('click', closeSidebar);
document.getElementById('sidebarClose').addEventListener('click', closeSidebar);
document.querySelectorAll('.nav-item').forEach(item => item.addEventListener('click', closeSidebar));

// ---------- Live search ----------
const searchInput = document.getElementById('searchInput');
const searchResults = document.getElementById('searchResults');
let searchTimer = null;

function renderSearchResults(results) {
  if (!results.length) {
    searchResults.innerHTML = '<div class="empty-note">No matches found.</div>';
    searchResults.classList.add('show');
    return;
  }
  searchResults.innerHTML = results.map(r => `
    <div class="search-result-item" data-link="${r.link}">
      <div class="search-result-type">${r.type}</div>
      <div class="search-result-title">${r.title}</div>
      ${r.subtitle ? `<div class="search-result-sub">${r.subtitle}</div>` : ''}
    </div>
  `).join('');
  searchResults.querySelectorAll('.search-result-item').forEach(el => {
    el.addEventListener('click', () => { window.location.href = el.dataset.link; });
  });
  searchResults.classList.add('show');
}

searchInput.addEventListener('input', () => {
  clearTimeout(searchTimer);
  const q = searchInput.value.trim();
  if (q.length < 2) { searchResults.classList.remove('show'); return; }
  searchTimer = setTimeout(async () => {
    const res = await apiCall(`../api/search.php?q=${encodeURIComponent(q)}`);
    if (res.success) renderSearchResults(res.results);
  }, 300);
});
document.addEventListener('click', (e) => {
  if (!e.target.closest('.search-wrap')) searchResults.classList.remove('show');
});

// ---------- Notification bell badge ----------
fetch('../api/notifications.php', { credentials: 'same-origin' })
  .then(r => r.json())
  .then(res => {
    if (res.success && res.unread_count > 0) {
      const b = document.getElementById('bellBadge');
      b.textContent = res.unread_count > 9 ? '9+' : res.unread_count;
      b.style.display = 'flex';
    }
  }).catch(() => {});

// ---------- Ring (circular progress) helper ----------
function ringSVG(pct, color) {
  const r = 30, c = 2 * Math.PI * r;
  const offset = c - (pct / 100) * c;
  return `
    <svg viewBox="0 0 74 74" width="74" height="74">
      <circle cx="37" cy="37" r="${r}" fill="none" stroke="var(--border-glass)" stroke-width="7"/>
      <circle cx="37" cy="37" r="${r}" fill="none" stroke="${color}" stroke-width="7"
        stroke-dasharray="${c}" stroke-dashoffset="${offset}" stroke-linecap="round"
        transform="rotate(-90 37 37)"/>
      <text x="37" y="42" text-anchor="middle" font-size="14" font-weight="700" fill="var(--text-primary)">${pct}%</text>
    </svg>`;
}

function renderVocab(w) {
  const body = document.getElementById('vocabBody');
  if (!w) { body.innerHTML = '<div class="empty-note">No vocabulary yet.</div>'; return; }
  body.innerHTML = `
    <div class="vocab-word-row">
      <div class="vocab-word">${w.english_word}</div>
      <button class="speak-btn" id="speakWordBtn">🔊</button>
    </div>
    <div class="vocab-block"><div class="vocab-label">Tamil Meaning</div><div class="vocab-tamil">${w.tamil_word || ''}</div></div>
    ${w.example_sentence_en ? `<div class="vocab-block"><div class="vocab-label">Example Sentence</div><div class="vocab-example">${w.example_sentence_en}</div></div>` : ''}
  `;
  document.getElementById('speakWordBtn').addEventListener('click', () => {
    if ('speechSynthesis' in window) {
      const u = new SpeechSynthesisUtterance(w.english_word);
      u.lang = 'en-US';
      speechSynthesis.speak(u);
    }
  });
  document.getElementById('nextWordBtn').style.display = 'block';
}

function renderFeatures(data) {
  const nl = data.next_lesson;
  const idiom = data.idiom_of_day;
  const grid = document.getElementById('featureGrid');
  grid.innerHTML = `
    <div class="feature-card glass-card">
      <div class="feature-head"><div class="feature-icon">📘</div><div class="feature-eyebrow">Grammar Lesson</div></div>
      <div class="feature-title">${nl ? nl.title : 'Grammar'}</div>
      <div class="feature-sub">${nl && nl.tamil_title ? nl.tamil_title : 'Learn a new grammar topic with examples.'}</div>
      <a href="${nl ? `grammar_lesson.php?topic=${encodeURIComponent(nl.topic_slug)}&lesson=${encodeURIComponent(nl.lesson_slug)}` : 'grammar.php'}" class="btn btn-primary">Start Lesson</a>
    </div>
    <div class="feature-card glass-card placement-card">
      <div class="placement-text">
        <div class="feature-head"><div class="feature-icon">🎯</div><div class="feature-eyebrow">Optional</div></div>
        <div class="feature-title">Placement Test</div>
        <div class="feature-sub">Find your English level with a quick 10-question assessment.</div>
      </div>
      <a href="placement.php" class="btn">Take Placement Test</a>
    </div>
    <div class="feature-card glass-card">
      <div class="feature-head"><div class="feature-icon">💬</div><div class="feature-eyebrow">Conversations</div></div>
      <div class="feature-title">Common Conversations</div>
      <div class="feature-sub">Practice Tamil to English conversations for daily use.</div>
      <a href="daily_conversation.php" class="btn btn-primary">Start Practice</a>
    </div>
    <div class="feature-card glass-card">
      <div class="feature-head"><div class="feature-icon">❝❞</div><div class="feature-eyebrow">Idioms &amp; Phrases</div></div>
      <div class="feature-title">${idiom ? idiom.idiom_text : 'A Piece of Cake'}</div>
      <div class="feature-sub">${idiom ? idiom.tamil_meaning : 'Meaning: Very easy'}</div>
      <a href="idioms.php" class="btn btn-primary">Learn More</a>
    </div>
    <div class="feature-card glass-card">
      <div class="feature-head"><div class="feature-icon">❓</div><div class="feature-eyebrow">Quiz Time</div></div>
      <div class="feature-title">Test your English!</div>
      <div class="feature-sub">Take quizzes and improve your skills.</div>
      <a href="quizzes.php" class="btn btn-primary">Start Quiz</a>
    </div>
  `;
}

const ACTIVITY_ICON = { grammar_quiz: '📘', quiz: '❓', achievement: '🏆' };
function timeAgo(ts) {
  const diff = (Date.now() - new Date(ts.replace(' ', 'T'))) / 1000;
  if (diff < 3600) return Math.max(1, Math.round(diff / 60)) + ' min ago';
  if (diff < 86400) return Math.round(diff / 3600) + ' hours ago';
  return Math.round(diff / 86400) + ' days ago';
}
function renderActivity(items) {
  const el = document.getElementById('activityList');
  if (!items || !items.length) { el.innerHTML = '<div class="empty-note">No activity yet — start a lesson or quiz!</div>'; return; }
  el.innerHTML = items.map(a => `
    <div class="activity-item">
      <div class="activity-icon">${ACTIVITY_ICON[a.kind] || '•'}</div>
      <div>
        <div class="activity-text">${
          a.kind === 'achievement'
            ? `Earned the "${a.label}" achievement`
            : `Scored ${a.score}/${a.total_questions} in ${a.label}`
        }</div>
        <div class="activity-time">${timeAgo(a.ts)}</div>
      </div>
    </div>
  `).join('');
}

async function loadDashboard() {
  const res = await apiCall('../api/dashboard_summary.php');
  if (!res.success) { showToast('Failed to load dashboard.', 'error'); return; }

  document.getElementById('stLessons').textContent = res.stats.lessons_completed + ' / ' + res.stats.total_lessons;
  document.getElementById('stQuizzes').textContent = res.stats.quizzes_taken;
  document.getElementById('stScore').textContent = res.stats.average_score + '%';
  document.getElementById('stStreak').textContent = res.stats.day_streak;

  renderVocab(res.daily_word);
  renderFeatures(res);

  document.getElementById('overallPct').textContent = res.overall_progress + '%';
  document.getElementById('overallBar').style.width = res.overall_progress + '%';

  const rings = [
    ['Vocabulary', res.module_progress.vocabulary, 'var(--accent-blue)'],
    ['Grammar', res.module_progress.grammar, 'var(--accent-violet)'],
    ['Conversations', res.module_progress.conversations, 'var(--accent-cyan)'],
    ['Quizzes', res.module_progress.quizzes, 'var(--warning)'],
  ];
  document.getElementById('ringRow').innerHTML = rings.map(([name, pct, color]) => `
    <div><div class="ring-wrap">${ringSVG(pct, color)}</div><div class="ring-name">${name}</div></div>
  `).join('');

  renderActivity(res.recent_activity);
}

document.getElementById('nextWordBtn').addEventListener('click', async () => {
  const res = await apiCall('../api/dashboard_summary.php?random_word=1');
  if (res.success) renderVocab(res.daily_word);
});

// ---------- Daily Challenge (Day-N, auto-rotating) ----------
const CHALLENGE_CATEGORY_LABEL = {
  speaking: 'Speaking', vocabulary: 'Vocabulary', grammar: 'Grammar',
  pronunciation: 'Pronunciation', conversation: 'Conversation',
  daily_life: 'Daily Life', interview: 'Interview English', tamil_to_english: 'Tamil → English',
};

// Dashboard shows today's topic; the actual challenge lives in the sidebar's
// Daily Challenge module (daily_challenge.php). "Completed" reflects whether the
// user has really completed it there, never just clicking Start.
function renderChallenge(res, completed) {
  const btn = document.getElementById('challengeActionBtn');
  const ok = res && res.success && res.challenge;
  document.getElementById('challengeDayLabel').textContent = ok ? `Day ${res.day_number} Challenge` : 'Daily Challenge';
  document.getElementById('challengeCategory').textContent = ok ? (CHALLENGE_CATEGORY_LABEL[res.challenge.category] || res.challenge.category) : '';
  document.getElementById('challengeTitle').textContent = ok ? res.challenge.title : "Today's Daily Challenge";
  document.getElementById('challengeTamil').textContent = ok ? (res.challenge.tamil_title || '') : '';
  document.getElementById('challengeDesc').textContent = ok
    ? res.challenge.instructions.replace(/^speak or write\b/i, 'Write')
    : 'Practice English every day to build your streak.';

  btn.disabled = false;
  if (completed) {
    btn.textContent = 'Completed ✅';
    btn.classList.add('completed');
    btn.disabled = true;
  } else {
    btn.textContent = 'Start Challenge';
    btn.classList.remove('completed');
  }
}

async function loadChallenge() {
  let topic = null, completed = false;
  try { topic = await apiCall('../api/daily_topic_challenge.php'); } catch (e) {}
  try {
    const d = await apiCall('../api/daily_challenge.php');
    completed = !!(d && d.success && d.challenge && d.challenge.completed_today);
  } catch (e) {}
  renderChallenge(topic, completed);
}

// "Start Challenge" opens the Daily Challenge module (same page as the sidebar item).
// It does NOT mark anything complete.
document.getElementById('challengeActionBtn').addEventListener('click', () => {
  window.location.href = 'daily_challenge.php';
});

loadChallenge();
loadDashboard();
</script>
</body>
</html>
