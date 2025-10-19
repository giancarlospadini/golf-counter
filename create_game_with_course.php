<?php
require_once __DIR__ . '/models/Game.php';
require_once __DIR__ . '/models/GolfCourse.php';

$course_id = $_GET['course_id'] ?? '';
$course_name = $_GET['course_name'] ?? '';

if (!$course_id) {
    header("Location: select_course.php");
    exit();
}

$course_model = new GolfCourse();
$course = $course_model->getById($course_id);

if (!$course) {
    header("Location: select_course.php");
    exit();
}

$holes = $course_model->getCourseHoles($course_id);
$available_holes = [];

if (!empty($holes)) {
    $max_holes = max(array_column($holes, 'hole_number'));
    if ($max_holes >= 9) $available_holes[] = 9;
    if ($max_holes >= 18) $available_holes[] = 18;
} else {
    $available_holes = [9, 18];
}

$error = '';

if ($_POST) {
    $game_name = trim($_POST['game_name']);
    $holes_count = intval($_POST['holes']);

    if (empty($game_name)) {
        $error = "Il nome della partita è obbligatorio";
    } elseif (!in_array($holes_count, $available_holes)) {
        $error = "Numero di buche non valido per questo campo";
    } else {
        $game = new Game();
        $game->name = htmlspecialchars($game_name);
        $game->holes = $holes_count;
        $game->course_id = $course_id;
        $game->course_name = htmlspecialchars($course['name']);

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
    <title>Crea Partita - Golf Counter</title>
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
            max-width: 500px;
            width: 100%;
            text-align: center;
        }

        .logo {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        h1 {
            font-size: 1.8rem;
            margin-bottom: 2rem;
            font-weight: 300;
        }

        .course-info {
            background: rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            text-align: left;
        }

        .course-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #20c997;
        }

        .course-location {
            opacity: 0.8;
            margin-bottom: 1rem;
        }

        .course-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            font-size: 0.9rem;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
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

        .holes-info {
            font-size: 0.8rem;
            opacity: 0.7;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">⛳</div>
        <h1>Crea Nuova Partita</h1>

        <div class="course-info">
            <div class="course-title"><?php echo htmlspecialchars($course['name']); ?></div>
            <div class="course-location">
                <?php
                $location = array_filter([$course['city'], $course['state'], $course['country']]);
                echo htmlspecialchars(implode(', ', $location));
                ?>
            </div>

            <div class="course-details">
                <?php if ($course['phone']): ?>
                    <div class="detail-item">
                        <span>📞</span>
                        <span><?php echo htmlspecialchars($course['phone']); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($holes)): ?>
                    <div class="detail-item">
                        <span>🏌️</span>
                        <span><?php echo count($holes); ?> buche</span>
                    </div>
                <?php endif; ?>

                <?php if ($course['website']): ?>
                    <div class="detail-item">
                        <span>🌐</span>
                        <a href="<?php echo htmlspecialchars($course['website']); ?>" target="_blank"
                           style="color: #20c997; text-decoration: none;">Sito Web</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="game_name">Nome Partita:</label>
                <input type="text" id="game_name" name="game_name" required
                       placeholder="Es. Partita del Sabato" value="<?php echo isset($_POST['game_name']) ? htmlspecialchars($_POST['game_name']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="holes">Numero di Buche:</label>
                <select id="holes" name="holes" required>
                    <option value="">Seleziona...</option>
                    <?php foreach ($available_holes as $hole_count): ?>
                        <option value="<?php echo $hole_count; ?>"
                                <?php echo (isset($_POST['holes']) && $_POST['holes'] == $hole_count) ? 'selected' : ''; ?>>
                            <?php echo $hole_count; ?> Buche
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($holes)): ?>
                    <div class="holes-info">
                        Campo con dati dettagliati per ogni buca (par, distanze)
                    </div>
                <?php else: ?>
                    <div class="holes-info">
                        Campo senza dati dettagliati - verranno usati valori standard
                    </div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn">🏌️ Crea Partita</button>
        </form>

        <a href="select_course.php" class="btn secondary">
            ← Cambia Campo
        </a>
    </div>
</body>
</html>