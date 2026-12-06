<?php
require_once __DIR__ . "/db.php";

$topic = $_GET["topic"] ?? "All";
if ($topic !== "All" && $topic !== "") {
  $stmt = $conn->prepare("SELECT id, topic, question_type, prompt, options_json FROM questions WHERE topic = ? ORDER BY id ASC");
  $stmt->bind_param("s", $topic);
} else {
  $stmt = $conn->prepare("SELECT id, topic, question_type, prompt, options_json FROM questions ORDER BY id ASC");
}

$stmt->execute();
$res = $stmt->get_result();
$questions = [];

while ($row = $res->fetch_assoc()) {
  $questions[] = [
    "id" => (int)$row["id"],
    "topic" => $row["topic"],
    "question_type" => $row["question_type"],
    "prompt" => $row["prompt"],
    "options" => json_decode($row["options_json"], true) ?? []
  ];
}

$topicsRes = $conn->query("SELECT DISTINCT topic FROM questions ORDER BY topic ASC");
$topics = [];
if ($topicsRes) {
  while ($t = $topicsRes->fetch_assoc()) {
    if (!empty($t["topic"])) {
      $topics[] = $t["topic"];
    }
  }
}

echo json_encode([
  "questions" => $questions,
  "topics" => $topics
]);