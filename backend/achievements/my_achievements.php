
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];

try {

    $conn->beginTransaction();

    // Count different games played by this user
    $gamesQuery = $conn->prepare("
        SELECT COUNT(DISTINCT game_id)
        FROM scores
        WHERE user_id = ?
    ");

    $gamesQuery->execute([$user_id]);

    $completedGames = (int) $gamesQuery->fetchColumn();

    // Find eligible achievements
    $eligibleQuery = $conn->prepare("
        SELECT id, xp_reward
        FROM achievements
        WHERE required_games <= ?
    ");

    $eligibleQuery->execute([$completedGames]);

    $eligibleAchievements = $eligibleQuery->fetchAll(PDO::FETCH_ASSOC);

    // Unlock achievements and award XP only once
    $unlockQuery = $conn->prepare("
        INSERT IGNORE INTO user_achievements
            (user_id, achievement_id)
        VALUES (?, ?)
    ");

    $xpQuery = $conn->prepare("
        UPDATE users
        SET xp = xp + ?
        WHERE id = ?
    ");

    foreach ($eligibleAchievements as $achievement) {

        $unlockQuery->execute([
            $user_id,
            (int) $achievement["id"]
        ]);

        // XP is awarded only when a new badge is inserted
        if ($unlockQuery->rowCount() === 1) {

            $reward = (int) $achievement["xp_reward"];

            if ($reward > 0) {
                $xpQuery->execute([
                    $reward,
                    $user_id
                ]);
            }
        }
    }

    // Get updated total XP
    $totalXPQuery = $conn->prepare("
        SELECT xp
        FROM users
        WHERE id = ?
    ");

    $totalXPQuery->execute([$user_id]);

    $totalXP = (int) $totalXPQuery->fetchColumn();

    // Get all achievements and unlock status
    $query = $conn->prepare("
        SELECT
            a.id,
            a.code,
            a.name,
            a.description,
            a.xp_reward,
            a.required_games,
            ua.unlocked_at,
            CASE
                WHEN ua.id IS NOT NULL THEN 1
                ELSE 0
            END AS unlocked
        FROM achievements a
        LEFT JOIN user_achievements ua
            ON ua.achievement_id = a.id
            AND ua.user_id = ?
        ORDER BY a.required_games ASC
    ");

    $query->execute([$user_id]);

    $achievements = $query->fetchAll(PDO::FETCH_ASSOC);

    $unlockedCount = 0;

    foreach ($achievements as &$achievement) {

        $achievement["unlocked"] =
            (int) $achievement["unlocked"];

        $achievement["xp_reward"] =
            (int) $achievement["xp_reward"];

        $achievement["required_games"] =
            (int) $achievement["required_games"];

        if ($achievement["unlocked"] === 1) {
            $unlockedCount++;
        }
    }

    unset($achievement);

    $conn->commit();

    echo json_encode([
        "success" => true,
        "total_xp" => $totalXP,
        "completed_games" => $completedGames,
        "total_achievements" => count($achievements),
        "unlocked_count" => $unlockedCount,
        "locked_count" => count($achievements) - $unlockedCount,
        "achievements" => $achievements
    ]);

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Achievements Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load achievements."
    ]);
}

exit;

?>
