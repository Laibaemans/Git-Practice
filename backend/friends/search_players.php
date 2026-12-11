
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$search = trim($_GET["q"] ?? "");

if (strlen($search) < 2) {
    echo json_encode([
        "success" => true,
        "players" => []
    ]);
    exit;
}

try {

    $query = $conn->prepare("
        SELECT
            u.id,
            u.username,
            u.avatar_path,
            CASE
                WHEN u.last_seen >= DATE_SUB(NOW(), INTERVAL 60 SECOND)
                THEN 'online'
                ELSE 'offline'
            END AS online_status
        FROM users u
        WHERE u.id != ?
          AND u.username LIKE ?
          AND NOT EXISTS (
              SELECT 1
              FROM friend_requests fr
              WHERE (
                  (fr.sender_id = ? AND fr.receiver_id = u.id)
                  OR
                  (fr.sender_id = u.id AND fr.receiver_id = ?)
              )
              AND fr.status IN ('pending', 'accepted')
          )
        ORDER BY u.username ASC
        LIMIT 20
    ");

    $query->execute([
        $user_id,
        "%" . $search . "%",
        $user_id,
        $user_id
    ]);

    $players = $query->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "count" => count($players),
        "players" => $players
    ]);

} catch (PDOException $e) {

    error_log("Search Players Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to search players."
    ]);
}

exit;
