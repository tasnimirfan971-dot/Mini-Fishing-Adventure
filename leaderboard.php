<?php
// Mini Fishing Adventure - simple shared leaderboard (saves to scores.json)
header('Content-Type: application/json');
header('Cache-Control: no-store');
$file = __DIR__ . '/scores.json';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true);
    $name = trim(preg_replace('/[^\p{L}\p{N} _-]/u', '', $in['name'] ?? ''));
    $name = mb_substr($name, 0, 12);
    $score = (int)($in['score'] ?? 0);
    $caught = (int)($in['caught'] ?? 0);
    if ($name === '' || $score < 0 || $score > 1000000) {
        http_response_code(400);
        echo '{"error":"bad data"}';
        exit;
    }
    $fp = fopen($file, 'c+');
    flock($fp, LOCK_EX);
    $data = json_decode(stream_get_contents($fp), true);
    if (!is_array($data)) $data = [];
    if (!isset($data[$name]) || $score > $data[$name]['score']) {
        $data[$name] = ['score' => $score, 'caught' => $caught];
    }
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data));
    flock($fp, LOCK_UN);
    fclose($fp);
    echo '{"ok":true}';
    exit;
}

$data = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
if (!is_array($data)) $data = [];
$list = [];
foreach ($data as $n => $d) {
    $list[] = ['name' => (string)$n, 'score' => $d['score'], 'caught' => $d['caught']];
}
usort($list, fn($a, $b) => $b['score'] <=> $a['score']);
echo json_encode(array_slice($list, 0, 10));
