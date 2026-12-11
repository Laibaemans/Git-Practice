
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

try {

    require_once __DIR__ . "/../config/db.php";

    // Check login session
    if (empty($_SESSION["user_id"])) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Please log in first."
        ]);
        exit;
    }

    $currentUserId = (int) $_SESSION["user_id"];

    if ($_SERVER["REQUEST_METHOD"] !== "GET") {
        http_response_code(405);

        echo json_encode([
            "success" => false,
            "message" => "Invalid request method."
        ]);
        exit;
    }

    // Update current user's online status
    $update = $conn->prepare(
        "UPDATE users
         SET last_seen = NOW()
         WHERE id = ?"
    );

    $update->execute([$currentUserId]);

    // Get other players active within the last 60 seconds
    $stmt = $conn->prepare(
        "SELECT id, username, avatar_path
         FROM users
         WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 60 SECOND)
         AND id != ?
         ORDER BY username ASC
         LIMIT 50"
    );

    $stmt->execute([$currentUserId]);

    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "online_count" => count($players),
        "players" => $players
    ]);

    exit;

} catch (Throwable $e) {

    error_log("Online Players Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not load online players."
    ]);
}

?>
