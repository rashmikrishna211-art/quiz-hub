<?php
require_once __DIR__ . "/db.php";

$res = $conn->query("SELECT player_name, topic, score, total_questions, seconds_taken, created_at FROM attempts ORDER BY score DESC, seconds_taken ASC, id DESC LIMIT 15");
$attempts = [];
while ($row = $res->fetch_assoc()) {
  $attempts[] = $row;
}

echo json_encode(["attempts" => $attempts]);