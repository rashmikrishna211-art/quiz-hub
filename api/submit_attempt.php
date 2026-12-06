<?php
require_once __DIR__ . "/db.php";

$input = json_decode(file_get_contents("php://input"), true) ?? [];
$playerName = trim($input["player_name"] ?? "Guest Learner");
if ($playerName === "") $playerName = "Guest Learner";
$topic = $input["topic"] ?? "All";
$secondsTaken = max(1, (int)($input["seconds_taken"] ?? 1));
$answers = $input["answers"] ?? [];

$qRes = $conn->query("SELECT id, prompt, options_json, correct_index, explanation FROM questions ORDER BY id ASC");
$score = 0;
$total = 0;
$breakdown = [];

while ($q = $qRes->fetch_assoc()) {
  $qid = (string)$q["id"];
  if (!array_key_exists($qid, $answers)) continue;
  $total++;
  $options = json_decode($q["options_json"], true) ?? [];
  $picked = (int)$answers[$qid];
  $correctIdx = (int)$q["correct_index"];
  $isCorrect = ($picked === $correctIdx);
  if ($isCorrect) $score++;

  $breakdown[] = [
    "id" => (int)$q["id"],
    "prompt" => $q["prompt"],
    "is_correct" => $isCorrect,
    "correct_option" => $options[$correctIdx] ?? "",
    "explanation" => $q["explanation"]
  ];
}

$ins = $conn->prepare("INSERT INTO attempts (player_name, topic, score, total_questions, seconds_taken) VALUES (?, ?, ?, ?, ?)");
$ins->bind_param("ssiii", $playerName, $topic, $score, $total, $secondsTaken);
$ins->execute();

echo json_encode([
  "score" => $score,
  "total" => $total,
  "seconds_taken" => $secondsTaken,
  "breakdown" => $breakdown
]);