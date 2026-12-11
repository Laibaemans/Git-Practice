
/* =========================================
   GAMEZONE ARENA - FRIENDS SYSTEM
========================================= */

const API = "../backend/friends/";

/* =========================================
   API REQUEST HELPER
========================================= */

async function apiRequest(file, method = "GET", data = null) {

    const options = {
        method: method,
        credentials: "same-origin",
        headers: {}
    };

    if (method === "POST" && data) {
        options.headers["Content-Type"] =
            "application/x-www-form-urlencoded";

        options.body = new URLSearchParams(data).toString();
    }

    const response = await fetch(API + file, options);

    const rawResponse = await response.text();

    let result;

    try {
        result = JSON.parse(rawResponse);
    } catch (error) {
        throw new Error(
            "Invalid server response: " +
            rawResponse.substring(0, 200)
        );
    }

    if (!response.ok || result.success === false) {
        throw new Error(
            result.message || "Something went wrong."
        );
    }

    return result;
}


/* =========================================
   HELPER FUNCTIONS
========================================= */

function escapeHTML(value) {

    return String(value ?? "").replace(/[&<>"']/g, function (char) {

        const entities = {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        };

        return entities[char];
    });
}


function showMessage(message, type = "success") {

    const messageBox = document.getElementById("friendsMessage");

    if (!messageBox) return;

    messageBox.textContent = message;
    messageBox.className = "friends-message " + type;

    messageBox.style.display = "block";

    setTimeout(() => {
        messageBox.style.display = "none";
    }, 3000);
}


/* =========================================
   OPEN PLAYER PROFILE
========================================= */

function getProfileLink(userId) {

    return "profile.html?id=" + encodeURIComponent(Number(userId));
}


/* =========================================
   PLAYER AVATAR
========================================= */

function getAvatar(user) {

    const profileLink = getProfileLink(user.id);

    if (user.avatar_path) {

        return `
            <a
                href="${profileLink}"
                class="friend-profile-link"
                title="View ${escapeHTML(user.username)}'s profile"
            >
                <img
                    src="${escapeHTML(user.avatar_path)}"
                    alt="${escapeHTML(user.username)}"
                    class="friend-avatar"
                >
            </a>
        `;
    }

    const initial = escapeHTML(
        (user.username || "?").charAt(0).toUpperCase()
    );

    return `
        <a
            href="${profileLink}"
            class="friend-profile-link"
            title="View ${escapeHTML(user.username)}'s profile"
        >
            <div class="friend-avatar">
                ${initial}
            </div>
        </a>
    `;
}


/* =========================================
   PLAYER USERNAME
========================================= */

function getUsername(user) {

    return `
        <h3>
            <a
                href="${getProfileLink(user.id)}"
                class="friend-profile-name"
                title="View ${escapeHTML(user.username)}'s profile"
            >
                ${escapeHTML(user.username)}
            </a>
        </h3>
    `;
}


/* =========================================
   ONLINE STATUS
========================================= */

function getStatus(user) {

    const online = user.online_status === "online";

    return `
        <span class="${online ? "friend-online" : "friend-offline"}">
            ${online ? "Online" : "Offline"}
        </span>
    `;
}


/* =========================================
   UPDATE ONLINE PRESENCE
========================================= */

async function updatePresence() {

    try {

        const response = await fetch(
            "../backend/update_presence.php",
            {
                method: "POST",
                credentials: "same-origin"
            }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {

            console.warn(
                "Presence update failed:",
                result.message
            );
        }

    } catch (error) {

        console.error("Presence Error:", error);
    }
}


/* =========================================
   SEARCH PLAYERS
========================================= */

async function searchPlayers() {

    const searchInput = document.getElementById("playerSearch");
    const resultsBox = document.getElementById("searchResults");

    if (!searchInput || !resultsBox) return;

    const query = searchInput.value.trim();

    if (query.length < 2) {

        resultsBox.innerHTML = `
            <p class="friends-empty">
                Enter at least 2 characters to search.
            </p>
        `;

        return;
    }

    resultsBox.innerHTML = `
        <p class="friends-empty">Searching players...</p>
    `;

    try {

        const result = await apiRequest(
            "search_players.php?q=" + encodeURIComponent(query)
        );

        const players = result.players || [];

        if (players.length === 0) {

            resultsBox.innerHTML = `
                <p class="friends-empty">
                    No players found.
                </p>
            `;

            return;
        }

        resultsBox.innerHTML = players.map(player => {

            return `
                <div class="friend-card">

                    ${getAvatar(player)}

                    <div class="friend-info">

                        ${getUsername(player)}

                        ${getStatus(player)}

                    </div>

                    <button
                        class="friend-action"
                        data-action="send-request"
                        data-user-id="${Number(player.id)}"
                    >
                        Add Friend
                    </button>

                </div>
            `;

        }).join("");

    } catch (error) {

        resultsBox.innerHTML = `
            <p class="friends-empty">
                ${escapeHTML(error.message)}
            </p>
        `;
    }
}


/* =========================================
   SEND FRIEND REQUEST
========================================= */

async function sendRequest(receiverId) {

    try {

        const result = await apiRequest(
            "send_request.php",
            "POST",
            {
                receiver_id: receiverId
            }
        );

        showMessage(
            result.message || "Friend request sent!"
        );

        searchPlayers();

    } catch (error) {

        showMessage(error.message, "error");
    }
}


/* =========================================
   LOAD RECEIVED REQUESTS
========================================= */

async function loadRequests() {

    const requestsBox = document.getElementById("receivedRequests");

    if (!requestsBox) return;

    try {

        const result = await apiRequest(
            "received_requests.php"
        );

        const requests = result.requests || [];

        const requestCount = document.getElementById("requestCount");
        const pendingRequests = document.getElementById("pendingRequests");

        if (requestCount) {
            requestCount.textContent = requests.length;
        }

        if (pendingRequests) {
            pendingRequests.textContent = requests.length;
        }

        if (requests.length === 0) {

            requestsBox.innerHTML = `
                <p class="friends-empty">
                    No pending friend requests.
                </p>
            `;

            return;
        }

        requestsBox.innerHTML = requests.map(request => {

            return `
                <div class="friend-card">

                    ${getAvatar(request)}

                    <div class="friend-info">

                        ${getUsername(request)}

                        ${getStatus(request)}

                    </div>

                    <button
                        class="friend-action"
                        data-action="accept"
                        data-request-id="${Number(request.request_id)}"
                    >
                        Accept
                    </button>

                    <button
                        class="friend-action"
                        data-action="reject"
                        data-request-id="${Number(request.request_id)}"
                    >
                        Reject
                    </button>

                </div>
            `;

        }).join("");

    } catch (error) {

        requestsBox.innerHTML = `
            <p class="friends-empty">
                ${escapeHTML(error.message)}
            </p>
        `;
    }
}


/* =========================================
   ACCEPT FRIEND REQUEST
========================================= */

async function acceptRequest(requestId) {

    try {

        const result = await apiRequest(
            "accept_request.php",
            "POST",
            {
                request_id: requestId
            }
        );

        showMessage(
            result.message || "Friend request accepted!"
        );

        await Promise.all([
            loadRequests(),
            loadFriends()
        ]);

    } catch (error) {

        showMessage(error.message, "error");
    }
}


/* =========================================
   REJECT FRIEND REQUEST
========================================= */

async function rejectRequest(requestId) {

    try {

        const result = await apiRequest(
            "reject_request.php",
            "POST",
            {
                request_id: requestId
            }
        );

        showMessage(
            result.message || "Friend request rejected."
        );

        await loadRequests();

    } catch (error) {

        showMessage(error.message, "error");
    }
}


/* =========================================
   LOAD FRIENDS LIST
========================================= */

async function loadFriends() {

    const friendsBox = document.getElementById("friendsList");

    if (!friendsBox) return;

    try {

        const result = await apiRequest(
            "friends_list.php"
        );

        const friends = result.friends || [];

        const friendsCount = document.getElementById("friendsCount");
        const totalFriends = document.getElementById("totalFriends");
        const onlineFriends = document.getElementById("onlineFriends");

        const onlineCount = friends.filter(
            friend => friend.online_status === "online"
        ).length;

        if (friendsCount) {
            friendsCount.textContent = friends.length;
        }

        if (totalFriends) {
            totalFriends.textContent = friends.length;
        }

        if (onlineFriends) {
            onlineFriends.textContent = onlineCount;
        }

        if (friends.length === 0) {

            friendsBox.innerHTML = `
                <p class="friends-empty">
                    You haven't added any friends yet.
                </p>
            `;

            return;
        }

        friendsBox.innerHTML = friends.map(friend => {

            return `
                <div class="friend-card">

                    ${getAvatar(friend)}

                    <div class="friend-info">

                        ${getUsername(friend)}

                        ${getStatus(friend)}

                    </div>

                    <button
                        class="friend-action"
                        data-action="remove"
                        data-friend-id="${Number(friend.id)}"
                    >
                        Remove
                    </button>

                </div>
            `;

        }).join("");

    } catch (error) {

        friendsBox.innerHTML = `
            <p class="friends-empty">
                ${escapeHTML(error.message)}
            </p>
        `;
    }
}


/* =========================================
   REMOVE FRIEND
========================================= */

async function removeFriend(friendId) {

    if (!confirm("Are you sure you want to remove this friend?")) {
        return;
    }

    try {

        const result = await apiRequest(
            "remove_friend.php",
            "POST",
            {
                friend_id: friendId
            }
        );

        showMessage(
            result.message || "Friend removed successfully."
        );

        await loadFriends();

    } catch (error) {

        showMessage(error.message, "error");
    }
}


/* =========================================
   BUTTON EVENT LISTENERS
========================================= */

document.addEventListener("click", function (event) {

    const button = event.target.closest("[data-action]");

    if (!button) return;

    const action = button.dataset.action;

    if (action === "send-request") {

        sendRequest(Number(button.dataset.userId));

    }

    else if (action === "accept") {

        acceptRequest(Number(button.dataset.requestId));

    }

    else if (action === "reject") {

        rejectRequest(Number(button.dataset.requestId));

    }

    else if (action === "remove") {

        removeFriend(Number(button.dataset.friendId));

    }

});


/* =========================================
   SEARCH BUTTON
========================================= */

const searchButton = document.getElementById("searchPlayersBtn");

if (searchButton) {

    searchButton.addEventListener("click", searchPlayers);

}


const searchInput = document.getElementById("playerSearch");

if (searchInput) {

    searchInput.addEventListener("keydown", function (event) {

        if (event.key === "Enter") {
            searchPlayers();
        }

    });

}


/* =========================================
   AUTOMATIC REFRESH
========================================= */

let isRefreshingFriends = false;

async function refreshFriendsData() {

    if (isRefreshingFriends) return;

    isRefreshingFriends = true;

    try {

        await Promise.all([
            loadRequests(),
            loadFriends()
        ]);

    } finally {

        isRefreshingFriends = false;
    }
}


/* =========================================
   INITIALIZE FRIENDS SYSTEM
========================================= */

// Update online presence immediately
updatePresence();

// Update presence every 15 seconds
setInterval(updatePresence, 15000);

// Load friends and requests immediately
refreshFriendsData();

// Refresh friends and requests every 5 seconds
setInterval(refreshFriendsData, 5000);
