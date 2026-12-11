
<?php

function setRememberCookie($value, $expires) {
    setcookie("gamezone_remember", $value, [
        "expires" => $expires,
        "path" => "/",
        "secure" => false,
        "httponly" => true,
        "samesite" => "Lax"
    ]);
}

function createRememberToken($conn, $userId) {
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));

    $expires = time() + (30 * 24 * 60 * 60);
    $expiryDate = date("Y-m-d H:i:s", $expires);

    $stmt = $conn->prepare(
        "INSERT INTO remember_tokens
        (user_id, selector, token_hash, expires_at)
        VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $userId,
        $selector,
        hash("sha256", $validator),
        $expiryDate
    ]);

    setRememberCookie($selector . ":" . $validator, $expires);
}

function restoreRememberedUser($conn) {
    if (isset($_SESSION["user_id"])) {
        return true;
    }

    if (empty($_COOKIE["gamezone_remember"])) {
        return false;
    }

    $parts = explode(":", $_COOKIE["gamezone_remember"], 2);

    if (count($parts) !== 2) {
        setRememberCookie("", time() - 3600);
        return false;
    }

    [$selector, $validator] = $parts;

    if (!ctype_xdigit($selector) || !ctype_xdigit($validator)) {
        setRememberCookie("", time() - 3600);
        return false;
    }

    $stmt = $conn->prepare(
        "SELECT rt.user_id, rt.token_hash, rt.expires_at,
                u.username, u.email, u.role
         FROM remember_tokens rt
         INNER JOIN users u ON rt.user_id = u.id
         WHERE rt.selector = ?
         LIMIT 1"
    );

    $stmt->execute([$selector]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$data ||
        strtotime($data["expires_at"]) <= time() ||
        !hash_equals(
            $data["token_hash"],
            hash("sha256", $validator)
        )
    ) {
        setRememberCookie("", time() - 3600);
        return false;
    }

    session_regenerate_id(true);

    $_SESSION["user_id"] = $data["user_id"];
    $_SESSION["username"] = $data["username"];
    $_SESSION["email"] = $data["email"];
    $_SESSION["role"] = $data["role"];

    // Rotate the token after successful restoration.
    $delete = $conn->prepare(
        "DELETE FROM remember_tokens WHERE selector = ?"
    );
    $delete->execute([$selector]);

    createRememberToken($conn, $data["user_id"]);

    return true;
}
?>
