
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

try {

    require_once __DIR__ . "/../config/db.php";
    require_once __DIR__ . "/../auth/remember.php";

    // Restore remembered login if required
    restoreRememberedUser($conn);

    // Check login
    if (empty($_SESSION["user_id"])) {

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Please log in first."
        ]);

        exit;
    }

    // Get requested player ID
    $playerId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

    if (!$playerId || $playerId < 1) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Invalid player ID."
        ]);

        exit;
    }

    // Get public player information and statistics
    $stmt = $conn->prepare("
        SELECT
            u.id,
            u.username,
            u.role,
            u.created_at,
            u.avatar_path,
            u.xp,

            (
                SELECT COUNT(*)
                FROM scores s
                WHERE s.user_id = u.id
            ) AS games_played,

            (
                SELECT COUNT(*)
                FROM user_achievements ua
                WHERE ua.user_id = u.id
            ) AS unlocked_badges,

            (
                SELECT COUNT(*)
                FROM friend_requests fr
                WHERE
                    fr.status = 'accepted'
                    AND (
                        fr.sender_id = u.id
                        OR fr.receiver_id = u.id
                    )
            ) AS total_friends

        FROM users u
        WHERE u.id = ?
        LIMIT 1
    ");

    $stmt->execute([$playerId]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Player not found."
        ]);

        exit;
    }

    echo json_encode([
        "success" => true,
        "user" => $user
    ]);

    exit;

} catch (Throwable $e) {

    error_log("Public Profile Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not load player profile."
    ]);

    exit;
}
?>
