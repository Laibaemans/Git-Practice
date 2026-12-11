<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../auth/remember.php";
restoreRememberedUser($conn);

if (empty($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Please log in first."]);
    exit;
}
if ($_SERVER["REQUEST_METHOD"] !== "POST" || empty($_FILES["avatar"])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Choose an image to upload."]);
    exit;
}
$file = $_FILES["avatar"];
if ($file["error"] !== UPLOAD_ERR_OK || $file["size"] > 2 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Image must be smaller than 2 MB."]);
    exit;
}
$info = @getimagesize($file["tmp_name"]);
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file["tmp_name"]);
$allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
if (!$info || !isset($allowed[$mime])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Use a JPG, PNG or WEBP image."]);
    exit;
}
$uploadDir = __DIR__ . "/../../frontend/uploads/avatars";
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Could not create the avatar folder."]);
    exit;
}
$filename = "player_" . (int)$_SESSION["user_id"] . "_" . bin2hex(random_bytes(8)) . "." . $allowed[$mime];
$target = $uploadDir . "/" . $filename;
if (!move_uploaded_file($file["tmp_name"], $target)) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Image upload failed."]);
    exit;
}
$relativePath = "uploads/avatars/" . $filename;
try {
    $stmt = $conn->prepare("UPDATE users SET avatar_path = ? WHERE id = ?");
    $stmt->execute([$relativePath, $_SESSION["user_id"]]);
    echo json_encode(["success" => true, "message" => "Profile picture updated!", "avatar_path" => $relativePath]);
} catch (PDOException $e) {
    @unlink($target);
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Could not save profile picture. Run the database upgrade SQL first."]);
}
?>