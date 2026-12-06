<?php
require_once __DIR__ . "/db.php";

// Optional: put your Gemini API key in api/config.php or an environment variable
$GEMINI_API_KEY = getenv("GEMINI_API_KEY") ?: "YOUR_GEMINI_API_KEY";

$topic = trim($_POST["topic"] ?? "General");
if ($topic === "") $topic = "General";
$count = max(1, min(20, (int)($_POST["count"] ?? 6)));
$rawText = trim($_POST["source_text"] ?? "");
$generated = [];

// 1. Handle uploaded file if present
if (!empty($_FILES["resource_file"]["tmp_name"])) {
  $tmpPath = $_FILES["resource_file"]["tmp_name"];
  $origName = $_FILES["resource_file"]["name"] ?? "";
  $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

  if ($ext === "csv") {
    $generated = parseCsvQuestions($tmpPath, $topic);
  } elseif ($ext === "txt" || $ext === "md") {
    $rawText .= "\n" . file_get_contents($tmpPath);
  } elseif ($ext === "docx") {
    $rawText .= "\n" . extractDocxText($tmpPath);
  } elseif ($ext === "pdf") {
    $rawText .= "\n" . extractPdfText($tmpPath);
  } else {
    http_response_code(400);
    echo json_encode(["error" => "Unsupported file type. Use CSV, TXT, MD, DOCX, or PDF."]);
    exit;
  }
}

// 2. If not already parsed from CSV, generate from text/prompt
if (empty($generated)) {
  if (trim($rawText) === "") {
    http_response_code(400);
    echo json_encode(["error" => "Provide a topic prompt, pasted notes, or a supported file."]);
    exit;
  }

  if ($GEMINI_API_KEY !== "" && $GEMINI_API_KEY !== "YOUR_GEMINI_API_KEY") {
    $generated = generateWithGemini($GEMINI_API_KEY, $topic, $count, $rawText);
  } else {
    // Offline fallback: converts "Term: Definition" lines into MCQs without an API key
    $generated = generateFromKeyValueLines($topic, $rawText);
  }
}

if (empty($generated)) {
  http_response_code(422);
  echo json_encode(["error" => "Could not extract or generate valid questions from the provided input."]);
  exit;
}

// 3. Insert valid questions into MySQL
$ins = $conn->prepare(
  "INSERT INTO questions (topic, question_type, prompt, options_json, correct_index, explanation) VALUES (?, ?, ?, ?, ?, ?)"
);
$inserted = 0;

foreach ($generated as $q) {
  $options = $q["options"] ?? [];
  $correctIdx = (int)($q["correct_index"] ?? 0);
  if (empty($q["prompt"]) || count($options) < 2 || !isset($options[$correctIdx])) continue;

  $qTopic = trim($q["topic"] ?? $topic) ?: $topic;
  $qType = ($q["question_type"] ?? "mcq") === "code" ? "code" : "mcq";
  $prompt = trim($q["prompt"]);
  $optJson = json_encode(array_values($options), JSON_UNESCAPED_UNICODE);
  $explanation = trim($q["explanation"] ?? "Generated from study resource.");

  $ins->bind_param("ssssis", $qTopic, $qType, $prompt, $optJson, $correctIdx, $explanation);
  if ($ins->execute()) $inserted++;
}

echo json_encode(["inserted" => $inserted, "topic" => $topic]);

/* ---------------- Helpers ---------------- */

function extractDocxText(string $path): string {
  $zip = new ZipArchive();
  if ($zip->open($path) !== true) return "";
  $xmlData = $zip->getFromName("word/document.xml");
  $zip->close();
  if (!$xmlData) return "";
  $xmlData = str_replace("</w:p>", "\n", $xmlData);
  return trim(strip_tags($xmlData));
}

function extractPdfText(string $path): string {
  // Uses Poppler's pdftotext if installed on the system PATH
  $outFile = tempnam(sys_get_temp_dir(), "pdf_");
  @exec("pdftotext " . escapeshellarg($path) . " " . escapeshellarg($outFile));
  $text = file_exists($outFile) ? file_get_contents($outFile) : "";
  @unlink($outFile);
  return trim($text);
}

function parseCsvQuestions(string $path, string $defaultTopic): array {
  $rows = [];
  if (($h = fopen($path, "r")) !== false) {
    $header = fgetcsv($h);
    while (($data = fgetcsv($h)) !== false) {
      if (count($data) >= 6) {
        // Full MCQ format: topic, prompt, opt1, opt2, opt3, opt4, correct_index, explanation
        $rows[] = [
          "topic" => trim($data[0]) ?: $defaultTopic,
          "question_type" => "mcq",
          "prompt" => $data[1],
          "options" => [$data[2], $data[3], $data[4], $data[5]],
          "correct_index" => (int)($data[6] ?? 0),
          "explanation" => $data[7] ?? "Imported from CSV."
        ];
      } elseif (count($data) === 2) {
        // 2-column flashcard CSV: term, definition
        $pairs[] = ["term" => trim($data[0]), "def" => trim($data[1])];
      }
    }
    fclose($h);
  }
  if (!empty($pairs) && count($pairs) >= 4) {
    return buildMcqsFromPairs($defaultTopic, $pairs);
  }
  return $rows;
}

function generateFromKeyValueLines(string $topic, string $text): array {
  $pairs = [];
  foreach (preg_split("/\r?\n/", $text) as $line) {
    if (strpos($line, ":") !== false) {
      [$term, $def] = array_map("trim", explode(":", $line, 2));
      if ($term !== "" && $def !== "") $pairs[] = ["term" => $term, "def" => $def];
    }
  }
  return count($pairs) >= 4 ? buildMcqsFromPairs($topic, $pairs) : [];
}

function buildMcqsFromPairs(string $topic, array $pairs): array {
  $out = [];
  $defs = array_column($pairs, "def");
  foreach ($pairs as $idx => $pair) {
    $distractors = array_values(array_filter($defs, fn($d, $i) => $i !== $idx, ARRAY_FILTER_USE_BOTH));
    shuffle($distractors);
    $options = array_slice($distractors, 0, 3);
    $options[] = $pair["def"];
    shuffle($options);
    $out[] = [
      "topic" => $topic,
      "question_type" => "mcq",
      "prompt" => "Which statement best defines or describes: " . $pair["term"] . "?",
      "options" => $options,
      "correct_index" => array_search($pair["def"], $options, true),
      "explanation" => $pair["term"] . " — " . $pair["def"]
    ];
  }
  return $out;
}

function generateWithGemini(string $apiKey, string $topic, int $count, string $sourceText): array {
  $prompt = "Create exactly {$count} multiple-choice questions on topic '{$topic}' based on the material/prompt below. "
          . "Return ONLY valid JSON as an array of objects with keys: "
          . "topic (string), question_type ('mcq' or 'code'), prompt (string), options (array of 4 strings), correct_index (0-3), explanation (string).\n\n"
          . "Material / Prompt:\n" . mb_substr($sourceText, 0, 14000);

  $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . urlencode($apiKey);
  $body = json_encode([
    "contents" => [["parts" => [["text" => $prompt]]]],
    "generationConfig" => ["responseMimeType" => "application/json"]
  ]);

  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30
  ]);
  $resp = curl_exec($ch);
  curl_close($ch);

  $decoded = json_decode($resp ?: "", true);
  $jsonText = $decoded["candidates"][0]["content"]["parts"][0]["text"] ?? "[]";
  $items = json_decode($jsonText, true);
  return is_array($items) ? $items : [];
}