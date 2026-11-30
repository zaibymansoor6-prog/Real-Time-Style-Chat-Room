<?php
require_once "db.php";
$username = $_SESSION["username"] ?? "";
$csrfToken = $_SESSION["csrf_token"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ChatSpace | Real-Time-Style Chat Room</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php if (!$username): ?>
    <main class="login-page">
        <section class="login-card">
            <div class="brand-icon">💬</div>
            <h1>Welcome to ChatSpace</h1>
            <p class="muted">Choose a username to join the conversation.</p>
            <form id="loginForm">
                <label for="username" class="form-label">Your username</label>
                <input id="username" class="form-control form-control-lg" maxlength="20"
                       minlength="2" placeholder="Enter your name" required autocomplete="off">
                <button class="btn btn-primary btn-lg w-100 mt-3" type="submit">Join Chat Room</button>
                <p id="loginError" class="error-message mt-3 mb-0" role="alert"></p>
            </form>
        </section>
    </main>
<?php else: ?>
    <div class="app-shell">
        <header class="topbar">
            <div>
                <div class="brand-name">💬 ChatSpace</div>
                <div class="brand-subtitle">Your place to connect</div>
            </div>
            <div class="user-menu">
                <span class="signed-in">Signed in as <strong><?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?></strong></span>
                <button id="logoutButton" class="btn btn-outline-light btn-sm">Log out</button>
            </div>
        </header>

        <main class="chat-layout">
            <aside class="rooms-panel">
                <h2>Chat rooms</h2>
                <p class="panel-hint">Choose a room to join</p>
                <div id="roomList" class="room-list"></div>
                <div class="sidebar-note">Messages are shared with everyone in the same room.</div>
            </aside>

            <section class="conversation-panel">
                <div class="conversation-heading">
                    <div>
                        <h1 id="roomTitle">Loading rooms...</h1>
                        <p id="roomDescription">Select a room to start chatting</p>
                    </div>
                    <span class="live-indicator"><span></span> Polling every 3 seconds</span>
                </div>

                <div id="messageList" class="message-list" aria-live="polite">
                    <div class="empty-state">Choose a chat room to view messages.</div>
                </div>

                <form id="messageForm" class="message-form">
                    <input id="messageInput" class="form-control" maxlength="1000"
                           placeholder="Write a message..." autocomplete="off" disabled required>
                    <button id="sendButton" class="btn btn-primary" type="submit" disabled>Send</button>
                </form>
                <div id="messageError" class="error-message message-error" role="alert"></div>
            </section>

            <aside class="online-panel">
                <h2>Online users <span id="onlineCount" class="count-badge">0</span></h2>
                <p class="panel-hint">Active in this room</p>
                <div id="onlineList" class="online-list">
                    <p class="muted small">Select a room to see who's here.</p>
                </div>
            </aside>
        </main>
        <footer class="app-footer">ChatSpace · Real-Time-Style Chat Room Mini Project</footer>
    </div>
<?php endif; ?>

<script>
window.CHAT_CONFIG = {
    csrfToken: <?= json_encode($csrfToken) ?>,
    loggedIn: <?= $username ? "true" : "false" ?>
};
</script>
<script src="assets/js/app.js"></script>
</body>
</html>
