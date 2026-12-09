/* SpeakWise — AI Chat & Speaking */

let currentConversationId = null;
let messages = [];           // local cache: {id, sender, message_text, sent_at}
let editingMessageId = null;
let pendingDeleteId = null;
let isRecording = false;
let recognition = null;
let lastAiReplyText = '';    // most recent AI reply text, for the 🐢 slow-replay button

const messagesEl   = document.getElementById('messages');
const emptyStateEl = document.getElementById('emptyState');
const inputEl      = document.getElementById('messageInput');
const sendBtn      = document.getElementById('sendBtn');
const micBtn       = document.getElementById('micBtn');
const turtleBtn    = document.getElementById('turtleBtn');
const voiceStatus  = document.getElementById('voiceStatus');
const voiceToggle  = document.getElementById('voiceReplyToggle');
const historyPanel = document.getElementById('historyPanel');
const historyList  = document.getElementById('historyList');

// ---------------------------------------------------------------------
// Rendering
// ---------------------------------------------------------------------

function formatTime(iso) {
  if (!iso) return '';
  const d = new Date(iso.replace(' ', 'T'));
  return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

function renderMessages() {
  if (!messages.length) {
    messagesEl.innerHTML = '';
    messagesEl.appendChild(emptyStateEl);
    return;
  }
  messagesEl.innerHTML = messages.map(m => messageRowHtml(m)).join('');
  attachMessageActionHandlers();

  // Regenerate button after the last AI message
  const last = messages[messages.length - 1];
  if (last.sender === 'ai') {
    const regenRow = document.createElement('div');
    regenRow.className = 'regen-row';
    regenRow.innerHTML = `<button class="small-btn" id="regenBtn">↻ Regenerate</button>`;
    messagesEl.appendChild(regenRow);
    document.getElementById('regenBtn').addEventListener('click', regenerateLast);
  }

  messagesEl.scrollTop = messagesEl.scrollHeight;
}

function messageRowHtml(m) {
  const isUser = m.sender === 'user';
  return `
    <div class="msg-row ${isUser ? 'user' : 'ai'}" data-id="${m.id}">
      <div class="msg-avatar ${isUser ? 'user' : 'ai'}">${isUser ? '🙂' : '🤖'}</div>
      <div class="msg-bubble-wrap">
        <div class="msg-bubble">${escapeHtml(m.message_text)}</div>
        <div class="msg-meta">
          <span>${formatTime(m.sent_at)}${m.edited_at ? ' · edited' : ''}</span>
          <div class="msg-actions">
            <button class="msg-action-btn" data-action="copy">Copy</button>
            ${isUser ? `<button class="msg-action-btn" data-action="edit">Edit</button>` : ''}
            <button class="msg-action-btn" data-action="delete">Delete</button>
            <button class="msg-action-btn" data-action="share">Share</button>
          </div>
        </div>
      </div>
    </div>
  `;
}

function attachMessageActionHandlers() {
  messagesEl.querySelectorAll('.msg-row').forEach(row => {
    const id = Number(row.dataset.id);
    row.querySelectorAll('.msg-action-btn').forEach(btn => {
      btn.addEventListener('click', () => handleMessageAction(btn.dataset.action, id));
    });
  });
}

function showTypingIndicator() {
  const row = document.createElement('div');
  row.className = 'msg-row ai';
  row.id = 'typingRow';
  row.innerHTML = `
    <div class="msg-avatar ai">🤖</div>
    <div class="msg-bubble-wrap">
      <div class="msg-bubble"><div class="typing-indicator"><span class="typing-dot"></span><span class="typing-dot"></span><span class="typing-dot"></span></div></div>
    </div>
  `;
  messagesEl.appendChild(row);
  messagesEl.scrollTop = messagesEl.scrollHeight;
}

function removeTypingIndicator() {
  document.getElementById('typingRow')?.remove();
}

// ---------------------------------------------------------------------
// History panel
// ---------------------------------------------------------------------

async function loadConversationsList() {
  const res = await apiCall('../api/chat_history.php?action=conversations');
  if (!res.success) return;
  historyList.innerHTML = res.conversations.map(c => `
    <div class="history-item ${c.conversation_id === currentConversationId ? 'active' : ''}" data-cid="${c.conversation_id}">
      ${escapeHtml(c.preview || 'New conversation')}
    </div>
  `).join('') || `<div class="text-muted" style="font-size:12.5px;">No conversations yet.</div>`;

  historyList.querySelectorAll('.history-item').forEach(item => {
    item.addEventListener('click', () => loadConversation(item.dataset.cid));
  });
}

async function loadConversation(conversationId) {
  const res = await apiCall(`../api/chat_history.php?action=messages&conversation_id=${encodeURIComponent(conversationId)}`);
  if (!res.success) { showToast('Failed to load conversation.', 'error'); return; }
  currentConversationId = conversationId;
  messages = res.messages;
  renderMessages();
  loadConversationsList();
}

function startNewConversation() {
  currentConversationId = null;
  messages = [];
  renderMessages();
  loadConversationsList();
}

// ---------------------------------------------------------------------
// Sending messages
// ---------------------------------------------------------------------

async function sendMessage() {
  const text = inputEl.value.trim();
  if (!text) return;

  if (editingMessageId) {
    await submitEdit(editingMessageId, text);
    return;
  }

  inputEl.value = '';
  autoResize();
  sendBtn.disabled = true;

  // Optimistic user bubble
  const tempId = 'temp-' + Date.now();
  messages.push({ id: tempId, sender: 'user', message_text: text, sent_at: new Date().toISOString() });
  renderMessages();
  showTypingIndicator();

  const res = await apiCall('../api/ai_chat.php', 'POST', {
    message: text,
    conversation_id: currentConversationId,
    input_mode: 'text',
  });

  removeTypingIndicator();

  if (!res.success) {
    showToast(res.message || 'Something went wrong. Please try again.', 'error');
    messages = messages.filter(m => m.id !== tempId);
    renderMessages();
    return;
  }

  currentConversationId = res.conversation_id;
  const tempMsg = messages.find(m => m.id === tempId);
  if (tempMsg) tempMsg.id = res.user_message_id;
  messages.push({ id: res.ai_message_id, sender: 'ai', message_text: res.reply, sent_at: new Date().toISOString() });
  renderMessages();
  loadConversationsList();

  lastAiReplyText = res.reply;
  if (voiceToggle.checked) speakText(res.reply);
}

async function submitEdit(messageId, newText) {
  inputEl.value = '';
  autoResize();
  sendBtn.textContent = '➤';
  const originalLabel = document.querySelector(`.msg-row[data-id="${messageId}"] .msg-bubble`);
  if (originalLabel) originalLabel.textContent = newText;

  // Drop everything after the edited message locally
  const idx = messages.findIndex(m => m.id === messageId);
  if (idx !== -1) {
    messages[idx].message_text = newText;
    messages = messages.slice(0, idx + 1);
  }
  renderMessages();
  showTypingIndicator();

  const res = await apiCall('../api/chat_manage.php', 'POST', { action: 'edit', message_id: messageId, new_text: newText });
  removeTypingIndicator();
  editingMessageId = null;
  inputEl.placeholder = 'Type in Tamil, English, or Tanglish…';

  if (!res.success) {
    showToast(res.message || 'Could not save your edit.', 'error');
    return;
  }

  messages.push({ id: res.ai_message_id, sender: 'ai', message_text: res.reply, sent_at: new Date().toISOString() });
  renderMessages();
  loadConversationsList();
  lastAiReplyText = res.reply;
  if (voiceToggle.checked) speakText(res.reply);
}

async function regenerateLast() {
  if (!currentConversationId) return;
  const lastAiIdx = [...messages].reverse().findIndex(m => m.sender === 'ai');
  if (lastAiIdx === -1) return;
  const realIdx = messages.length - 1 - lastAiIdx;

  showTypingIndicator();
  const res = await apiCall('../api/chat_manage.php', 'POST', { action: 'regenerate', conversation_id: currentConversationId });
  removeTypingIndicator();

  if (!res.success) { showToast(res.message || 'Could not regenerate.', 'error'); return; }

  messages[realIdx] = { id: res.ai_message_id, sender: 'ai', message_text: res.reply, sent_at: new Date().toISOString() };
  renderMessages();
  lastAiReplyText = res.reply;
  if (voiceToggle.checked) speakText(res.reply);
}

// ---------------------------------------------------------------------
// Message actions: copy / edit / delete / share
// ---------------------------------------------------------------------

function handleMessageAction(action, id) {
  const msg = messages.find(m => m.id === id);
  if (!msg) return;

  if (action === 'copy') {
    navigator.clipboard?.writeText(msg.message_text);
    showToast('Copied to clipboard.');
  } else if (action === 'edit') {
    editingMessageId = id;
    inputEl.value = msg.message_text;
    inputEl.placeholder = 'Editing message…';
    inputEl.focus();
    autoResize();
    sendBtn.disabled = false;
  } else if (action === 'delete') {
    pendingDeleteId = id;
    document.getElementById('deleteModal').classList.add('show');
  } else if (action === 'share') {
    shareMessage(msg.message_text);
  }
}

async function shareMessage(text) {
  if (navigator.share) {
    try { await navigator.share({ text }); } catch (e) { /* user cancelled */ }
  } else {
    navigator.clipboard?.writeText(text);
    showToast('Sharing not supported here — copied instead.');
  }
}

// ---------------------------------------------------------------------
// Delete confirm modal
// ---------------------------------------------------------------------

document.getElementById('cancelDelete').addEventListener('click', () => {
  pendingDeleteId = null;
  document.getElementById('deleteModal').classList.remove('show');
});
document.getElementById('confirmDelete').addEventListener('click', async () => {
  const id = pendingDeleteId;
  document.getElementById('deleteModal').classList.remove('show');
  if (!id) return;
  const res = await apiCall('../api/chat_manage.php', 'POST', { action: 'delete', message_id: id });
  if (res.success) {
    messages = messages.filter(m => m.id !== id);
    renderMessages();
  } else {
    showToast('Could not delete message.', 'error');
  }
  pendingDeleteId = null;
});

// ---------------------------------------------------------------------
// Clear chat
// ---------------------------------------------------------------------

document.getElementById('clearChatBtn').addEventListener('click', () => {
  if (!currentConversationId || !messages.length) { showToast('Nothing to clear yet.'); return; }
  document.getElementById('clearModal').classList.add('show');
});
document.getElementById('cancelClear').addEventListener('click', () => {
  document.getElementById('clearModal').classList.remove('show');
});
document.getElementById('confirmClear').addEventListener('click', async () => {
  document.getElementById('clearModal').classList.remove('show');
  if (!currentConversationId) return;
  const res = await apiCall('../api/chat_manage.php', 'POST', { action: 'clear', conversation_id: currentConversationId });
  if (res.success) {
    startNewConversation();
    showToast('Conversation cleared.');
  } else {
    showToast('Could not clear conversation.', 'error');
  }
});

// ---------------------------------------------------------------------
// History panel toggle + new conversation
// ---------------------------------------------------------------------

document.getElementById('historyToggle').addEventListener('click', () => {
  historyPanel.classList.toggle('show');
});
document.getElementById('newChatBtn').addEventListener('click', startNewConversation);

// ---------------------------------------------------------------------
// Input handling
// ---------------------------------------------------------------------

function autoResize() {
  inputEl.style.height = 'auto';
  inputEl.style.height = Math.min(inputEl.scrollHeight, 120) + 'px';
  sendBtn.disabled = inputEl.value.trim().length === 0;
}

inputEl.addEventListener('input', autoResize);
inputEl.addEventListener('keydown', (e) => {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    if (!sendBtn.disabled) sendMessage();
  }
});
sendBtn.addEventListener('click', sendMessage);

// ---------------------------------------------------------------------
// Voice input (Web Speech API) + voice output (SpeechSynthesis)
// ---------------------------------------------------------------------

function setupSpeechRecognition() {
  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SpeechRecognition) {
    micBtn.title = 'Voice input not supported in this browser';
    return;
  }
  recognition = new SpeechRecognition();
  recognition.continuous = false;
  recognition.interimResults = false;
  recognition.lang = 'en-IN'; // understands English well; Tamil script recognition varies by browser

  recognition.onstart = () => {
    isRecording = true;
    micBtn.classList.add('recording');
    voiceStatus.textContent = 'Listening…';
    voiceStatus.classList.add('show');
  };

  recognition.onresult = (event) => {
    const transcript = event.results[0][0].transcript;
    inputEl.value = transcript;
    autoResize();
    voiceStatus.textContent = 'Processing…';
    sendMessage();
  };

  recognition.onerror = (event) => {
    voiceStatus.textContent = '';
    voiceStatus.classList.remove('show');
    if (event.error === 'not-allowed' || event.error === 'permission-denied') {
      showToast('Microphone permission denied. Please allow mic access.', 'error');
    } else if (event.error === 'no-speech') {
      showToast("I didn't catch that — please try again.", 'error');
    } else {
      showToast('Voice input failed. Please try again.', 'error');
    }
  };

  recognition.onend = () => {
    isRecording = false;
    micBtn.classList.remove('recording');
    setTimeout(() => {
      if (!isRecording) { voiceStatus.classList.remove('show'); }
    }, 800);
  };
}

micBtn.addEventListener('click', () => {
  if (!recognition) { showToast('Voice input is not supported in this browser.', 'error'); return; }
  if (isRecording) {
    recognition.stop();
  } else {
    try { recognition.start(); } catch (e) { /* already started */ }
  }
});

function speakText(text, slow) {
  if (!window.speechSynthesis) return;
  window.speechSynthesis.cancel();
  const utterance = new SpeechSynthesisUtterance(text);
  utterance.lang = 'en-IN';
  utterance.rate = slow ? 0.75 : 0.95;
  voiceStatus.textContent = slow ? 'AI is speaking slowly (0.75x)…' : 'AI is speaking…';
  voiceStatus.classList.add('show');
  if (slow && turtleBtn) turtleBtn.classList.add('speaking');
  utterance.onend = utterance.onerror = () => {
    voiceStatus.classList.remove('show');
    if (turtleBtn) turtleBtn.classList.remove('speaking');
  };
  window.speechSynthesis.speak(utterance);
}

// 🐢 Turtle — replays the AI's last reply at exactly 0.75x speed. Slow speech only; no other speeds.
if (turtleBtn) {
  turtleBtn.addEventListener('click', () => {
    if (!lastAiReplyText) {
      showToast('No AI reply to play yet — send a message first.', 'error');
      return;
    }
    speakText(lastAiReplyText, true);
  });
}

// ---------------------------------------------------------------------
// Init
// ---------------------------------------------------------------------

setupSpeechRecognition();
loadConversationsList().then(() => {
  // Auto-load the most recent conversation if one exists
  const first = historyList.querySelector('.history-item');
  if (first) loadConversation(first.dataset.cid);
});
