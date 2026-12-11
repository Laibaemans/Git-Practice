
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

require_once __DIR__ . "/../config/db.php";

// Check login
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
            u.id,
            u.username,
            u.avatar_path,
            u.last_seen,
            CASE
                WHEN u.last_seen >= DATE_SUB(NOW(), INTERVAL 60 SECOND)
                THEN 'online'
                ELSE 'offline'
            END AS online_status
        FROM friend_requests fr
        INNER JOIN users u
            ON (
                (fr.sender_id = ? AND u.id = fr.receiver_id)
                OR
                (fr.receiver_id = ? AND u.id = fr.sender_id)
            )
        WHERE fr.status = 'accepted'
        ORDER BY
            (u.last_seen >= DATE_SUB(NOW(), INTERVAL 60 SECOND)) DESC,
            u.username ASC
    ");

    $query->execute([
        $user_id,
        $user_id
    ]);

    $friends = $query->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "count" => count($friends),
        "friends" => $friends
    ]);

} catch (PDOException $e) {

    error_log("Friends List Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to load friends."
    ]);
}

exit;
