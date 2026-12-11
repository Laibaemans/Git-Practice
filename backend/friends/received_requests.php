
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

$user_id = (int) $_SESSION["user_id"];

try {

    $query = $conn->prepare("
        SELECT
            fr.id AS request_id,
            fr.created_at,
            u.id AS sender_id,
            u.username,
            u.avatar_path,
            CASE
                WHEN u.last_seen >= DATE_SUB(NOW(), INTERVAL 60 SECOND)
                THEN 'online'
                ELSE 'offline'
            END AS online_status
        FROM friend_requests fr
        INNER JOIN users u
            ON u.id = fr.sender_id
        WHERE fr.receiver_id = ?
          AND fr.status = 'pending'
        ORDER BY fr.created_at DESC
    ");

    $query->execute([$user_id]);

    $requests = $query->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "count" => count($requests),
        "requests" => $requests
    ]);

} catch (PDOException $e) {

    error_log("Received Requests Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to load friend requests."
    ]);
}

exit;
