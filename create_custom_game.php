<?php
require_once __DIR__ . '/models/Game.php';

$error = '';

if ($_POST) {
    $game_name = trim($_POST['game_name']);
    $holes_count = intval($_POST['holes']);

    if (empty($game_name)) {
        $error = "Il nome della partita è obbligatorio";
    } elseif (!in_array($holes_count, [9, 18])) {
        $error = "Numero di buche non valido";
    } else {
        $game = new Game();
        $game->name = htmlspecialchars($game_name);
        $game->holes = $holes_count;
        $game->course_id = null;
        $game->course_name = null;

        if ($game_id = $game->create()) {
            header("Location: game.php?id=" . $game_id);
            exit();
        } else {
            $error = "Errore nella creazione della partita";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partita Personalizzata - Golf Counter</title>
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
            margin-bottom: 1rem;
            font-weight: 300;
        }

        .description {
            opacity: 0.8;
            margin-bottom: 2rem;
            line-height: 1.5;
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

        input, select {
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

        input:focus, select:focus {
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

        .info-box {
            background: rgba(23, 162, 184, 0.2);
            border: 1px solid rgba(23, 162, 184, 0.3);
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            text-align: left;
        }

        .info-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">⚙️</div>
        <h1>Partita Personalizzata</h1>
        <div class="description">
            Crea una partita senza campo specifico.<br>
            Perfetto per campi non presenti nel database.
        </div>

        <div class="info-box">
            <div class="info-title">ℹ️ Modalità Personalizzata</div>
            <ul style="margin-left: 1rem; line-height: 1.4;">
                <li>Senza dati specifici del campo</li>
                <li>Par standard per ogni buca</li>
                <li>Focus sul conteggio colpi</li>
                <li>Ideale per training o campi non catalogati</li>
            </ul>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="game_name">Nome Partita:</label>
                <input type="text" id="game_name" name="game_name" required
                       placeholder="Es. Training al Campo Locale" value="<?php echo isset($_POST['game_name']) ? htmlspecialchars($_POST['game_name']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="holes">Numero di Buche:</label>
                <select id="holes" name="holes" required>
                    <option value="">Seleziona...</option>
                    <option value="9" <?php echo (isset($_POST['holes']) && $_POST['holes'] == '9') ? 'selected' : ''; ?>>9 Buche</option>
                    <option value="18" <?php echo (isset($_POST['holes']) && $_POST['holes'] == '18') ? 'selected' : ''; ?>>18 Buche</option>
                </select>
            </div>

            <button type="submit" class="btn">🏌️ Crea Partita Personalizzata</button>
        </form>

        <a href="select_course.php" class="btn secondary">
            ← Torna alla Selezione Campo
        </a>
    </div>
</body>
</html>