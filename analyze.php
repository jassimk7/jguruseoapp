<?php
// File: public/api/analyze.php
// Very small JSON API example — requires API key in header: X-API-Key: <api_key>

require __DIR__ . '/../_init.php';
header('Content-Type: application/json; charset=utf-8');

$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? null;
if (!$apiKey) {
    http_response_code(401); echo json_encode(['error'=>'Missing API key']); exit;
}
$stmt = $pdo->prepare('SELECT id FROM users WHERE api_key = ?');
$stmt->execute([$apiKey]);
$userRow = $stmt->fetch();
if (!$userRow) { http_response_code(403); echo json_encode(['error'=>'Invalid API key']); exit; }

$payload = json_decode(file_get_contents('php://input'), true);
if (!$payload || empty($payload['text']) && empty($payload['url'])) {
    http_response_code(400); echo json_encode(['error'=>'Provide text or url']); exit;
}

$text = '';
if (!empty($payload['url'])) {
    $html = SeoAnalyzer::fetchUrl($payload['url']);
    if (!$html) { http_response_code(422); echo json_encode(['error'=>'Failed to fetch url']); exit; }
    $text = SeoAnalyzer::htmlToText($html);
} else {
    $text = $payload['text'];
}

$result = SeoAnalyzer::analyze($text, $payload['keyword'] ?? null);

// Note: Not persisting here — in prod you should persist with a project association.
echo json_encode(['ok'=>true,'result'=>$result], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
