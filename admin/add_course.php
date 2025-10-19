<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/GolfCourse.php';

$database = new Database();
$conn = $database->getConnection();
$course_model = new GolfCourse();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_data = [
        'name' => $_POST['name'],
        'country' => $_POST['country'],
        'state' => $_POST['state'],
        'city' => $_POST['city'],
        'address' => $_POST['address'],
        'latitude' => !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null,
        'longitude' => !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null,
        'phone' => $_POST['phone'],
        'website' => $_POST['website']
    ];

    try {
        $course_id = $course_model->saveCourse($course_data);

        if ($course_id) {
            // Genera buche standard
            $holes_count = (int)$_POST['holes'];
            $holes = [];

            for ($i = 1; $i <= $holes_count; $i++) {
                $holes[] = [
                    'hole_number' => $i,
                    'par' => isset($_POST["par_$i"]) ? (int)$_POST["par_$i"] : 4,
                    'yards' => isset($_POST["yards_$i"]) ? (int)$_POST["yards_$i"] : 350,
                    'handicap' => $i
                ];
            }

            $course_model->saveHoles($course_id, $holes);

            header('Location: index.php?message=Campo aggiunto con successo');
            exit;
        } else {
            $error = "Errore durante il salvataggio del campo.";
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
    <title>Aggiungi Campo - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2c5530; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; color: #333; }
        input[type="text"], input[type="number"], select, textarea {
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
        .holes-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 15px; margin-top: 10px; }
        .hole-card { background: #f8f9fa; padding: 10px; border-radius: 5px; }
        .hole-card label { font-size: 12px; }
        .hole-card input { margin-top: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>➕ Aggiungi Nuovo Campo da Golf</h1>

        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="name">Nome Campo *</label>
                <input type="text" id="name" name="name" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="city">Città *</label>
                    <input type="text" id="city" name="city" required>
                </div>
                <div class="form-group">
                    <label for="state">Regione *</label>
                    <input type="text" id="state" name="state" required>
                </div>
            </div>

            <div class="form-group">
                <label for="address">Indirizzo</label>
                <input type="text" id="address" name="address">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="latitude">Latitudine</label>
                    <input type="number" step="0.000001" id="latitude" name="latitude">
                </div>
                <div class="form-group">
                    <label for="longitude">Longitudine</label>
                    <input type="number" step="0.000001" id="longitude" name="longitude">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Telefono</label>
                    <input type="text" id="phone" name="phone">
                </div>
                <div class="form-group">
                    <label for="website">Website</label>
                    <input type="text" id="website" name="website">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="country">Paese</label>
                    <input type="text" id="country" name="country" value="Italy">
                </div>
                <div class="form-group">
                    <label for="holes">Numero Buche *</label>
                    <select id="holes" name="holes" required>
                        <option value="9">9 buche</option>
                        <option value="18" selected>18 buche</option>
                        <option value="27">27 buche</option>
                        <option value="36">36 buche</option>
                    </select>
                </div>
            </div>

            <div style="margin-top: 30px;">
                <button type="submit" class="btn btn-primary">💾 Salva Campo</button>
                <a href="index.php" class="btn btn-secondary">✖ Annulla</a>
            </div>
        </form>
    </div>
</body>
</html>
