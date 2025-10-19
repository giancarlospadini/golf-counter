<?php
require_once __DIR__ . '/models/Game.php';
require_once __DIR__ . '/models/Player.php';
require_once __DIR__ . '/models/Score.php';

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
$all_scores = $score_model->getByGameId($game_id);

$holes_data = [];
for ($hole = 1; $hole <= $game['holes']; $hole++) {
    $holes_data[$hole] = [];
    foreach ($players as $player) {
        $player_hole_score = array_filter($all_scores, function($s) use ($player, $hole) {
            return $s['player_id'] == $player['id'] && $s['hole_number'] == $hole;
        });
        $holes_data[$hole][$player['id']] = !empty($player_hole_score) ? reset($player_hole_score) : null;
    }
}

usort($scorecard, function($a, $b) {
    return $a['total_strokes'] - $b['total_strokes'];
});
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classifica - <?php echo htmlspecialchars($game['name']); ?></title>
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
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            background: rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1rem;
            text-align: center;
        }

        .game-title {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .game-info {
            opacity: 0.8;
        }

        .leaderboard {
            background: rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1rem;
        }

        .section-title {
            font-size: 1.3rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .leader-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            margin-bottom: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            border-left: 4px solid;
        }

        .leader-item:nth-child(2) { border-left-color: #ffd700; }
        .leader-item:nth-child(3) { border-left-color: #c0c0c0; }
        .leader-item:nth-child(4) { border-left-color: #cd7f32; }
        .leader-item:nth-child(n+5) { border-left-color: rgba(255, 255, 255, 0.3); }

        .leader-position {
            font-size: 1.5rem;
            font-weight: bold;
            width: 3rem;
        }

        .leader-name {
            flex: 1;
            font-size: 1.1rem;
            font-weight: 500;
        }

        .leader-score {
            font-size: 1.3rem;
            font-weight: bold;
        }

        .leader-holes {
            font-size: 0.8rem;
            opacity: 0.7;
            margin-left: 1rem;
        }

        .scorecard-table {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1rem;
            overflow-x: auto;
        }

        .table-header {
            padding: 1rem;
            font-size: 1.2rem;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        th, td {
            padding: 0.8rem 0.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        th {
            background: rgba(255, 255, 255, 0.1);
            font-weight: 600;
            position: sticky;
            top: 0;
        }

        .player-name-col {
            text-align: left;
            font-weight: 500;
            min-width: 120px;
            max-width: 120px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .hole-col {
            min-width: 40px;
            font-weight: 500;
        }

        .total-col {
            background: rgba(255, 255, 255, 0.1);
            font-weight: bold;
            font-size: 1rem;
        }

        .score-completed {
            background: rgba(40, 167, 69, 0.2);
        }

        .score-incomplete {
            background: rgba(255, 193, 7, 0.2);
        }

        .nav-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .btn {
            flex: 1;
            padding: 1rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
        }

        .btn.secondary {
            background: rgba(255, 255, 255, 0.2);
        }

        .refresh-info {
            text-align: center;
            font-size: 0.8rem;
            opacity: 0.7;
            margin-top: 1rem;
        }

        @media (max-width: 600px) {
            table {
                font-size: 0.8rem;
            }

            th, td {
                padding: 0.5rem 0.3rem;
            }

            .player-name-col {
                min-width: 80px;
                max-width: 80px;
            }
        }
    </style>
    <script>
        function refreshScores() {
            location.reload();
        }

        setInterval(refreshScores, 10000);
    </script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 class="game-title">🏆 Classifica</h1>
            <div class="game-info">
                <strong><?php echo htmlspecialchars($game['name']); ?></strong><br>
                <?php echo $game['holes']; ?> buche • <?php echo count($players); ?> giocatori
            </div>
        </div>

        <div class="nav-buttons">
            <a href="scorecard.php?id=<?php echo $game_id; ?>" class="btn">
                🏌️ Torna al Punteggio
            </a>
            <a href="game.php?id=<?php echo $game_id; ?>" class="btn secondary">
                👀 Info Partita
            </a>
        </div>

        <?php if (!empty($scorecard)): ?>
            <div class="leaderboard">
                <h2 class="section-title">🏆 Classifica Generale</h2>
                <?php foreach ($scorecard as $index => $player): ?>
                    <div class="leader-item">
                        <div class="leader-position"><?php echo $index + 1; ?>°</div>
                        <div class="leader-name"><?php echo htmlspecialchars($player['name']); ?></div>
                        <div class="leader-score"><?php echo $player['total_strokes']; ?></div>
                        <div class="leader-holes"><?php echo $player['completed_holes']; ?>/<?php echo $game['holes']; ?> buche</div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="scorecard-table">
                <div class="table-header">📊 Punteggi Dettagliati</div>
                <table>
                    <thead>
                        <tr>
                            <th class="player-name-col">Giocatore</th>
                            <?php for ($hole = 1; $hole <= $game['holes']; $hole++): ?>
                                <th class="hole-col"><?php echo $hole; ?></th>
                            <?php endfor; ?>
                            <th class="total-col">Tot</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($scorecard as $player): ?>
                            <tr>
                                <td class="player-name-col"><?php echo htmlspecialchars($player['name']); ?></td>
                                <?php for ($hole = 1; $hole <= $game['holes']; $hole++): ?>
                                    <?php
                                    $hole_score = $holes_data[$hole][$player['id']] ?? null;
                                    $score_value = $hole_score ? $hole_score['strokes'] : '-';
                                    $is_completed = $hole_score && $hole_score['is_completed'];
                                    $cell_class = $hole_score ? ($is_completed ? 'score-completed' : 'score-incomplete') : '';
                                    ?>
                                    <td class="hole-col <?php echo $cell_class; ?>">
                                        <?php echo $score_value; ?>
                                        <?php if ($hole_score && !$is_completed): ?>
                                            <span style="font-size: 0.7rem; opacity: 0.7;">*</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endfor; ?>
                                <td class="total-col"><?php echo $player['total_strokes']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="padding: 1rem; font-size: 0.8rem; opacity: 0.7; text-align: center;">
                    * = Buca non ancora completata
                </div>
            </div>
        <?php else: ?>
            <div class="leaderboard">
                <div style="text-align: center; padding: 2rem; opacity: 0.7;">
                    <p>Nessun punteggio disponibile ancora</p>
                    <p>I giocatori devono iniziare a segnare i colpi</p>
                </div>
            </div>
        <?php endif; ?>

        <div class="refresh-info">
            Aggiornamento automatico ogni 10 secondi
        </div>
    </div>
</body>
</html>