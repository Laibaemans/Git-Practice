
(() => {
    // =====================================
    // DOM ELEMENTS
    // =====================================

    const launcher = document.getElementById("chatLauncher");
    const panel = document.getElementById("arenaChat");
    const close = document.getElementById("chatClose");

    const form = document.getElementById("chatForm");
    const input = document.getElementById("chatInput");

    const list = document.getElementById("chatMessages");
    const status = document.getElementById("chatStatus");
    const loginNote = document.getElementById("chatLoginNote");

    // Stop if chat elements do not exist
    if (!launcher || !panel) return;


    // =====================================
    // CHAT VARIABLES
    // =====================================

    let lastId = 0;
    let currentUser = 0;
    let authenticated = false;
    let pollTimer = null;


    // =====================================
    // OPEN CHAT
    // =====================================

    function openChat() {

        panel.classList.add("open");
        panel.setAttribute("aria-hidden", "false");

        launcher.setAttribute("aria-expanded", "true");

        if (authenticated) {
            input.focus();
        }
    }


    // =====================================
    // CLOSE CHAT
    // =====================================

    function closeChat() {

        panel.classList.remove("open");
        panel.setAttribute("aria-hidden", "true");

        launcher.setAttribute("aria-expanded", "false");
    }


    // =====================================
    // CHAT EVENT LISTENERS
    // =====================================

    launcher.addEventListener("click", () => {

        if (panel.classList.contains("open")) {
            closeChat();
        } else {
            openChat();
        }

    });

    if (close) {
        close.addEventListener("click", closeChat);
    }

    document.addEventListener("keydown", (event) => {

        if (event.key === "Escape") {
            closeChat();
        }

    });


    // =====================================
    // DISPLAY CHAT MESSAGE
    // =====================================

    function addMessage(message) {

        const empty = list.querySelector(".chat-empty");

        if (empty) {
            empty.remove();
        }

        // Message container
        const row = document.createElement("article");

        row.className =
            "chat-message" +
            (Number(message.user_id) === currentUser ? " mine" : "");


        // User avatar
        const avatar = document.createElement("div");

        avatar.className = "chat-avatar";

        if (message.avatar_path) {

            const image = document.createElement("img");

            image.src = message.avatar_path;
            image.alt = "";

            avatar.appendChild(image);

        } else {

            avatar.textContent =
                (message.username || "P").slice(0, 1).toUpperCase();

        }


        // Message bubble
        const bubble = document.createElement("div");

        bubble.className = "chat-bubble";


        // Username
        const author = document.createElement("div");

        author.className = "chat-author";
        author.textContent = message.username || "Player";


        // Message text
        const body = document.createElement("div");

        body.className = "chat-text";
        body.textContent = message.message;


        // Message time
        const time = document.createElement("div");

        time.className = "chat-time";

        time.textContent = new Date(
            message.created_at
        ).toLocaleTimeString([], {
            hour: "2-digit",
            minute: "2-digit"
        });


        // Combine elements
        bubble.append(author, body, time);

        row.append(avatar, bubble);

        list.appendChild(row);


        // Update last message ID
        lastId = Math.max(lastId, Number(message.id));

        // Scroll to latest message
        list.scrollTop = list.scrollHeight;
    }


    // =====================================
    // FETCH CHAT MESSAGES
    // =====================================

    async function poll() {

        try {

            const response = await fetch(
                "../backend/chat/messages.php?after_id=" + lastId,
                {
                    credentials: "same-origin",
                    cache: "no-store"
                }
            );

            const data = await response.json();


            // Authentication check
            if (!response.ok || !data.success) {

                authenticated = false;

                form.hidden = true;
                loginNote.hidden = false;

                loginNote.textContent = "Log in to join the conversation. ";

                const loginLink = document.createElement("a");

                loginLink.href = "login.html";
                loginLink.textContent = "Log in";

                loginNote.appendChild(loginLink);

                status.textContent =
                    data.message || "Log in to chat.";

                clearInterval(pollTimer);

                return;
            }


            // User authenticated
            authenticated = true;

            currentUser = Number(data.current_user_id);

            form.hidden = false;
            loginNote.hidden = true;


            // Display new messages
            if (data.messages.length > 0) {

                data.messages.forEach(addMessage);

            } else if (
                lastId === 0 &&
                list.querySelector(".chat-empty")
            ) {

                list.querySelector(".chat-empty").textContent =
                    "No messages yet. Start the conversation!";

            }

        } catch (error) {

            status.textContent =
                "Chat connection interrupted. Retrying…";

        }
    }


    // =====================================
    // SEND CHAT MESSAGE
    // =====================================

    form.addEventListener("submit", async (event) => {

        event.preventDefault();

        const message = input.value.trim();

        if (!message) return;


        // Prepare message data
        const formData = new FormData();

        formData.append("message", message);

        input.disabled = true;


        try {

            const response = await fetch(
                "../backend/chat/messages.php",
                {
                    method: "POST",
                    body: formData,
                    credentials: "same-origin"
                }
            );

            const data = await response.json();


            if (data.success) {

                input.value = "";

                await poll();

                status.textContent =
                    "Message sent. Be kind to other players.";

            } else {

                status.textContent =
                    data.message || "Message could not be sent.";

            }

        } catch (error) {

            status.textContent =
                "Could not send message. Try again.";

        } finally {

            input.disabled = false;

            input.focus();

        }

    });


    // =====================================
    // INITIALIZE CHAT
    // =====================================

    form.hidden = true;

    loginNote.hidden = false;

    // Load messages immediately
    poll();

    // Refresh messages every 3 seconds
    pollTimer = setInterval(poll, 3000);

})();
