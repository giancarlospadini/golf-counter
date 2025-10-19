<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../models/Score.php';
require_once __DIR__ . '/../models/Player.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$game_id = $_GET['game_id'] ?? '';
$hole_number = $_GET['hole_number'] ?? 0;

if (!$game_id || !$hole_number) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

$score_model = new Score();
$player_model = new Player();

// Ottieni tutti i giocatori
$players = $player_model->getByGameId($game_id);

// Ottieni i punteggi per la buca corrente
$scores = [];
foreach ($players as $player) {
    $player_score = $score_model->getPlayerScore($game_id, $player['id'], $hole_number);
    $scores[] = [
        'player_id' => $player['id'],
        'strokes' => $player_score ? intval($player_score['strokes']) : 0,
        'is_completed' => $player_score ? intval($player_score['is_completed']) : 0
    ];
}

// Ottieni i totali
$scorecard = $score_model->getScorecard($game_id);

echo json_encode([
    'success' => true,
    'scores' => $scores,
    'totals' => $scorecard
]);
?>
