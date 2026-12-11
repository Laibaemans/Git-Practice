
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

if (!isset($_SESSION["user_id"])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit;
}

try {

    $user_id = (int) $_SESSION["user_id"];

    $stmt = $conn->prepare("
        SELECT
            u.id,
            u.username,
            u.email,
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
                WHERE fr.status = 'accepted'
                AND (
                    fr.sender_id = u.id
                    OR fr.receiver_id = u.id
                )
            ) AS total_friends

        FROM users u
        WHERE u.id = ?
    ");

    $stmt->execute([$user_id]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {

        session_unset();
        session_destroy();

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "User not found."
        ]);

        exit;
    }

    // Convert statistics into integers
    $user["xp"] = (int) $user["xp"];
    $user["games_played"] = (int) $user["games_played"];
    $user["unlocked_badges"] = (int) $user["unlocked_badges"];
    $user["total_friends"] = (int) $user["total_friends"];

    echo json_encode([
        "success" => true,
        "user" => $user
    ]);

} catch (PDOException $e) {

    error_log("Profile Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load profile."
    ]);

}

exit;

?>
