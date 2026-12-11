
<?php

session_start();

header("Content-Type: application/json");

require_once __DIR__ . "/../config/db.php";

// Delete Remember Me token from database.
if (!empty($_COOKIE["gamezone_remember"])) {

    $parts = explode(":", $_COOKIE["gamezone_remember"], 2);

    if (count($parts) === 2) {

        $stmt = $conn->prepare(
            "DELETE FROM remember_tokens WHERE selector = ?"
        );

        $stmt->execute([$parts[0]]);
    }
}

// Clear Remember Me cookie.
setcookie("gamezone_remember", "", [
    "expires" => time() - 3600,
    "path" => "/GameZoneArena/",
    "secure" => false,
    "httponly" => true,
    "samesite" => "Lax"
]);

// Clear session.
$_SESSION = [];

if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );

}

session_destroy();

echo json_encode([
    "success" => true,
    "message" => "Logged out successfully!"
]);

?>
