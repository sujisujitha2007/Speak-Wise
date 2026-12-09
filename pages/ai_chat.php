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
<title>AI Chat & Speaking — SpeakWise</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
  html, body { height: 100%; overflow: hidden; }
  body { display: flex; flex-direction: column; }

  .topbar {
    display: flex; align-items: center; justify-content: space-between;
    padding: 16px 24px; border-bottom: 1px solid var(--border-glass); flex: 0 0 auto;
  }
  .topbar-left { display: flex; align-items: center; gap: 14px; }
  .topbar-logo { font-family: var(--font-display); font-weight: 700; font-size: 17px; }
  .topbar-title { font-size: 14px; color: var(--text-secondary); }
  .topbar-right { display: flex; align-items: center; gap: 10px; }
  .icon-btn {
    width: 36px; height: 36px; border-radius: 10px; border: 1px solid var(--border-glass);
    background: var(--surface); display: flex; align-items: center; justify-content: center;
    font-size: 15px; color: var(--text-secondary);
  }
  .icon-btn:hover { background: var(--surface-hover); }
  .small-btn {
    font-size: 13px; padding: 8px 14px; border-radius: 10px; border: 1px solid var(--border-glass);
    background: var(--surface); color: var(--text-secondary);
  }
  .small-btn:hover { background: var(--surface-hover); }

  .chat-shell { flex: 1 1 auto; display: flex; min-height: 0; }

  /* ---------- History sidebar ---------- */
  .history-panel {
    width: 260px; flex: 0 0 auto; border-right: 1px solid var(--border-glass);
    padding: 16px; overflow-y: auto; display: none;
  }
  .history-panel.show { display: block; }
  .history-panel h3 { font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 12px; }
  .history-item { padding: 10px 12px; border-radius: 10px; margin-bottom: 6px; cursor: pointer; font-size: 13px; color: var(--text-secondary); }
  .history-item:hover, .history-item.active { background: var(--surface); color: var(--text-primary); }
  .new-chat-btn { width: 100%; margin-bottom: 14px; }

  /* ---------- Message area ---------- */
  .chat-main { flex: 1 1 auto; display: flex; flex-direction: column; min-width: 0; }
  .messages { flex: 1 1 auto; overflow-y: auto; padding: 24px; display: flex; flex-direction: column; gap: 18px; }

  .msg-row { display: flex; gap: 10px; max-width: 720px; }
  .msg-row.user { align-self: flex-end; flex-direction: row-reverse; }
  .msg-avatar {
    width: 30px; height: 30px; border-radius: 50%; flex: 0 0 auto;
    display: flex; align-items: center; justify-content: center; font-size: 14px;
  }
  .msg-avatar.ai { background: var(--gradient-main); }
  .msg-avatar.user { background: var(--surface); border: 1px solid var(--border-glass); }

  .msg-bubble-wrap { display: flex; flex-direction: column; gap: 4px; }
  .msg-row.user .msg-bubble-wrap { align-items: flex-end; }
  .msg-bubble {
    padding: 13px 16px; border-radius: 16px; font-size: 14.5px; line-height: 1.55;
    white-space: pre-wrap;
  }
  .msg-row.ai .msg-bubble { background: var(--surface); border: 1px solid var(--border-glass); border-top-left-radius: 4px; }
  .msg-row.user .msg-bubble { background: var(--gradient-main); color: #061018; border-top-right-radius: 4px; }

  .msg-meta { display: flex; align-items: center; gap: 10px; font-size: 11px; color: var(--text-muted); }
  .msg-actions { display: flex; gap: 8px; opacity: 0; transition: opacity 0.15s ease; }
  .msg-row:hover .msg-actions { opacity: 1; }
  .msg-action-btn { background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 12px; }
  .msg-action-btn:hover { color: var(--text-primary); }

  .typing-indicator { display: flex; gap: 4px; padding: 4px 0; }
  .typing-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--text-muted); animation: bounce 1.2s infinite ease-in-out; }
  .typing-dot:nth-child(2) { animation-delay: 0.15s; }
  .typing-dot:nth-child(3) { animation-delay: 0.3s; }
  @keyframes bounce { 0%, 60%, 100% { transform: translateY(0); opacity: 0.5; } 30% { transform: translateY(-4px); opacity: 1; } }

  .regen-row { align-self: flex-start; margin-left: 40px; }

  /* ---------- Voice status ---------- */
  .voice-status {
    text-align: center; padding: 8px; font-size: 13px; color: var(--accent-cyan);
    display: none;
  }
  .voice-status.show { display: block; }

  /* ---------- Input bar ---------- */
  .input-bar { flex: 0 0 auto; padding: 16px 24px 22px; border-top: 1px solid var(--border-glass); }
  .input-row {
    display: flex; align-items: flex-end; gap: 10px;
    max-width: 760px; margin: 0 auto;
    background: var(--surface); border: 1px solid var(--border-glass);
    border-radius: 20px; padding: 8px 8px 8px 18px;
  }
  .input-row textarea {
    flex: 1 1 auto; background: none; border: none; outline: none; resize: none;
    color: var(--text-primary); font-family: var(--font-body); font-size: 14.5px;
    max-height: 120px; padding: 8px 0;
  }
  .mic-btn, .send-btn, .turtle-btn {
    width: 40px; height: 40px; border-radius: 50%; border: none; flex: 0 0 auto;
    display: flex; align-items: center; justify-content: center; font-size: 16px;
  }
  .mic-btn { background: var(--surface); color: var(--text-secondary); border: 1px solid var(--border-glass); }
  .mic-btn.recording { background: rgba(248,113,113,0.15); color: var(--error); border-color: rgba(248,113,113,0.4); animation: pulse-mic 1.2s infinite; }
  .turtle-btn { background: var(--surface); color: var(--text-secondary); border: 1px solid var(--border-glass); cursor: pointer; }
  .turtle-btn:hover { border-color: var(--accent-cyan); }
  .turtle-btn.speaking { background: rgba(79,105,251,0.18); border-color: var(--accent-cyan); color: var(--text-primary); }
  .turtle-btn:disabled { opacity: 0.5; cursor: default; }
  @keyframes pulse-mic { 0%,100% { box-shadow: 0 0 0 0 rgba(248,113,113,0.4); } 50% { box-shadow: 0 0 0 8px rgba(248,113,113,0); } }
  .send-btn { background: var(--gradient-main); color: #061018; }
  .send-btn:disabled { opacity: 0.4; }

  .voice-toggle-row { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 10px; font-size: 12.5px; color: var(--text-muted); }
  .switch { position: relative; width: 34px; height: 19px; }
  .switch input { opacity: 0; width: 0; height: 0; }
  .slider { position: absolute; inset: 0; background: var(--surface); border: 1px solid var(--border-glass); border-radius: 999px; cursor: pointer; transition: 0.15s; }
  .slider::before { content: ""; position: absolute; width: 13px; height: 13px; left: 3px; top: 2px; background: var(--text-muted); border-radius: 50%; transition: 0.15s; }
  .switch input:checked + .slider { background: rgba(79,105,251,0.3); border-color: var(--accent-blue); }
  .switch input:checked + .slider::before { transform: translateX(15px); background: var(--accent-blue); }

  .empty-state { text-align: center; margin: auto; color: var(--text-muted); }
  .empty-state .icon { font-size: 34px; margin-bottom: 10px; }

  /* ---------- Confirm modal ---------- */
  .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.6); display: none; align-items: center; justify-content: center; z-index: 100; }
  .modal-overlay.show { display: flex; }
  .confirm-box { padding: 28px; max-width: 340px; text-align: center; }
  .confirm-actions { display: flex; gap: 10px; justify-content: center; margin-top: 20px; }

  @media (max-width: 760px) {
    .history-panel { position: fixed; inset: 0 20% 0 0; z-index: 50; background: var(--bg-navy); }
  }
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-left">
    <button class="icon-btn" id="historyToggle">☰</button>
    <div class="topbar-logo gradient-text">SpeakWise</div>
    <div class="topbar-title">AI Chat & Speaking</div>
  </div>
  <div class="topbar-right">
    <button class="small-btn" id="clearChatBtn">Clear Chat</button>
    <a href="dashboard.php" class="icon-btn" title="Dashboard">←</a>
  </div>
</div>

<div class="chat-shell">
  <div class="history-panel" id="historyPanel">
    <button class="btn btn-ghost btn-block new-chat-btn" id="newChatBtn">+ New Conversation</button>
    <h3>Recent</h3>
    <div id="historyList"></div>
  </div>

  <div class="chat-main">
    <div class="messages" id="messages">
      <div class="empty-state" id="emptyState">
        <div class="icon">🤖</div>
        <div>Say hello, ask a grammar question, or tap the mic to start speaking.</div>
        <div style="margin-top:6px; font-size:12.5px;">Tamil, English, or Tanglish — all welcome. 😊</div>
      </div>
    </div>
    <div class="voice-status" id="voiceStatus">Tap the microphone to speak</div>

    <div class="input-bar">
      <div class="input-row">
        <textarea id="messageInput" rows="1" placeholder="Type in Tamil, English, or Tanglish…"></textarea>
        
        <button class="mic-btn" id="micBtn" title="Speak">🎤</button>
        <button class="send-btn" id="sendBtn" disabled>➤</button>
      </div>
      <div class="voice-toggle-row">
        <label class="switch">
          <input type="checkbox" id="voiceReplyToggle">
          <span class="slider"></span>
        </label>
        <span>Speak AI replies aloud</span>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="clearModal">
  <div class="confirm-box glass-card">
    <div>Are you sure you want to clear this conversation?</div>
    <div class="confirm-actions">
      <button class="btn btn-ghost" id="cancelClear">Cancel</button>
      <button class="btn btn-primary" id="confirmClear">Clear</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="deleteModal">
  <div class="confirm-box glass-card">
    <div>Delete this message?</div>
    <div class="confirm-actions">
      <button class="btn btn-ghost" id="cancelDelete">Cancel</button>
      <button class="btn btn-primary" id="confirmDelete">Delete</button>
    </div>
  </div>
</div>

<script src="../assets/js/common.js"></script>
<script src="../assets/js/ai_chat.js"></script>
</body>
</html>
