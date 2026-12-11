
/* GAMEZONE ARENA - ACHIEVEMENTS JS */

const ACHIEVEMENTS_API = "../backend/achievements/my_achievements.php";


/* ELEMENTS */

const totalXP = document.getElementById("totalXP");
const unlockedCount = document.getElementById("unlockedCount");
const lockedCount = document.getElementById("lockedCount");

const progressText = document.getElementById("progressText");
const progressPercentage = document.getElementById("progressPercentage");
const progressBar = document.getElementById("progressBar");

const badgeCount = document.getElementById("badgeCount");
const achievementsGrid = document.getElementById("achievementsGrid");


/* ACHIEVEMENT ICONS */

function getAchievementIcon(code) {

    const icons = {
        first_victory: "🏆",
        game_explorer: "🎮",
        game_master: "👑"
    };

    return icons[code] || "🏅";
}


/* ESCAPE HTML */

function escapeHTML(value) {

    return String(value ?? "").replace(/[&<>"']/g, function(char) {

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


/* LOAD ACHIEVEMENTS */

async function loadAchievements() {

    achievementsGrid.innerHTML = `
        <div class="achievement-loading">
            Loading your achievements...
        </div>
    `;

    try {

        const response = await fetch(ACHIEVEMENTS_API, {
            method: "GET",
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            throw new Error(
                result.message || "Unable to load achievements."
            );
        }

        displayAchievements(result);

    } catch (error) {

        achievementsGrid.innerHTML = `
            <div class="achievement-empty">
                ${escapeHTML(error.message)}
            </div>
        `;

        console.error("Achievements Error:", error);
    }
}


/* DISPLAY PLAYER STATS */

function displayAchievements(data) {

    const achievements = data.achievements || [];

    const total = achievements.length;

    const unlocked = Number(data.unlocked_count) || 0;

    const locked = Number(data.locked_count) || 0;

    const xp = Number(data.total_xp) || 0;

    const percentage = total > 0
        ? Math.round((unlocked / total) * 100)
        : 0;


    // Update statistics

    totalXP.textContent = xp;

    unlockedCount.textContent = unlocked;

    lockedCount.textContent = locked;


    // Update progress

    progressText.textContent =
        `${unlocked} of ${total} achievements unlocked`;

    progressPercentage.textContent = percentage + "%";

    progressBar.style.width = percentage + "%";

    badgeCount.textContent = `${total} Badges`;


    // Display badges

    displayBadgeCards(achievements);
}


/* DISPLAY BADGE CARDS */

function displayBadgeCards(achievements) {

    if (achievements.length === 0) {

        achievementsGrid.innerHTML = `
            <div class="achievement-empty">
                No achievements available yet.
            </div>
        `;

        return;
    }

    achievementsGrid.innerHTML = achievements.map(achievement => {

        const isUnlocked = Number(achievement.unlocked) === 1;

        const icon = isUnlocked
            ? getAchievementIcon(achievement.code)
            : "🔒";

        const status = isUnlocked
            ? "✓ Unlocked"
            : "🔒 Locked";

        return `

            <div class="achievement-card ${isUnlocked ? "unlocked" : "locked"}">

                <div class="achievement-icon">
                    ${icon}
                </div>

                <h3>
                    ${escapeHTML(achievement.name)}
                </h3>

                <p>
                    ${escapeHTML(achievement.description)}
                </p>

                <span class="achievement-reward">
                    ⚡ ${Number(achievement.xp_reward)} XP
                </span>

                <span class="achievement-status">
                    ${status}
                </span>

            </div>

        `;

    }).join("");
}


/* INITIALIZE PAGE */

document.addEventListener("DOMContentLoaded", function() {

    loadAchievements();

});
