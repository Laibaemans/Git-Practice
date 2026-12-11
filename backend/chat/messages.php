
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
            "message" => "Please log in to use Arena Chat."
        ]);
        exit;
    }

    $currentUserId = (int) $_SESSION["user_id"];

    // SEND MESSAGE
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $message = trim($_POST["message"] ?? "");

        if ($message === "") {
            echo json_encode([
                "success" => false,
                "message" => "Please write a message."
            ]);
            exit;
        }

        if (mb_strlen($message) > 500) {
            echo json_encode([
                "success" => false,
                "message" => "Message cannot exceed 500 characters."
            ]);
            exit;
        }

        $stmt = $conn->prepare(
            "INSERT INTO chat_messages (user_id, message)
             VALUES (?, ?)"
        );

        $stmt->execute([$currentUserId, $message]);

        echo json_encode([
            "success" => true,
            "message" => "Message sent successfully."
        ]);
        exit;
    }

    // LOAD MESSAGES
    if ($_SERVER["REQUEST_METHOD"] === "GET") {

        $afterId = filter_input(
            INPUT_GET,
            "after_id",
            FILTER_VALIDATE_INT
        );

        $afterId = max(0, (int) ($afterId ?? 0));

        if ($afterId === 0) {

            // First load: get the latest 50 messages
            $stmt = $conn->prepare(
                "SELECT m.id, m.user_id, m.message, m.created_at,
                        u.username, u.avatar_path
                 FROM (
                     SELECT id, user_id, message, created_at
                     FROM chat_messages
                     ORDER BY id DESC
                     LIMIT 50
                 ) AS m
                 INNER JOIN users u ON u.id = m.user_id
                 ORDER BY m.id ASC"
            );

            $stmt->execute();

        } else {

            // Next loads: only get new messages
            $stmt = $conn->prepare(
                "SELECT m.id, m.user_id, m.message, m.created_at,
                        u.username, u.avatar_path
                 FROM chat_messages m
                 INNER JOIN users u ON u.id = m.user_id
                 WHERE m.id > ?
                 ORDER BY m.id ASC
                 LIMIT 100"
            );

            $stmt->execute([$afterId]);
        }

        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "success" => true,
            "current_user_id" => $currentUserId,
            "messages" => $messages
        ]);

        exit;
    }

    // Other request methods are not allowed
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

} catch (Throwable $e) {

    error_log("Arena Chat Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Chat server error. Please try again."
    ]);
}

?>
