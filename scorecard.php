<?php
session_start();
require_once __DIR__ . '/models/Game.php';
require_once __DIR__ . '/models/Player.php';
require_once __DIR__ . '/models/Score.php';
require_once __DIR__ . '/models/GolfCourse.php';

$game_id = $_GET['id'] ?? '';
if (!$game_id) {
    header("Location: index.php");
    exit();
}

$game_model = new Game();
$game = $game_model->getById($game_id);

if (!$game) {
    header("Location: index.php");
    exit();
}

$player_model = new Player();
$players = $player_model->getByGameId($game_id);

$score_model = new Score();
$scorecard = $score_model->getScorecard($game_id);

$current_hole = $_GET['hole'] ?? 1;
$current_hole = max(1, min($current_hole, $game['holes']));

// Controlla se tutti hanno completato la buca corrente
$all_completed = true;
foreach ($players as $player) {
    $player_score = $score_model->getPlayerScore($game_id, $player['id'], $current_hole);
    if (!$player_score || !$player_score['is_completed']) {
        $all_completed = false;
        break;
    }
}

$my_player_id = $_SESSION['player_id_' . $game_id] ?? null;
$my_player = null;
if ($my_player_id) {
    $my_player = $player_model->getById($my_player_id);
}

// Carica dati del campo se disponibili
$course = null;
$current_hole_data = null;
if ($game['course_id']) {
    $course_model = new GolfCourse();
    $course = $course_model->getById($game['course_id']);
    $holes_data = $course_model->getCourseHoles($game['course_id']);

    foreach ($holes_data as $hole_data) {
        if ($hole_data['hole_number'] == $current_hole) {
            $current_hole_data = $hole_data;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buca <?php echo $current_hole; ?> - <?php echo htmlspecialchars($game['name']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #2c5530, #4a7c59);
            color: white;
            min-height: 100vh;
            padding: 10px;
        }

        .container {
            max-width: 500px;
            margin: 0 auto;
        }

        .header {
            background: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1rem;
            text-align: center;
        }

        .game-title {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
        }

        .hole-info {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .navigation {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .nav-btn {
            flex: 1;
            padding: 0.8rem;
            border: none;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .nav-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .nav-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .players-grid {
            display: grid;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .player-card {
            background: rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .player-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .player-name {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .player-stats {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.3rem;
        }

        .player-total {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.9rem;
        }

        .hole-vs-par {
            font-size: 0.8rem;
            padding: 0.2rem 0.6rem;
            border-radius: 10px;
            background: rgba(40, 167, 69, 0.3);
            color: white;
        }

        .score-input-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .score-display {
            font-size: 2rem;
            font-weight: bold;
            min-width: 3rem;
            text-align: center;
        }

        .score-controls {
            display: flex;
            gap: 0.5rem;
            flex: 1;
        }

        .score-btn {
            flex: 1;
            padding: 1rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .score-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .score-btn.minus {
            background: linear-gradient(45deg, #dc3545, #c82333);
        }

        .score-btn.minus:hover {
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .complete-btn {
            width: 100%;
            padding: 0.8rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(45deg, #007bff, #0056b3);
            color: white;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }

        .complete-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
        }

        .complete-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .recorder-info {
            font-size: 0.8rem;
            opacity: 0.7;
            margin-top: 0.5rem;
        }

        .completed-indicator {
            background: rgba(40, 167, 69, 0.3);
            border: 1px solid rgba(40, 167, 69, 0.5);
            border-radius: 10px;
            padding: 0.8rem;
            margin-top: 1rem;
            text-align: center;
            font-size: 0.9rem;
        }

        .summary-btn {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            display: block;
            margin-bottom: 1rem;
        }

        .alert {
            background: rgba(255, 193, 7, 0.2);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .sync-indicator {
            position: fixed;
            top: 10px;
            right: 10px;
            background: rgba(40, 167, 69, 0.9);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 1000;
        }

        .sync-indicator.show {
            opacity: 1;
        }

        .next-hole-btn {
            width: 100%;
            padding: 1.5rem;
            border: none;
            border-radius: 15px;
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            font-size: 1.3rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            display: block;
            margin: 1rem 0;
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
            animation: pulse 2s ease-in-out infinite;
        }

        .next-hole-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.5);
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.02);
            }
        }

        .finish-game-btn {
            background: linear-gradient(45deg, #ffc107, #ff9800);
            animation: none;
        }

        .finish-game-btn:hover {
            box-shadow: 0 8px 25px rgba(255, 193, 7, 0.5);
        }
    </style>
</head>
<body>
    <div class="sync-indicator" id="syncIndicator">🔄 Aggiornamento...</div>
    <div class="container">
        <div class="header">
            <h1 class="game-title">⛳ <?php echo htmlspecialchars($game['name']); ?></h1>
            <?php if ($game['course_name']): ?>
                <div style="font-size: 0.9rem; opacity: 0.7; margin-bottom: 0.5rem;">
                    <?php echo htmlspecialchars($game['course_name']); ?>
                </div>
            <?php endif; ?>
            <div class="hole-info">
                Buca <?php echo $current_hole; ?> di <?php echo $game['holes']; ?>
                <?php if ($current_hole_data): ?>
                    <div style="font-size: 0.8rem; opacity: 0.8; margin-top: 0.5rem;">
                        Par <?php echo $current_hole_data['par']; ?>
                        <?php if ($current_hole_data['yards']): ?>
                            • <?php echo $current_hole_data['yards']; ?> yard
                        <?php elseif ($current_hole_data['meters']): ?>
                            • <?php echo $current_hole_data['meters']; ?> metri
                        <?php endif; ?>
                        <?php if ($current_hole_data['handicap_index']): ?>
                            • HCP <?php echo $current_hole_data['handicap_index']; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="navigation">
            <?php if ($current_hole > 1): ?>
                <a href="scorecard.php?id=<?php echo $game_id; ?>&hole=<?php echo $current_hole - 1; ?>" class="nav-btn">
                    ⬅️ Buca <?php echo $current_hole - 1; ?>
                </a>
            <?php endif; ?>

            <?php if ($current_hole < $game['holes']): ?>
                <a href="scorecard.php?id=<?php echo $game_id; ?>&hole=<?php echo $current_hole + 1; ?>" class="nav-btn">
                    Buca <?php echo $current_hole + 1; ?> ➡️
                </a>
            <?php endif; ?>
        </div>

        <a href="summary.php?id=<?php echo $game_id; ?>" class="summary-btn">
            📊 Visualizza Classifica Completa
        </a>

        <?php if (empty($players)): ?>
            <div class="alert">
                Nessun giocatore iscritto alla partita.
                <a href="join.php?id=<?php echo $game_id; ?>">Unisciti ora!</a>
            </div>
        <?php else: ?>
            <?php if (!$my_player): ?>
                <div class="alert">
                    Non sei registrato in questa partita.
                    <a href="join.php?id=<?php echo $game_id; ?>" style="color: white; text-decoration: underline;">Unisciti ora!</a>
                </div>
            <?php endif; ?>
            <div class="players-grid">
                <?php foreach ($players as $player):
                    $current_score = $score_model->getPlayerScore($game_id, $player['id'], $current_hole);
                    $recorder = $player_model->getScoreRecorder($game_id, $player['position']);
                    $is_my_turn = $my_player && $recorder && $recorder['id'] == $my_player['id'];
                    $player_scorecard = array_filter($scorecard, function($s) use ($player) {
                        return $s['id'] == $player['id'];
                    });
                    $player_total = !empty($player_scorecard) ? reset($player_scorecard)['total_strokes'] : 0;
                ?>
                    <div class="player-card">
                        <div class="player-header">
                            <span class="player-name"><?php echo htmlspecialchars($player['name']); ?></span>
                            <div class="player-stats">
                                <span class="player-total" data-player-total="<?php echo $player['id']; ?>">Tot: <?php echo $player_total; ?></span>
                                <?php if ($current_hole_data && $current_score): ?>
                                    <span class="hole-vs-par">
                                        <?php
                                        $vs_par = $current_score['strokes'] - $current_hole_data['par'];
                                        if ($vs_par == 0) {
                                            echo "Par";
                                        } elseif ($vs_par == -1) {
                                            echo "Birdie 🐦";
                                        } elseif ($vs_par == -2) {
                                            echo "Eagle 🦅";
                                        } elseif ($vs_par == 1) {
                                            echo "Bogey +1";
                                        } elseif ($vs_par >= 2) {
                                            echo "+" . $vs_par;
                                        }
                                        ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="score-input-section">
                            <div class="score-display" id="score_<?php echo $player['id']; ?>">
                                <?php echo $current_score ? $current_score['strokes'] : 0; ?>
                            </div>

                            <?php if ($is_my_turn && (!$current_score || !$current_score['is_completed'])): ?>
                                <div class="score-controls">
                                    <button class="score-btn minus" onclick="updateScore(<?php echo $player['id']; ?>, -1)">-</button>
                                    <button class="score-btn" onclick="updateScore(<?php echo $player['id']; ?>, 1)">+</button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($is_my_turn): ?>
                            <div class="recorder-info">È il tuo turno di segnare</div>
                            <?php if (!$current_score || !$current_score['is_completed']): ?>
                                <button class="complete-btn" onclick="completeHole(<?php echo $player['id']; ?>)">
                                    ✅ Completa Buca
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="recorder-info">
                                Punteggio segnato da: <?php echo $recorder ? htmlspecialchars($recorder['name']) : 'Nessuno'; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($current_score && $current_score['is_completed']): ?>
                            <div class="completed-indicator">
                                ✅ Buca completata
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($all_completed && !empty($players)): ?>
                <?php if ($current_hole < $game['holes']): ?>
                    <a href="scorecard.php?id=<?php echo $game_id; ?>&hole=<?php echo $current_hole + 1; ?>" class="next-hole-btn">
                        🏌️ Prossima Buca (<?php echo $current_hole + 1; ?>/<?php echo $game['holes']; ?>)
                    </a>
                <?php else: ?>
                    <a href="summary.php?id=<?php echo $game_id; ?>" class="next-hole-btn finish-game-btn">
                        🏆 Visualizza Risultati Finali
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
        // Auto-refresh dei punteggi ogni 6 secondi
        let autoRefreshInterval;
        const pageAllCompleted = <?php echo $all_completed && !empty($players) ? 'true' : 'false'; ?>;

        function refreshScores() {
            const indicator = document.getElementById('syncIndicator');

            // Mostra indicatore
            if (indicator) indicator.classList.add('show');

            fetch('api/get_scores.php?game_id=<?php echo $game_id; ?>&hole_number=<?php echo $current_hole; ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Aggiorna i punteggi visualizzati
                        data.scores.forEach(score => {
                            const scoreElement = document.getElementById('score_' + score.player_id);
                            if (scoreElement) {
                                const oldValue = parseInt(scoreElement.textContent);
                                if (oldValue !== score.strokes) {
                                    // Animazione se il valore è cambiato
                                    scoreElement.style.transition = 'transform 0.3s ease';
                                    scoreElement.style.transform = 'scale(1.2)';
                                    setTimeout(() => {
                                        scoreElement.style.transform = 'scale(1)';
                                    }, 300);
                                }
                                scoreElement.textContent = score.strokes;
                            }
                        });

                        // Aggiorna i totali
                        data.totals.forEach(playerTotal => {
                            const totalElement = document.querySelector(`[data-player-total="${playerTotal.id}"]`);
                            if (totalElement) {
                                totalElement.textContent = 'Tot: ' + playerTotal.total_strokes;
                            }
                        });

                        // Controlla se tutti hanno completato
                        const allCompleted = data.scores.every(s => s.is_completed === 1);

                        // Ricarica SOLO se non eravamo già in stato "tutti completati"
                        if (allCompleted && !pageAllCompleted) {
                            // Ricarica la pagina per mostrare il pulsante "Prossima Buca"
                            setTimeout(() => location.reload(), 1000);
                        } else if (!allCompleted) {
                            // Se qualcuno ha completato (ma non tutti), ricarica per aggiornare UI
                            const anyCompleted = data.scores.some(s => s.is_completed === 1);
                            if (anyCompleted) {
                                const myPlayerId = <?php echo $my_player ? $my_player['id'] : 'null'; ?>;
                                const othersCompleted = data.scores.some(s => s.is_completed === 1 && s.player_id !== myPlayerId);
                                if (othersCompleted) {
                                    setTimeout(() => location.reload(), 1000);
                                }
                            }
                        }
                    }

                    // Nascondi indicatore dopo 500ms
                    setTimeout(() => {
                        if (indicator) indicator.classList.remove('show');
                    }, 500);
                })
                .catch(error => {
                    console.error('Errore refresh scores:', error);
                    if (indicator) indicator.classList.remove('show');
                });
        }

        function updateScore(playerId, change) {
            const scoreElement = document.getElementById('score_' + playerId);
            const currentScore = parseInt(scoreElement.textContent);
            const newScore = Math.max(0, currentScore + change);

            fetch('api/update_score.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    game_id: '<?php echo $game_id; ?>',
                    player_id: playerId,
                    hole_number: <?php echo $current_hole; ?>,
                    strokes: newScore,
                    recorded_by: <?php echo $my_player ? $my_player['id'] : 'null'; ?>
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    scoreElement.textContent = newScore;
                    // Refresh immediato per sincronizzare con altri dispositivi
                    refreshScores();
                }
            });
        }

        function completeHole(playerId) {
            fetch('api/complete_hole.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    game_id: '<?php echo $game_id; ?>',
                    player_id: playerId,
                    hole_number: <?php echo $current_hole; ?>
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        // Avvia auto-refresh quando la pagina è caricata
        document.addEventListener('DOMContentLoaded', function() {
            // Prima refresh immediato
            refreshScores();

            // Poi ogni 6 secondi
            autoRefreshInterval = setInterval(refreshScores, 6000);
        });

        // Ferma il polling quando l'utente lascia la pagina
        window.addEventListener('beforeunload', function() {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
            }
        });
    </script>
</body>
</html>