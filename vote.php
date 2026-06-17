<?php
$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}
$votesFile = "$dataDir/votes.json";
$votersFile = "$dataDir/voters.json";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);
if (!is_array($data) || empty($data['account']) || empty($data['candidateId'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request payload']);
    exit;
}

$account = trim(strtolower($data['account']));
$candidateId = (int) $data['candidateId'];
if ($account === '' || $candidateId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid account or candidate ID']);
    exit;
}

$votes = [];
$voters = [];
if (file_exists($votesFile)) {
    $votes = json_decode(file_get_contents($votesFile), true);
}
if (file_exists($votersFile)) {
    $voters = json_decode(file_get_contents($votersFile), true);
}

if (!is_array($votes)) {
    $votes = [];
}
if (!is_array($voters)) {
    $voters = [];
}

if (isset($voters[$account])) {
    $existingCandidate = (int) $voters[$account];
    echo json_encode([
        'success' => false,
        'message' => 'This account has already voted.',
        'alreadyVoted' => true,
        'candidateId' => $existingCandidate,
        'voters' => $voters
    ]);
    exit;
}

if (!isset($votes[$candidateId])) {
    $votes[$candidateId] = 0;
}
$votes[$candidateId] += 1;
$voters[$account] = $candidateId;

file_put_contents($votesFile, json_encode($votes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT), LOCK_EX);
file_put_contents($votersFile, json_encode($voters, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT), LOCK_EX);

$candidates = [
    ['id' => 1, 'name' => 'ROAN GAPAY', 'title' => 'LIBNOS TI PUROK 1', 'photo' => 'photos/11.png'],
    ['id' => 2, 'name' => 'MARIE JOY DORUELO', 'title' => 'LIBNOS TI PUROK 2', 'photo' => 'photos/12.png'],
    ['id' => 3, 'name' => 'ARMIELLA AHAMAD', 'title' => 'LIBNOS TI PUROK 3', 'photo' => 'photos/13.png'],
    ['id' => 4, 'name' => 'ELIZA JOY UY', 'title' => 'LIBNOS TI PUROK 4', 'photo' => 'photos/14.png'],
    ['id' => 5, 'name' => 'MILA MAE NEPUMOCENO', 'title' => 'LIBNOS TI PUROK 5', 'photo' => 'photos/15.png'],
    ['id' => 6, 'name' => 'SHANIA BAUTISTA', 'title' => 'LIBNOS TI PUROK 6', 'photo' => 'photos/16.png'],
    ['id' => 7, 'name' => 'ROXAN ASUERO', 'title' => 'LIBNOS TI PUROK 7', 'photo' => 'photos/17.png'],
];
foreach ($candidates as &$candidate) {
    $candidate['votes'] = $votes[$candidate['id']] ?? 0;
}
unset($candidate);

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'Vote recorded.',
    'candidates' => $candidates,
    'voters' => $voters,
]);
