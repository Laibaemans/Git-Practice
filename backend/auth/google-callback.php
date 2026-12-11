
<?php
session_start();

require_once __DIR__ . '/../config/google.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../../vendor/autoload.php';

if (
    !isset($_GET['state'], $_SESSION['google_oauth_state']) ||
    !hash_equals($_SESSION['google_oauth_state'], $_GET['state'])
) {
    unset($_SESSION['google_oauth_state']);
    exit('Invalid OAuth state. Please try again.');
}

unset($_SESSION['google_oauth_state']);

if (isset($_GET['error'])) {
    exit('Google login was cancelled or denied.');
}

if (!isset($_GET['code'])) {
    exit('Google authorization code missing.');
}

$client = new Google\Client();

$client->setClientId(GOOGLE_CLIENT_ID);
$client->setClientSecret(GOOGLE_CLIENT_SECRET);
$client->setRedirectUri(GOOGLE_REDIRECT_URI);

try {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

    if (isset($token['error'])) {
        throw new Exception('Google token verification failed.');
    }

    $payload = $client->verifyIdToken();

    if (!$payload || empty($payload['sub']) ||
        empty($payload['email']) ||
        empty($payload['email_verified'])) {
        throw new Exception('Google account verification failed.');
    }

    $googleId = $payload['sub'];
    $email = strtolower($payload['email']);
    $name = trim($payload['name'] ?? explode('@', $email)[0]);

    $stmt = $conn->prepare(
        "SELECT id, username, email, role, google_id
         FROM users
         WHERE google_id = ? OR email = ?
         LIMIT 1"
    );

    $stmt->execute([$googleId, $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {

        if (!empty($user['google_id']) &&
            $user['google_id'] !== $googleId) {
            throw new Exception('This email is linked to another Google account.');
        }

        if (empty($user['google_id'])) {
            $update = $conn->prepare(
                "UPDATE users SET google_id = ? WHERE id = ?"
            );
            $update->execute([$googleId, $user['id']]);
        }

    } else {

        $baseUsername = preg_replace(
            '/[^a-zA-Z0-9_]/',
            '',
            explode('@', $email)[0]
        );

        if ($baseUsername === '') {
            $baseUsername = 'player';
        }

        $username = substr($baseUsername, 0, 40);
        $counter = 1;

        while (true) {
            $check = $conn->prepare(
                "SELECT id FROM users WHERE username = ? LIMIT 1"
            );
            $check->execute([$username]);

            if (!$check->fetch()) {
                break;
            }

            $username = substr($baseUsername, 0, 40) . $counter;
            $counter++;
        }

        $randomPassword = password_hash(
            bin2hex(random_bytes(32)),
            PASSWORD_DEFAULT
        );

        $insert = $conn->prepare(
            "INSERT INTO users (username, email, password, google_id, role)
             VALUES (?, ?, ?, ?, 'user')"
        );

        $insert->execute([
            $username,
            $email,
            $randomPassword,
            $googleId
        ]);

        $userId = $pdo->lastInsertId();

        $user = [
            'id' => $userId,
            'username' => $username,
            'email' => $email,
            'role' => 'user'
        ];
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    header('Location: /frontend/profile.html');
    exit;

} catch (Throwable $e) {
    error_log('Google OAuth Error: ' . $e->getMessage());
    http_response_code(500);
    exit('Google login failed. Please try again.');
}
