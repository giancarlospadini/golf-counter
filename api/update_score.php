<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../models/Score.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['game_id'], $input['player_id'], $input['hole_number'], $input['strokes'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

$score = new Score();
$score->game_id = $input['game_id'];
$score->player_id = intval($input['player_id']);
$score->hole_number = intval($input['hole_number']);
$score->strokes = intval($input['strokes']);
$score->recorded_by = isset($input['recorded_by']) ? intval($input['recorded_by']) : null;

if ($score->updateStrokes()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>