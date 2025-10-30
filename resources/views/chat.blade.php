<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Realtime Chat</title>
<script src="https://js.pusher.com/8.2/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>

<style>
  body {
    margin: 0;
    background: #e5ddd5;
    font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
  }

  .app-container {
    display: flex;
    height: 100vh;
    overflow: hidden;
  }

  /* Sidebar */
  .sidebar {
    width: 310px;
    background: #fff;
    border-right: 1px solid #ddd;
    display: flex;
    flex-direction: column;
  }

  .sidebar-header {
    background: #075e54;
    color: white;
    padding: 15px;
    font-size: 18px;
    font-weight: bold;
    display: flex;
    flex-direction: column;
  }

  .sidebar-header small a {
    color: #c9f7f5;
    text-decoration: none;
    font-size: 13px;
  }

  .sidebar-header small a:hover { text-decoration: underline; }

  .user-list {
    flex: 1;
    overflow-y: auto;
  }

  .user {
    padding: 12px 16px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    transition: background 0.2s ease, transform 0.1s ease;
  }

  .user:hover {
    background: #f5f6f6;
  }

  .user.active {
    background: #dcf8c6 !important;
    border-left: 5px solid #25d366;
  }

  .user-name {
    font-weight: 600;
    color: #222;
  }

  .user-location {
    font-size: 12px;
    color: #777;
  }

  /* Add Contact Section */
  .add-contact {
    padding: 10px;
    border-top: 1px solid #eee;
    background: #fafafa;
  }

  .add-contact form {
    display: flex;
    gap: 6px;
  }

  .add-contact input {
    flex: 1;
    padding: 8px;
    border: 1px solid #ccc;
    border-radius: 6px;
    outline: none;
  }

  .add-contact input:focus {
    border-color: #25d366;
  }

  .add-contact button {
    padding: 8px 12px;
    background: #25d366;
    border: none;
    color: white;
    border-radius: 6px;
    cursor: pointer;
    transition: 0.3s;
  }

  .add-contact button:hover {
    background: #1ebe5a;
  }

  .alert {
    font-size: 13px;
    margin: 5px 10px;
  }

  .alert.success { color: green; }
  .alert.error { color: red; }

  /* Chat Section */
  .chat-section {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #efeae2;
  }

  .chat-header {
    background: #075e54;
    color: white;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .messages {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    background: #efeae2;
  }

  .msg {
    display: inline-block;
    padding: 8px 12px;
    border-radius: 7px;
    margin-bottom: 8px;
    font-size: 14px;
    max-width: 65%;
    word-wrap: break-word;
    position: relative;
  }

  .msg.right {
    background: #dcf8c6;
    margin-left: auto;
    text-align: right;
  }

  .msg.left {
    background: #fff;
    text-align: left;
  }

  .timestamp {
    font-size: 10px;
    color: #888;
    margin-top: 2px;
  }

  .chat-input {
    background: #f0f0f0;
    padding: 10px;
    display: flex;
    gap: 10px;
  }

  .chat-input input {
    flex: 1;
    padding: 8px 12px;
    border-radius: 20px;
    border: none;
    outline: none;
  }

  .chat-input button {
    background: #075e54;
    color: white;
    border: none;
    border-radius: 20px;
    padding: 8px 16px;
    cursor: pointer;
    font-weight: bold;
    transition: 0.3s;
  }

  .chat-input button:hover {
    background: #0b7867;
  }
</style>
</head>
<body>

<div class="app-container">
  <!-- Sidebar -->
  <div class="sidebar">
    <div class="sidebar-header">
      👋 {{ $user->username }}
      <small>
        <a href="{{ route('logout') }}">Logout</a>
      </small>
    </div>

    <div class="add-contact">
      <form id="addContactForm" onsubmit="addContact(event)">
        <input type="text" id="contactPhone" placeholder="Enter phone..." required>
        <button type="submit">Add</button>
      </form>
      <div id="contactMsg" class="alert"></div>
    </div>

    <div class="user-list" id="userList">
      @foreach($contacts as $c)
        <div class="user" id="user-{{ $c->id }}" onclick="openChat({{ $c->id }}, '{{ addslashes($c->username) }}', '{{ addslashes($c->location ?? 'Unknown') }}')">
          <div class="user-name">{{ $c->username }}</div>
          <div class="user-location">📍 {{ $c->location ?? 'Unknown' }}</div>
        </div>
      @endforeach
    </div>
  </div>

  <!-- Chat Area -->
  <div class="chat-section">
    <div class="chat-header" id="chatHeader">
      <div id="chatWith">Select a contact to chat</div>
    </div>

    <div id="messages" class="messages"></div>

    <form id="msgForm" class="chat-input" onsubmit="sendMessage(event)">
      <input type="text" id="message" placeholder="Type a message..." autocomplete="off">
      <button type="submit">Send</button>
    </form>
  </div>
</div>

<script>
let senderId = {{ $user->id }};
let receiverId = null;
let receiverName = '';

function setActiveUser(id) {
  document.querySelectorAll('.user').forEach(u => u.classList.remove('active'));
  const activeUser = document.getElementById('user-' + id);
  if (activeUser) activeUser.classList.add('active');
}

function openChat(id, name, location) {
  receiverId = id;
  receiverName = name;
  document.getElementById('chatWith').innerText = `${name} • ${location}`;
  document.getElementById('messages').innerHTML = '<p style="color:#777;">Loading chat...</p>';
  setActiveUser(id);
  loadMessages();
  axios.post(`/messages/read/${receiverId}/${senderId}`).catch(console.error);
}

function loadMessages() {
  if (!receiverId) return;
  axios.get(`/messages/${senderId}/${receiverId}`)
    .then(res => {
      const messagesDiv = document.getElementById('messages');
      messagesDiv.innerHTML = '';
      (res.data || []).forEach(m => appendMessage(m.message, m.sender_id === senderId ? 'right' : 'left', m.created_at, m.status));
      scrollToBottom();
    })
    .catch(console.error);
}

function sendMessage(e) {
  e.preventDefault();
  if (!receiverId) return alert('Select a contact first.');
  const input = document.getElementById('message');
  const msg = input.value.trim();
  if (!msg) return;
  appendMessage(msg, 'right', new Date(), 'sent');
  scrollToBottom();
  axios.post('/send', { sender_id: senderId, receiver_id: receiverId, message: msg }).catch(console.error);
  input.value = '';
}

function appendMessage(text, side, time, status = 'sent') {
  const div = document.createElement('div');
  div.className = 'msg ' + side;
  let ticks = '', color = '#777';
  if (side === 'right') {
    if (status === 'sent') ticks = '✓';
    if (status === 'delivered') ticks = '✓✓';
    if (status === 'read') { ticks = '✓✓'; color = 'blue'; }
  }
  const timeStr = (time) ? new Date(time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';
  div.innerHTML = `<span>${escapeHtml(text)}</span>${side === 'right' ? `<small style="color:${color};margin-left:5px;">${ticks}</small>` : ''}<div class="timestamp">${timeStr}</div>`;
  const wrap = document.createElement('div');
  wrap.className = side;
  wrap.appendChild(div);
  document.getElementById('messages').appendChild(wrap);
}

function scrollToBottom() {
  const msgDiv = document.getElementById('messages');
  msgDiv.scrollTop = msgDiv.scrollHeight;
}

function addContact(e) {
  e.preventDefault();
  const phone = document.getElementById('contactPhone').value.trim();
  const msgBox = document.getElementById('contactMsg');
  if (!phone) return;
  axios.post('/add-contact', { phone })
    .then(res => {
      msgBox.textContent = res.data.message || 'Contact added';
      msgBox.className = 'alert success';
      if (res.data.user) {
        const u = res.data.user;
        const userList = document.getElementById('userList');
        if (!document.getElementById('user-' + u.id)) {
          const div = document.createElement('div');
          div.className = 'user';
          div.id = 'user-' + u.id;
          div.innerHTML = `<div class="user-name">${escapeHtml(u.username)}</div><div class="user-location">📍 ${escapeHtml(u.location ?? 'Unknown')}</div>`;
          div.onclick = () => openChat(u.id, u.username, u.location ?? 'Unknown');
          userList.appendChild(div);
          div.style.background = '#dcf8c6';
          setTimeout(() => div.style.background = '', 1200);
        }
      }
    })
    .catch(err => {
      msgBox.textContent = err.response?.data?.message || 'User not found';
      msgBox.className = 'alert error';
    })
    .finally(() => {
      setTimeout(() => msgBox.textContent = '', 3000);
      document.getElementById('contactPhone').value = '';
    });
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

/* Laravel Echo */
window.Echo = new Echo({
  broadcaster: 'pusher',
  key: 'local',
  wsHost: window.location.hostname,
  wsPort: 6001,
  forceTLS: false,
  disableStats: true,
});

window.Echo.channel('chat.' + senderId)
.listen('MessageSent', (e) => {
  if (receiverId === e.message.sender_id) {
    appendMessage(e.message.message, 'left', e.message.created_at, e.message.status);
    scrollToBottom();
  }
});

window.Echo.channel('read-status.' + senderId)
.listen('MessageRead', (e) => {
  if (e.sender_id === senderId && e.receiver_id === receiverId) {
    document.querySelectorAll('.msg.right small').forEach(t => {
      t.textContent = '✓✓';
      t.style.color = 'blue';
    });
  }
});
</script>
</body>
</html>
