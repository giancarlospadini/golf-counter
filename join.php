<?php
require_once __DIR__ . '/models/Game.php';
require_once __DIR__ . '/models/Player.php';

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

$error = '';
$success = '';

if ($_POST) {
    $player_name = trim($_POST['player_name']);

    if (empty($player_name)) {
        $error = "Il nome del giocatore è obbligatorio";
    } else {
        $player_model = new Player();
        $player_model->game_id = $game_id;
        $player_model->name = htmlspecialchars($player_name);

        if ($player_id = $player_model->joinGame()) {
            // Salva il player_id nella sessione
            session_start();
            $_SESSION['player_id_' . $game_id] = $player_id;

            $success = "Iscrizione completata! Sei il giocatore #" . $player_model->position;

            if ($game['status'] === 'waiting') {
                $game_model->updateStatus($game_id, 'active');
            }
        } else {
            $error = "Errore durante l'iscrizione";
        }
    }
}

$player_model = new Player();
$players = $player_model->getByGameId($game_id);
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unisciti a <?php echo htmlspecialchars($game['name']); ?> - Golf Counter</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: rgba(255, 255, 255, 0.1);
            padding: 2rem;
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 100%;
            text-align: center;
        }

        .logo {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        h1 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
            font-weight: 300;
        }

        .game-info {
            opacity: 0.8;
            margin-bottom: 2rem;
            font-size: 0.9rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        input {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.9);
            color: #333;
            font-size: 1rem;
            outline: none;
            transition: all 0.3s ease;
        }

        input:focus {
            background: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .btn {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
        }

        .btn.secondary {
            background: rgba(255, 255, 255, 0.2);
            margin-top: 0.5rem;
        }

        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .alert-error {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.3);
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            border: 1px solid rgba(40, 167, 69, 0.3);
        }

        .players-preview {
            margin-top: 1.5rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            text-align: left;
        }

        .players-title {
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            opacity: 0.8;
        }

        .player-item {
            display: flex;
            justify-content: space-between;
            padding: 0.3rem 0;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">⛳</div>
        <h1>Unisciti alla Partita</h1>
        <div class="game-info">
            <strong><?php echo htmlspecialchars($game['name']); ?></strong><br>
            <?php echo $game['holes']; ?> buche • <?php echo count($players); ?> giocatori
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (!$success): ?>
            <form method="POST">
                <div class="form-group">
                    <label for="player_name">Il tuo nome:</label>
                    <input type="text" id="player_name" name="player_name" required
                           placeholder="Es. Mario Rossi" maxlength="50">
                </div>

                <button type="submit" class="btn">🏌️ Unisciti alla Partita</button>
            </form>
        <?php endif; ?>

        <?php if ($success): ?>
            <a href="scorecard.php?id=<?php echo $game_id; ?>" class="btn">
                📊 Vai al Punteggio
            </a>
        <?php endif; ?>

        <a href="game.php?id=<?php echo $game_id; ?>" class="btn secondary">
            👀 Visualizza Partita
        </a>

        <?php if (!empty($players)): ?>
            <div class="players-preview">
                <div class="players-title">Giocatori iscritti:</div>
                <?php foreach ($players as $player): ?>
                    <div class="player-item">
                        <span><?php echo htmlspecialchars($player['name']); ?></span>
                        <span>#<?php echo $player['position']; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>