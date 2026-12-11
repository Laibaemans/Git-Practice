
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../auth/remember.php";

restoreRememberedUser($conn);

try {

    $sql = "
        SELECT
            u.id,
            u.username,
            SUM(s.score) AS total_score,
            COUNT(s.id) AS games_played
        FROM users u
        INNER JOIN scores s
            ON u.id = s.user_id
        GROUP BY u.id, u.username
        ORDER BY total_score DESC, u.username ASC
        LIMIT 100
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($players as &$player) {
        $player["id"] = (int) $player["id"];
        $player["total_score"] = (int) $player["total_score"];
        $player["games_played"] = (int) $player["games_played"];
    }

    unset($player);

    // Calculate logged-in player's global rank
    $myRank = null;

    if (isset($_SESSION["user_id"])) {

        $userId = (int) $_SESSION["user_id"];

        $rankSql = "
            SELECT COUNT(*) + 1 AS my_rank
            FROM (
                SELECT user_id, SUM(score) AS total_score
                FROM scores
                GROUP BY user_id
            ) AS rankings
            WHERE rankings.total_score > (
                SELECT COALESCE(SUM(score), 0)
                FROM scores
                WHERE user_id = ?
            )
        ";

        $rankStmt = $conn->prepare($rankSql);
        $rankStmt->execute([$userId]);

        $myRank = (int) $rankStmt->fetchColumn();
    }

    echo json_encode([
        "success" => true,
        "leaderboard" => $players,
        "my_rank" => $myRank
    ]);

} catch (PDOException $e) {

    error_log("Leaderboard Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load leaderboard."
    ]);

}

?>
