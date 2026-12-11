
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

require_once __DIR__ . "/config/db.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit;
}

try {

    $userId = (int) $_SESSION["user_id"];

    $stmt = $conn->prepare("
        UPDATE users
        SET last_seen = NOW()
        WHERE id = ?
    ");

    $stmt->execute([$userId]);

    echo json_encode([
        "success" => true,
        "message" => "Presence updated."
    ]);

} catch (PDOException $e) {

    error_log("Presence Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to update presence."
    ]);
}

?>
