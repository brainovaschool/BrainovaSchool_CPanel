/* ===================== VOICE-OVER =====================
   Spoken encouragement during a test, using the browser's built-in
   SpeechSynthesis. Purely a comfort feature: never reads a question,
   never reacts to whether an answer was right or wrong, and is easy
   to mute. */
// Default wording for each spoken message - {name} is replaced with the
// student's first name wherever it appears (see voiceSay()). Kept as
// plain editable strings, not JS template functions, specifically so a
// teacher/admin can rewrite them from the Settings page (voiceCard())
// without touching code - VOICE_MSG below is only ever the fallback
// for a message nobody has customised yet.
const VOICE_DEFAULT = { enabled: true, voiceURI: '', rate: 1, volume: 1, events: { welcome: true, progress: true, halfway: true, last: true, finish: true },
  messages: {
    welcome: "Hi {name}. Let's get started. Take your time and read each question carefully.",
    progress: 'Good work, {name}. Keep going.',
    halfway: "You're halfway through, {name}. You're doing great.",
    last: 'This is the last question, {name}. Finish strong.',
    finish: 'Well done, {name}! Your answers have been saved.'
  } };
const VOICE_MSG = VOICE_DEFAULT.messages;
function voiceSupported() { return typeof window !== 'undefined' && 'speechSynthesis' in window; }
function voiceEnabled() { return voiceSupported() && S.settings.voice && S.settings.voice.enabled; }
function voicePick() {
  const cfg = S.settings.voice, list = window.speechSynthesis.getVoices();
  if (cfg.voiceURI) { const v = list.find(v => v.voiceURI === cfg.voiceURI); if (v) return v; }
  return list.find(v => /^en/i.test(v.lang)) || list[0] || null;
}
function voiceUtter(text) {
  const cfg = S.settings.voice;
  try {
    window.speechSynthesis.cancel();
    const u = new SpeechSynthesisUtterance(text), v = voicePick();
    if (v) u.voice = v;
    u.rate = cfg.rate || 1; u.volume = cfg.volume == null ? 1 : cfg.volume;
    window.speechSynthesis.speak(u);
  } catch (e) { /* speech synthesis is best-effort only */ }
}
function voiceSay(key) {
  if (!voiceEnabled()) return;
  const cfg = S.settings.voice; if (cfg.events && cfg.events[key] === false) return;
  const r = U.run; if (!r) return;
  const name = (r.st.name || '').split(' ')[0];
  const text = (cfg.messages && cfg.messages[key]) || VOICE_MSG[key];
  voiceUtter(text.replace(/\{name\}/gi, name));
}
function voiceStart() { voiceSay('welcome'); }
function voiceNext() {
  const r = U.run; if (!r || r.a.model === 'adaptive') return; // progress milestones only make sense for a known, fixed question count
  const n = r.items.length;
  if (r.idx === n - 1) voiceSay('last');
  else if (n > 3 && r.idx === Math.floor(n / 2)) voiceSay('halfway');
  else if (r.idx > 0 && r.idx % 3 === 0) voiceSay('progress');
}
function voiceFinish() { voiceSay('finish'); }
function voiceStop() { if (voiceSupported()) try { window.speechSynthesis.cancel(); } catch (e) { } }
function voiceSample() { if (!voiceSupported()) { toast('Voice-over is not supported in this browser.'); return; } voiceUtter('Hi! This is how the voice-over sounds during a test.'); }
function voiceBtns() {
  if (!voiceSupported()) return '';
  const on = voiceEnabled();
  return `<button class="btn sm ghost" data-a="voiceToggle" title="${on ? 'Mute voice-over' : 'Unmute voice-over'}" aria-label="${on ? 'Mute voice-over' : 'Unmute voice-over'}">${on ? 'Mute voice' : 'Unmute voice'}</button>`;
}
const VOICE_MSG_LABELS = { welcome: 'Welcome, when the test starts', progress: 'Progress, every few questions', halfway: 'Halfway point', last: 'Last question', finish: 'Finish, once submitted' };
function voiceCard() {
  if (!voiceSupported()) return `<div class="card"><h2>Voice-over</h2><p class="muted">This browser does not support spoken voice-over.</p></div>`;
  const v = S.settings.voice, voices = window.speechSynthesis.getVoices();
  return `<div class="card"><h2>Voice-over</h2><p class="muted small" style="margin-bottom:10px">Spoken encouragement during a test. Uses the browser's built-in text-to-speech and never reads questions or judges answers.</p>
    <div class="grid g2">${chk('settings.voice.enabled', v.enabled, 'Enable voice-over', true)}${field('Voice', `<select data-m="settings.voice.voiceURI">${optList(voices.map(x => ({ v: x.voiceURI, l: x.name + ' (' + x.lang + ')' })), v.voiceURI, 'Browser default')}</select>`)}
    ${field('Speaking rate', inp('settings.voice.rate', v.rate, 'number', 'step="0.1" min="0.5" max="2"'))}${field('Volume', inp('settings.voice.volume', v.volume, 'number', 'step="0.1" min="0" max="1"'))}</div>
    <p class="muted small" style="margin:14px 0 0">What's said at each moment - untick one to turn it off, or edit its wording below. <code>{name}</code> is replaced with the student's first name.</p>
    <div class="stack" style="margin-top:6px">${['welcome', 'progress', 'halfway', 'last', 'finish'].map(k => `<div class="sub" style="margin-top:4px">
      ${chk('settings.voice.events.' + k, v.events[k], VOICE_MSG_LABELS[k], true)}
      <textarea data-m="settings.voice.messages.${k}" style="margin-top:6px;width:100%;min-height:50px">${esc(v.messages[k])}</textarea>
    </div>`).join('')}</div>
    <div class="row" style="margin-top:10px"><button class="btn ghost" data-a="voiceTest">Play a sample</button><button class="btn sm ghost" data-a="voiceResetText">Reset wording to default</button></div></div>`;
}
if (voiceSupported() && 'onvoiceschanged' in window.speechSynthesis) window.speechSynthesis.onvoiceschanged = () => { if (U.view === 'settings') render(); };
