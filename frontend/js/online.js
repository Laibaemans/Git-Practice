
(() => {
  const playerList = document.getElementById("onlinePlayerList");
  const onlineCount = document.getElementById("onlineCount");

  if (!playerList || !onlineCount) return;

  async function loadOnlinePlayers() {
    try {
      const response = await fetch(
        "../backend/users/online.php",
        {
          method: "GET",
          credentials: "same-origin",
          cache: "no-store"
        }
      );

      const data = await response.json();

      if (!response.ok || !data.success) {
        onlineCount.textContent = "0";
        playerList.innerHTML = "";

        const message = document.createElement("p");
        message.className = "online-message";
        message.textContent = "Please log in to see online players.";

        playerList.appendChild(message);
        return;
      }

      onlineCount.textContent = data.online_count;
      playerList.innerHTML = "";

      if (!data.players || data.players.length === 0) {
        const message = document.createElement("p");
        message.className = "online-message";
        message.textContent = "No other players are online right now.";

        playerList.appendChild(message);
        return;
      }

      data.players.forEach(player => {
        const card = document.createElement("article");
        card.className = "online-player";

        const avatar = document.createElement("div");
        avatar.className = "online-avatar";

        if (player.avatar_path) {
          const image = document.createElement("img");

          image.src = player.avatar_path;
          image.alt = "";

          image.onerror = () => {
            image.remove();
            avatar.textContent =
              (player.username || "P").charAt(0).toUpperCase();
          };

          avatar.appendChild(image);
        } else {
          avatar.textContent =
            (player.username || "P").charAt(0).toUpperCase();
        }

        const info = document.createElement("div");
        info.className = "online-player-info";

        const username = document.createElement("strong");
        username.textContent = player.username || "Player";

        const status = document.createElement("small");
        status.textContent = "● ONLINE";

        info.append(username, status);
        card.append(avatar, info);

        // Open selected player's public profile
        const openProfile = () => {
          if (!player.id) return;

          window.location.href =
            "profile.html?id=" + encodeURIComponent(player.id);
        };

        avatar.style.cursor = "pointer";
        username.style.cursor = "pointer";

        avatar.title = "View profile";
        username.title = "View profile";

        avatar.addEventListener("click", openProfile);
        username.addEventListener("click", openProfile);

        playerList.appendChild(card);
      });

    } catch (error) {
      playerList.innerHTML = "";

      const message = document.createElement("p");
      message.className = "online-message";
      message.textContent = "Unable to connect. Retrying...";

      playerList.appendChild(message);
    }
  }

  loadOnlinePlayers();

  // Refresh online status every 15 seconds
  setInterval(loadOnlinePlayers, 15000);

})();
