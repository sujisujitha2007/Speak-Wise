/* SpeakWise — shared frontend helpers */

async function apiCall(url, method = 'GET', body = null) {
  const options = {
    method,
    headers: { 'Content-Type': 'application/json' },
    credentials: 'same-origin',
  };
  if (body) options.body = JSON.stringify(body);
  const res = await fetch(url, options);
  return res.json();
}

async function toggleFavorite(itemType, itemId) {
  const res = await apiCall('../api/favorites.php', 'POST', { item_type: itemType, item_id: itemId });
  if (!res.success) { showToast('Could not update favorite.', 'error'); return null; }
  return res.favorited;
}

/* ---------- Shared text-to-speech (Grammar Tamil audio + pronunciation buttons) ----------
   Uses the browser's built-in SpeechSynthesis API — no external/fake audio files,
   works per-item/per-topic because the text spoken always comes from that item's
   own data, and needs no server-side audio generation or storage. */
let _swVoices = [];
function _swLoadVoices() {
  if (!('speechSynthesis' in window)) return;
  _swVoices = window.speechSynthesis.getVoices();
}
if ('speechSynthesis' in window) {
  _swLoadVoices();
  window.speechSynthesis.addEventListener('voiceschanged', _swLoadVoices);
}

// Picks the best available voice for a language, preferring one that sounds
// like a female teacher when the browser exposes gender/name hints.
function _swPickVoice(langPrefix) {
  const candidates = _swVoices.filter(v => v.lang && v.lang.toLowerCase().startsWith(langPrefix));
  if (!candidates.length) return null;
  const femaleHint = /female|woman|samantha|veena|zira|susan|allison|ava|priya|lekha/i;
  return candidates.find(v => femaleHint.test(v.name)) || candidates[0];
}

/**
 * Speak `text` aloud.
 * @param {string} text
 * @param {'en'|'ta'} lang
 * @param {HTMLElement} [btn] optional button to show a speaking state on
 */
function speakText(text, lang, btn) {
  if (!('speechSynthesis' in window)) {
    showToast('Audio is not supported in this browser.', 'error');
    return;
  }
  window.speechSynthesis.cancel(); // stop anything currently playing
  const utter = new SpeechSynthesisUtterance(text);
  const langPrefix = lang === 'ta' ? 'ta' : 'en';
  const voice = _swPickVoice(langPrefix);
  if (voice) utter.voice = voice;
  utter.lang = voice ? voice.lang : (lang === 'ta' ? 'ta-IN' : 'en-US');
  utter.rate = lang === 'ta' ? 0.92 : 0.95;
  utter.pitch = 1.05; // slightly higher/warmer, teacher-like tone

  if (btn) {
    const original = btn.dataset.origLabel || btn.innerHTML;
    btn.dataset.origLabel = original;
    btn.classList.add('speaking');
    btn.disabled = true;
    utter.onend = utter.onerror = () => {
      btn.classList.remove('speaking');
      btn.disabled = false;
    };
  }
  window.speechSynthesis.speak(utter);
}

function showToast(message, type = 'success') {
  let toast = document.getElementById('sw-toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'sw-toast';
    toast.className = 'toast';
    document.body.appendChild(toast);
  }
  toast.textContent = message;
  toast.className = `toast show ${type}`;
  clearTimeout(toast._timer);
  toast._timer = setTimeout(() => toast.classList.remove('show'), 3200);
}
