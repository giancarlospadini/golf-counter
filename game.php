<?php
require_once __DIR__ . '/models/Game.php';
require_once __DIR__ . '/models/Player.php';
require_once __DIR__ . '/config/app.php';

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

$game_url = AppConfig::getFullUrl("join.php?id=" . $game_id);
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($game_url);
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($game['name']); ?> - Golf Counter</title>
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
            padding: 20px;
        }

        .container {
            max-width: 500px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.1);
            padding: 2rem;
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .game-title {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .game-info {
            opacity: 0.8;
            font-size: 1rem;
        }

        .qr-section {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
        }

        .qr-code {
            background: white;
            padding: 15px;
            border-radius: 10px;
            display: inline-block;
            margin-bottom: 1rem;
        }

        .share-text {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 1rem;
        }

        .share-url {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.8rem;
            border-radius: 8px;
            font-size: 0.8rem;
            word-break: break-all;
            margin-bottom: 1rem;
        }

        .players-section {
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.3rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .player-list {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1rem;
        }

        .player-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem;
            margin-bottom: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        .player-item:last-child {
            margin-bottom: 0;
        }

        .player-name {
            font-weight: 500;
        }

        .player-position {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
        }

        .no-players {
            text-align: center;
            padding: 2rem;
            opacity: 0.7;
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
            text-decoration: none;
            display: block;
            text-align: center;
            margin-top: 1rem;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
        }

        .btn.secondary {
            background: rgba(255, 255, 255, 0.2);
        }

        .status-waiting {
            color: #ffc107;
            font-weight: 500;
        }

        .refresh-info {
            text-align: center;
            font-size: 0.8rem;
            opacity: 0.7;
            margin-top: 1rem;
        }
    </style>
    <script>
        function refreshPlayers() {
            location.reload();
        }

        setInterval(refreshPlayers, 5000);
    </script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 class="game-title">⛳ <?php echo htmlspecialchars($game['name']); ?></h1>
            <div class="game-info">
                <span class="status-waiting"><?php echo ucfirst($game['status']); ?></span> •
                <?php echo $game['holes']; ?> buche
            </div>
        </div>

        <div class="qr-section">
            <div class="qr-code">
                <img src="<?php echo $qr_url; ?>" alt="QR Code" width="200" height="200">
            </div>
            <div class="share-text">
                <strong>Condividi questo QR code</strong><br>
                Gli altri giocatori possono scansionarlo per unirsi
            </div>
            <div class="share-url">
                <?php echo $game_url; ?>
            </div>
        </div>

        <div class="players-section">
            <h2 class="section-title">
                👥 Giocatori (<?php echo count($players); ?>)
            </h2>

            <div class="player-list">
                <?php if (empty($players)): ?>
                    <div class="no-players">
                        <p>Nessun giocatore iscritto ancora</p>
                        <p>Condividi il QR code per iniziare!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($players as $player): ?>
                        <div class="player-item">
                            <span class="player-name"><?php echo htmlspecialchars($player['name']); ?></span>
                            <span class="player-position">#<?php echo $player['position']; ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if (count($players) >= 2): ?>
            <a href="scorecard.php?id=<?php echo $game_id; ?>" class="btn">
                🏌️ Inizia Partita
            </a>
        <?php endif; ?>

        <a href="join.php?id=<?php echo $game_id; ?>" class="btn secondary">
            ➕ Unisciti alla Partita
        </a>

        <div class="refresh-info">
            Aggiornamento automatico ogni 5 secondi
        </div>
    </div>
</body>
</html>