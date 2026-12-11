
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

// Errors ko browser response mein show nahi karna.
ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

try {

    // Database aur Remember Me files
    require_once __DIR__ . "/../config/db.php";
    require_once __DIR__ . "/remember.php";

    // Sirf POST request allow hai
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);

        echo json_encode([
            "success" => false,
            "message" => "Invalid request method."
        ]);
        exit;
    }

    // Form data
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $rememberMe = ($_POST["remember_me"] ?? "") === "1";

    // Empty fields check
    if ($email === "" || $password === "") {
        echo json_encode([
            "success" => false,
            "message" => "Please enter email and password."
        ]);
        exit;
    }

    // Email format check
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            "success" => false,
            "message" => "Please enter a valid email address."
        ]);
        exit;
    }

    // User database se find karein
    $stmt = $conn->prepare(
        "SELECT id, username, email, password, role
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Password verify
    if (!$user || !password_verify($password, $user["password"])) {
        echo json_encode([
            "success" => false,
            "message" => "Invalid email or password."
        ]);
        exit;
    }

    // Session regenerate
    session_regenerate_id(true);

    // User session
    $_SESSION["user_id"] = $user["id"];
    $_SESSION["username"] = $user["username"];
    $_SESSION["email"] = $user["email"];
    $_SESSION["role"] = $user["role"];

    // Previous remember token remove
    if (!empty($_COOKIE["gamezone_remember"])) {

        $parts = explode(":", $_COOKIE["gamezone_remember"], 2);

        if (count($parts) === 2) {

            $delete = $conn->prepare(
                "DELETE FROM remember_tokens WHERE selector = ?"
            );

            $delete->execute([$parts[0]]);
        }
    }

    // Remember Me
    if ($rememberMe) {

        createRememberToken($conn, $user["id"]);

    } else {

        setcookie("gamezone_remember", "", [
            "expires" => time() - 3600,
            "path" => "/",
            "secure" => false,
            "httponly" => true,
            "samesite" => "Lax"
        ]);
    }

    // Successful login
    echo json_encode([
        "success" => true,
        "message" => "Login successful!",
        "redirect" => "profile.html"
    ]);

} catch (Throwable $e) {

    // Actual error PHP error log mein save hoga
    error_log("Login Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Login system error. Please check PHP error logs."
    ]);
}

?>
