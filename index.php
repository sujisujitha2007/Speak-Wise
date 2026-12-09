<?php
require_once __DIR__ . '/config/app.php';
startSecureSession();
if (!empty($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>SpeakWise — AI English Learning for Tamil Speakers</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">
<style>
  html, body { height: 100%; overflow: hidden; }

  .home-shell {
    height: 100vh;
    display: flex;
    flex-direction: column;
    padding: 28px 56px;
  }

  /* ---------- Header: logo only, no top login (per project spec) ---------- */
  .home-header {
    display: flex;
    align-items: center;
    flex: 0 0 auto;
  }
  .logo-badge {
    width: 44px; height: 44px;
    border-radius: 50% 50% 50% 6px;
    background: var(--accent-badge);
    box-shadow: 0 0 22px rgba(97, 55, 251, 0.55);
    display: flex; align-items: center; justify-content: center;
  }
  .logo-badge svg { width: 20px; height: 20px; }
  .logo-word {
    margin-left: 12px;
    font-family: var(--font-display);
    font-size: 22px;
    font-weight: 700;
  }
  .logo-word .accent { background: var(--gradient-main); -webkit-background-clip: text; background-clip: text; color: transparent; }

  /* ---------- Hero ---------- */
  .hero {
    flex: 1 1 auto;
    display: grid;
    grid-template-columns: 1fr 1.05fr;
    align-items: center;
    gap: 24px;
    min-height: 0;
    min-width: 0;
  }

  .hero-left { max-width: 540px; min-width: 0; }

  .hero-title {
    font-size: 50px;
    line-height: 1.08;
    letter-spacing: -0.02em;
  }
  .hero-title .accent { background: var(--gradient-main); -webkit-background-clip: text; background-clip: text; color: transparent; }

  .hero-underline {
    width: 110px; height: 4px; border-radius: 4px;
    background: var(--gradient-main);
    margin: 18px 0 20px;
  }

  .hero-desc { color: var(--text-secondary); font-size: 15px; line-height: 1.6; margin-bottom: 10px; }
  .hero-desc.small { font-size: 14px; color: var(--text-muted); margin-bottom: 22px; }

  .feature-list { display: flex; flex-direction: column; gap: 14px; margin-bottom: 30px; }
  .feature-item { display: flex; align-items: center; gap: 14px; font-size: 14.5px; color: var(--text-primary); }
  .feature-icon {
    width: 34px; height: 34px; flex: 0 0 auto;
    border-radius: 9px;
    border: 1px solid var(--border-glass);
    background: rgba(139, 63, 243, 0.08);
    display: flex; align-items: center; justify-content: center;
  }
  .feature-icon svg { width: 16px; height: 16px; stroke: var(--accent-violet); }

  .hero-cta {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 15px 34px;
  }
  .hero-cta svg { width: 16px; height: 16px; }

  /* ---------- Hero illustration: blended into the page, no visible box/card edge ---------- */
  .hero-right {
    position: relative;
    height: 100%;
    min-width: 0;
    min-height: 0;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  /* Ambient glow behind the illustration, tying it into the page background */
  .hero-right::before {
    content: '';
    position: absolute;
    inset: 4% 0;
    background:
      radial-gradient(ellipse closest-side at 46% 40%, rgba(47, 105, 251, 0.34), transparent 100%),
      radial-gradient(ellipse closest-side at 60% 66%, rgba(139, 63, 243, 0.28), transparent 100%);
    filter: blur(40px);
    z-index: 0;
    pointer-events: none;
  }
  .hero-right img {
    position: relative;
    z-index: 1;
    display: block;
    max-height: 100%;
    max-width: 100%;
    width: auto;
    height: auto;
    object-fit: contain;
    /* The artwork's own near-black backdrop drops out against the page background... */
    mix-blend-mode: screen;
    /* ...and the edges fade out softly, so there is no rectangular boundary. */
    -webkit-mask-image: radial-gradient(ellipse 54% 58% at 50% 50%, #000 66%, transparent 100%);
            mask-image: radial-gradient(ellipse 54% 58% at 50% 50%, #000 66%, transparent 100%);
    filter: drop-shadow(0 0 28px rgba(79, 125, 255, 0.28));
  }

  @media (max-width: 980px) {
    html, body { overflow: auto; }
    .home-shell { height: auto; padding: 24px; }
    .hero { grid-template-columns: 1fr; text-align: center; }
    .hero-left { max-width: none; margin: 0 auto; }
    .hero-underline { margin-left: auto; margin-right: auto; }
    .feature-list { align-items: flex-start; max-width: 320px; margin: 0 auto 30px; }
    .hero-title { font-size: 36px; }
    .hero-right { margin-top: 8px; height: auto; }
    .hero-right img { width: min(100%, 520px); max-height: none; }
  }
  @media (max-width: 480px) {
    .home-shell { padding: 20px 16px; }
    .hero-title { font-size: 32px; }
    .hero-right img { width: 100%; }
  }
</style>
</head>
<body>

<div class="home-shell">

  <div class="home-header">
    <div class="logo-badge">
      <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M12 4v16M8 8v8M16 8v8M4 11v2M20 11v2" stroke="white" stroke-width="2" stroke-linecap="round"/>
      </svg>
    </div>
    <div class="logo-word">Speak<span class="accent">Wise</span></div>
  </div>

  <div class="hero">
    <div class="hero-left">
      <h1 class="hero-title">Speak English,<br><span class="accent">Speak Wise.</span></h1>
      <div class="hero-underline"></div>

      <p class="hero-desc">Your AI powered English learning partner for Tamil speakers.</p>
      <p class="hero-desc small">Learn naturally with AI conversations, grammar correction, vocabulary building, pronunciation practice and interactive lessons.</p>

      <div class="feature-list">
        <div class="feature-item">
          <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg></div>
          <span>Learn in Tamil</span>
        </div>
        <div class="feature-item">
          <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg></div>
          <span>AI Conversation Practice</span>
        </div>
        <div class="feature-item">
          <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12h3l2-7 4 14 3-9 2 4h6"/></svg></div>
          <span>Improve Pronunciation</span>
        </div>
        <div class="feature-item">
          <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M23 6l-9.5 9.5-5-5L1 18"/><path d="M17 6h6v6"/></svg></div>
          <span>Track Your Progress</span>
        </div>
      </div>

      <a href="pages/login.php" class="btn btn-primary hero-cta">
        Login to Get Started
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
    </div>

    <div class="hero-right">
      <img src="assets/images/hero-illustration.png" alt="SpeakWise AI tutor helping a student practice English">
    </div>
  </div>

</div>

</body>
</html>
