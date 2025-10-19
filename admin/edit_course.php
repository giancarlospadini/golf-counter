<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/GolfCourse.php';

$database = new Database();
$conn = $database->getConnection();
$course_model = new GolfCourse();

$message = '';
$error = '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: index.php?error=ID campo non valido');
    exit;
}

// Carica i dati del campo
$course = $course_model->getById($id);

if (!$course) {
    header('Location: index.php?error=Campo non trovato');
    exit;
}

// Carica le buche
$holes = $course_model->getCourseHoles($id);

// Gestisci il salvataggio
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_data = [
        'id' => $id,
        'name' => $_POST['name'],
        'country' => $_POST['country'],
        'state' => $_POST['state'],
        'city' => $_POST['city'],
        'address' => $_POST['address'],
        'latitude' => !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null,
        'longitude' => !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null,
        'phone' => $_POST['phone'],
        'website' => $_POST['website'],
        'email' => $_POST['email'] ?? null
    ];

    try {
        $course_id = $course_model->saveCourse($course_data);

        if ($course_id) {
            // Aggiorna le buche
            $holes_count = count($holes);
            $updated_holes = [];

            for ($i = 0; $i < $holes_count; $i++) {
                $hole_number = $i + 1;
                $updated_holes[] = [
                    'hole_number' => $hole_number,
                    'par' => isset($_POST["par_$hole_number"]) ? (int)$_POST["par_$hole_number"] : 4,
                    'yards' => isset($_POST["yards_$hole_number"]) ? (int)$_POST["yards_$hole_number"] : 350,
                    'handicap' => $hole_number
                ];
            }

            $course_model->saveHoles($course_id, $updated_holes);

            header('Location: index.php?message=Campo aggiornato con successo');
            exit;
        } else {
            $error = "Errore durante l'aggiornamento del campo.";
        }
    } catch (Exception $e) {
        $error = "Errore: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica Campo - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2c5530; margin-bottom: 10px; }
        .course-id { color: #666; font-size: 14px; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; color: #333; }
        input[type="text"], input[type="number"], input[type="email"], select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        textarea { min-height: 80px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .btn { padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; text-decoration: none; display: inline-block; margin-right: 10px; }
        .btn-primary { background: #2c5530; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn:hover { opacity: 0.9; }
        .message { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .section { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .section h2 { font-size: 18px; margin-bottom: 15px; color: #2c5530; }
        .holes-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px; }
        .hole-card { background: white; padding: 15px; border-radius: 5px; border: 1px solid #ddd; }
        .hole-card h3 { font-size: 14px; margin-bottom: 10px; color: #2c5530; }
        .hole-card label { font-size: 12px; margin-top: 8px; }
        .hole-card input { margin-top: 3px; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>✏️ Modifica Campo da Golf</h1>
        <div class="course-id">ID: <?php echo $course['id']; ?> | Creato: <?php echo $course['created_at']; ?></div>

        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="section">
                <h2>📋 Informazioni Generali</h2>

                <div class="form-group">
                    <label for="name">Nome Campo *</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($course['name']); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="city">Città *</label>
                        <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($course['city']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="state">Regione *</label>
                        <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($course['state']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="address">Indirizzo</label>
                    <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($course['address']); ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="country">Paese</label>
                        <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($course['country']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($course['email'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <div class="section">
                <h2>📍 Posizione e Contatti</h2>

                <div class="form-row">
                    <div class="form-group">
                        <label for="latitude">Latitudine</label>
                        <input type="number" step="0.000001" id="latitude" name="latitude" value="<?php echo $course['latitude']; ?>">
                    </div>
                    <div class="form-group">
                        <label for="longitude">Longitudine</label>
                        <input type="number" step="0.000001" id="longitude" name="longitude" value="<?php echo $course['longitude']; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Telefono</label>
                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($course['phone']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="website">Website</label>
                        <input type="text" id="website" name="website" value="<?php echo htmlspecialchars($course['website']); ?>">
                    </div>
                </div>
            </div>

            <?php if (!empty($holes)): ?>
            <div class="section">
                <h2>⛳ Buche (<?php echo count($holes); ?> totali)</h2>
                <div class="holes-grid">
                    <?php foreach ($holes as $hole): ?>
                        <div class="hole-card">
                            <h3>Buca <?php echo $hole['hole_number']; ?></h3>
                            <div class="form-group">
                                <label>Par</label>
                                <input type="number" name="par_<?php echo $hole['hole_number']; ?>" value="<?php echo $hole['par']; ?>" min="3" max="6">
                            </div>
                            <div class="form-group">
                                <label>Yards</label>
                                <input type="number" name="yards_<?php echo $hole['hole_number']; ?>" value="<?php echo $hole['yards']; ?>" min="0">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #ddd;">
                <button type="submit" class="btn btn-primary">💾 Salva Modifiche</button>
                <a href="index.php" class="btn btn-secondary">✖ Annulla</a>
            </div>
        </form>
    </div>
</body>
</html>
