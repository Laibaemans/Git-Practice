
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

// Only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$friend_id = isset($_POST["friend_id"])
    ? (int) $_POST["friend_id"]
    : 0;

if ($friend_id <= 0 || $friend_id === $user_id) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid friend ID."
    ]);
    exit;
}

try {

    // Remove accepted friendship in either direction
    $delete = $conn->prepare("
        DELETE FROM friend_requests
        WHERE status = 'accepted'
        AND (
            (sender_id = ? AND receiver_id = ?)
            OR
            (sender_id = ? AND receiver_id = ?)
        )
    ");

    $delete->execute([
        $user_id,
        $friend_id,
        $friend_id,
        $user_id
    ]);

    if ($delete->rowCount() === 0) {
        echo json_encode([
            "success" => false,
            "message" => "Friendship not found."
        ]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "message" => "Friend removed successfully."
    ]);

} catch (PDOException $e) {

    error_log("Remove Friend Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to remove friend."
    ]);
}

exit;
