<button id="cpChatFab" class="cp-chat-fab" type="button" aria-label="Open CarePlus Assistant chat" aria-expanded="false">
  <i class="bi bi-chat-dots-fill"></i><span class="cp-chat-dot" aria-hidden="true"></span>
</button>
<div id="cpChatWindow" class="cp-chat-window" hidden role="dialog" aria-label="CarePlus Assistant">
  <div class="cp-chat-head">
    <span class="cp-chat-avatar"><i class="bi bi-heart-pulse-fill"></i></span>
    <span class="cp-chat-title">CarePlus Assistant<small><span class="cp-online-dot"></span> Online &middot; replies instantly</small></span>
    <button id="cpChatMin" type="button" aria-label="Minimize chat"><i class="bi bi-dash-lg"></i></button>
    <button id="cpChatClose" type="button" aria-label="Close chat"><i class="bi bi-x-lg"></i></button>
  </div>
  <div id="cpChatLog" class="cp-chat-log">
    <div class="cp-msg bot">Hello! I am your CarePlus Assistant. Ask me about doctors, fees, timings or booking an appointment.</div>
  </div>
  <div class="cp-chat-chips">
    <button type="button" data-q="What are the doctor fees?">Doctor fees</button>
    <button type="button" data-q="What are the clinic timings?">Timings</button>
    <button type="button" data-q="How do I book an appointment?">How to book</button>
    <button type="button" data-q="Which specialties are available?">Specialties</button>
  </div>
  <form id="cpChatForm" class="cp-chat-form">
    <input id="cpChatInput" type="text" placeholder="Type your question..." autocomplete="off" maxlength="1000" required>
    <button type="submit" aria-label="Send message"><i class="bi bi-send-fill"></i></button>
  </form>
</div>

<script>
(function () {
  if (window.__cpChatReady) return;
  var fab = document.getElementById('cpChatFab'), win = document.getElementById('cpChatWindow'),
      closeBtn = document.getElementById('cpChatClose'), minBtn = document.getElementById('cpChatMin'),
      form = document.getElementById('cpChatForm'), input = document.getElementById('cpChatInput'),
      log = document.getElementById('cpChatLog');
  if (!fab || !win || !form || !input || !log) return;
  window.__cpChatReady = true;
  window.__cpChatBound = true;
  var history = [];
  function setOpen(open) {
    win.hidden = !open;
    fab.setAttribute('aria-expanded', open ? 'true' : 'false');
    try { sessionStorage.setItem('cpChatOpen', open ? '1' : '0'); } catch (e) {}
    if (open) { log.scrollTop = log.scrollHeight; input.focus(); }
  }
  fab.addEventListener('click', function () { setOpen(win.hidden); });
  if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
  if (minBtn) minBtn.addEventListener('click', function () { setOpen(false); });
  try { if (sessionStorage.getItem('cpChatOpen') === '1') setOpen(true); } catch (e) {}
  function addMsg(text, who) {
    var d = document.createElement('div');
    d.className = 'cp-msg ' + who;
    d.textContent = text;
    log.appendChild(d);
    log.scrollTop = log.scrollHeight;
    return d;
  }
  function ask(message) {
    if (!message) return;
    addMsg(message, 'user');
    var typing = document.createElement('div');
    typing.className = 'cp-msg bot cp-typing';
    typing.innerHTML = '<span></span><span></span><span></span>';
    log.appendChild(typing);
    log.scrollTop = log.scrollHeight;
    fetch('assistant', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: message, history: history.slice(-6) })
    }).then(function (r) { return r.json(); })
      .then(function (data) {
        typing.remove();
        var reply = (data && data.reply) || 'Sorry, I could not answer that.';
        addMsg(reply, 'bot');
        history.push({ role: 'user', content: message }, { role: 'assistant', content: reply });
      })
      .catch(function () {
        typing.remove();
        addMsg('Sorry, the assistant is unavailable right now. Please try again, or call +92 51 111 222 333.', 'bot');
      });
  }
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var message = input.value.trim();
    if (!message) return;
    input.value = '';
    ask(message);
  });
  document.querySelectorAll('.cp-chat-chips button').forEach(function (chip) {
    chip.addEventListener('click', function () { ask(chip.getAttribute('data-q')); });
  });
})();
</script>
