
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../auth/remember.php";

// Restore remembered login
restoreRememberedUser($conn);

// Check login
if (!isset($_SESSION["user_id"])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit;
}

// Only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit;
}

// Get input
$game_id = filter_input(INPUT_POST, "game_id", FILTER_VALIDATE_INT);
$score = filter_input(INPUT_POST, "score", FILTER_VALIDATE_INT);

if (
    !$game_id ||
    $score === false ||
    $score === null ||
    $score < 0
) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid game ID or score."
    ]);

    exit;
}

$user_id = (int) $_SESSION["user_id"];

try {

    // Start transaction
    $conn->beginTransaction();

    // Check active game
    $check = $conn->prepare("
        SELECT id, game_name
        FROM games
        WHERE id = ? AND status = 'active'
    ");

    $check->execute([$game_id]);

    $game = $check->fetch(PDO::FETCH_ASSOC);

    if (!$game) {

        $conn->rollBack();

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Game not found or inactive."
        ]);

        exit;
    }

    // Save score
    $stmt = $conn->prepare("
        INSERT INTO scores (user_id, game_id, score)
        VALUES (?, ?, ?)
    ");

    $stmt->execute([
        $user_id,
        $game_id,
        $score
    ]);

    // Count different games played
    $countQuery = $conn->prepare("
        SELECT COUNT(DISTINCT game_id)
        FROM scores
        WHERE user_id = ?
    ");

    $countQuery->execute([$user_id]);

    $completedGames = (int) $countQuery->fetchColumn();

    // Find eligible achievements
    $achievementQuery = $conn->prepare("
        SELECT
            id,
            code,
            name,
            description,
            xp_reward
        FROM achievements
        WHERE required_games <= ?
        ORDER BY required_games ASC
    ");

    $achievementQuery->execute([$completedGames]);

    $achievements = $achievementQuery->fetchAll(PDO::FETCH_ASSOC);

    $newAchievements = [];
    $xpAwarded = 0;

    foreach ($achievements as $achievement) {

        // Unlock achievement only once
        $unlock = $conn->prepare("
            INSERT IGNORE INTO user_achievements
            (user_id, achievement_id)
            VALUES (?, ?)
        ");

        $unlock->execute([
            $user_id,
            $achievement["id"]
        ]);

        // Award XP only if newly unlocked
        if ($unlock->rowCount() === 1) {

            $reward = (int) $achievement["xp_reward"];

            $xpAwarded += $reward;

            $newAchievements[] = [
                "code" => $achievement["code"],
                "name" => $achievement["name"],
                "description" => $achievement["description"],
                "xp_reward" => $reward
            ];
        }
    }

    // Update player XP
    if ($xpAwarded > 0) {

        $updateXP = $conn->prepare("
            UPDATE users
            SET xp = xp + ?
            WHERE id = ?
        ");

        $updateXP->execute([
            $xpAwarded,
            $user_id
        ]);
    }

    // Get total XP
    $xpQuery = $conn->prepare("
        SELECT xp
        FROM users
        WHERE id = ?
    ");

    $xpQuery->execute([$user_id]);

    $totalXP = (int) $xpQuery->fetchColumn();

    // Commit all changes
    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Score saved successfully!",
        "game_name" => $game["game_name"],
        "completed_games" => $completedGames,
        "xp_awarded" => $xpAwarded,
        "total_xp" => $totalXP,
        "new_achievements" => $newAchievements
    ]);

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Save Score Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to save score or unlock achievement."
    ]);
}

exit;

?>
