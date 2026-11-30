const config = window.CHAT_CONFIG || {};
let currentRoomId = null;
let currentUsername = "";
let pollTimer = null;

async function api(action, extra = {}) {
    const response = await fetch("api.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ action, csrf_token: config.csrfToken, ...extra })
    });
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.message || "Something went wrong.");
    return data;
}

if (!config.loggedIn) {
    const loginForm = document.getElementById("loginForm");
    if (loginForm) {
        loginForm.addEventListener("submit", async (event) => {
            event.preventDefault();
            const username = document.getElementById("username").value.trim();
            const error = document.getElementById("loginError");
            error.textContent = "";
            try {
                await api("login", { username });
                window.location.reload();
            } catch (err) {
                error.textContent = err.message;
            }
        });
    }
} else {
    currentUsername = document.querySelector(".signed-in strong")?.textContent || "";

    const roomList = document.getElementById("roomList");
    const messageList = document.getElementById("messageList");
    const messageForm = document.getElementById("messageForm");
    const messageInput = document.getElementById("messageInput");
    const sendButton = document.getElementById("sendButton");
    const messageError = document.getElementById("messageError");

    function showEmpty(text) {
        messageList.replaceChildren();
        const item = document.createElement("div");
        item.className = "empty-state";
        item.textContent = text;
        messageList.appendChild(item);
    }

    function renderMessages(messages) {
        const nearBottom = messageList.scrollHeight - messageList.scrollTop - messageList.clientHeight < 90;
        messageList.replaceChildren();

        if (!messages.length) {
            showEmpty("No messages yet. Start the conversation!");
            return;
        }

        messages.forEach((message) => {
            const wrapper = document.createElement("div");
            wrapper.className = "message" + (message.username === currentUsername ? " mine" : "");

            const meta = document.createElement("div");
            meta.className = "message-meta";
            meta.textContent = `${message.username} · ${message.sent_at}`;

            const bubble = document.createElement("div");
            bubble.className = "message-bubble";
            bubble.textContent = message.message;

            wrapper.append(meta, bubble);
            messageList.appendChild(wrapper);
        });

        if (nearBottom) messageList.scrollTop = messageList.scrollHeight;
    }

    function renderOnline(users) {
        const list = document.getElementById("onlineList");
        document.getElementById("onlineCount").textContent = users.length;
        list.replaceChildren();

        if (!users.length) {
            const empty = document.createElement("p");
            empty.className = "muted small";
            empty.textContent = "No one is active in this room yet.";
            list.appendChild(empty);
            return;
        }

        users.forEach((user) => {
            const row = document.createElement("div");
            row.className = "online-user";
            const dot = document.createElement("span");
            dot.className = "online-dot";
            const name = document.createElement("span");
            name.textContent = user.username;
            row.append(dot, name);
            list.appendChild(row);
        });
    }

    async function loadRoom(roomId) {
        currentRoomId = Number(roomId);
        document.querySelectorAll(".room-button").forEach(button => {
            button.classList.toggle("active", Number(button.dataset.roomId) === currentRoomId);
        });
        messageInput.disabled = false;
        sendButton.disabled = false;
        await refreshRoom();
    }

    async function refreshRoom() {
        if (!currentRoomId) return;
        try {
            const data = await api("messages", { room_id: currentRoomId });
            renderMessages(data.messages);
            renderOnline(data.online);
        } catch (err) {
            messageError.textContent = err.message;
        }
    }

    async function loadRooms() {
        try {
            const data = await api("rooms");
            roomList.replaceChildren();

            data.rooms.forEach((room) => {
                const button = document.createElement("button");
                button.type = "button";
                button.className = "room-button";
                button.dataset.roomId = room.id;
                button.textContent = " # " + room.name;
                button.addEventListener("click", () => {
                    document.getElementById("roomTitle").textContent = room.name;
                    document.getElementById("roomDescription").textContent = room.description;
                    loadRoom(room.id);
                });
                roomList.appendChild(button);
            });

            if (data.rooms.length) {
                const first = data.rooms[0];
                document.getElementById("roomTitle").textContent = first.name;
                document.getElementById("roomDescription").textContent = first.description;
                await loadRoom(first.id);
            }
        } catch (err) {
            showEmpty(err.message);
        }
    }

    messageForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        const message = messageInput.value.trim();
        if (!message || !currentRoomId) return;

        sendButton.disabled = true;
        messageError.textContent = "";
        try {
            await api("send", { room_id: currentRoomId, message });
            messageInput.value = "";
            await refreshRoom();
            messageInput.focus();
        } catch (err) {
            messageError.textContent = err.message;
        } finally {
            sendButton.disabled = false;
        }
    });

    document.getElementById("logoutButton").addEventListener("click", async () => {
        try {
            await api("logout");
            window.location.reload();
        } catch (err) {
            messageError.textContent = err.message;
        }
    });

    loadRooms().then(() => {
        pollTimer = window.setInterval(refreshRoom, 3000);
    });

    window.addEventListener("beforeunload", () => {
        if (pollTimer) window.clearInterval(pollTimer);
    });
}
