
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

$request_id = isset($_POST["request_id"])
    ? (int) $_POST["request_id"]
    : 0;

if ($request_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request ID."
    ]);
    exit;
}

try {

    // Only receiver can reject their own request
    $check = $conn->prepare("
        SELECT id
        FROM friend_requests
        WHERE id = ?
        AND receiver_id = ?
        AND status = 'pending'
    ");

    $check->execute([
        $request_id,
        $user_id
    ]);

    if (!$check->fetch(PDO::FETCH_ASSOC)) {
        echo json_encode([
            "success" => false,
            "message" => "Friend request not found."
        ]);
        exit;
    }

    // Reject request
    $update = $conn->prepare("
        UPDATE friend_requests
        SET status = 'rejected'
        WHERE id = ?
        AND receiver_id = ?
        AND status = 'pending'
    ");

    $update->execute([
        $request_id,
        $user_id
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Friend request rejected successfully."
    ]);

} catch (PDOException $e) {

    error_log("Reject Friend Request Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Server error. Please try again."
    ]);
}

exit;
