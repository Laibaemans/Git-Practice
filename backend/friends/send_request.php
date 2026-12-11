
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

// Only POST requests allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$sender_id = (int) $_SESSION["user_id"];

$receiver_id = isset($_POST["receiver_id"])
    ? (int) $_POST["receiver_id"]
    : 0;

// Validate receiver
if ($receiver_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid player ID."
    ]);
    exit;
}

// Prevent sending request to yourself
if ($sender_id === $receiver_id) {
    echo json_encode([
        "success" => false,
        "message" => "You cannot send a request to yourself."
    ]);
    exit;
}

try {

    // Check whether receiver exists
    $userQuery = $conn->prepare(
        "SELECT id FROM users WHERE id = ?"
    );

    $userQuery->execute([$receiver_id]);

    if (!$userQuery->fetch(PDO::FETCH_ASSOC)) {
        echo json_encode([
            "success" => false,
            "message" => "Player not found."
        ]);
        exit;
    }

    // Check existing request or friendship in either direction
    $checkQuery = $conn->prepare("
        SELECT id, status, sender_id, receiver_id
        FROM friend_requests
        WHERE
            (sender_id = ? AND receiver_id = ?)
            OR
            (sender_id = ? AND receiver_id = ?)
        LIMIT 1
    ");

    $checkQuery->execute([
        $sender_id,
        $receiver_id,
        $receiver_id,
        $sender_id
    ]);

    $existing = $checkQuery->fetch(PDO::FETCH_ASSOC);

    if ($existing) {

        if ($existing["status"] === "accepted") {
            $message = "You are already friends.";
        } elseif ($existing["status"] === "pending") {
            $message = "A friend request already exists.";
        } else {
            $message = "A previous request already exists.";
        }

        echo json_encode([
            "success" => false,
            "message" => $message
        ]);
        exit;
    }

    // Insert friend request
    $insertQuery = $conn->prepare("
        INSERT INTO friend_requests
        (sender_id, receiver_id, status)
        VALUES (?, ?, 'pending')
    ");

    $insertQuery->execute([
        $sender_id,
        $receiver_id
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Friend request sent successfully."
    ]);

} catch (PDOException $e) {

    error_log("Friend Request Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Server error. Please try again."
    ]);
}

exit;
