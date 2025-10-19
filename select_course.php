<?php
require_once __DIR__ . '/services/GolfCourseAPI.php';
require_once __DIR__ . '/services/FallbackGolfData.php';
require_once __DIR__ . '/models/GolfCourse.php';

$search_query = $_GET['q'] ?? '';
$country = $_GET['country'] ?? '';
$city = $_GET['city'] ?? '';
$use_location = $_GET['location'] ?? '';

$courses = [];
$error = '';
$api_error = false;

if (!empty($search_query) || !empty($country) || !empty($city) || !empty($use_location)) {
    $course_model = new GolfCourse();

    if (!empty($use_location)) {
        $lat = $_GET['lat'] ?? '';
        $lng = $_GET['lng'] ?? '';

        if (!empty($lat) && !empty($lng)) {
            $courses = $course_model->searchNearby($lat, $lng, 50, 20);

            if (empty($courses)) {
                $api = new GolfCourseAPI();
                $api_result = $api->searchCoursesByLocation($lat, $lng, 50, 20);

                if (isset($api_result['error'])) {
                    // API fallita, usa dati di fallback per location
                    $fallback_courses = FallbackGolfData::searchNearby($lat, $lng, 50);

                    if (!empty($fallback_courses)) {
                        foreach ($fallback_courses as $course_data) {
                            $course_id = $course_model->saveCourse($course_data);
                            if ($course_id && isset($course_data['holes'])) {
                                $course_model->saveHoles($course_id, $course_data['holes']);
                            }
                        }
                        $courses = $course_model->searchNearby($lat, $lng, 50, 20);
                        $error = 'API non disponibile. Mostrati campi italiani nelle vicinanze.';
                    } else {
                        $api_error = true;
                        $error = 'Errore nella ricerca API: ' . $api_result['error'];
                    }
                } else if (isset($api_result['data'])) {
                    foreach ($api_result['data'] as $course_data) {
                        $course_id = $course_model->saveCourse($course_data);
                        if ($course_id && isset($course_data['holes'])) {
                            $course_model->saveHoles($course_id, $course_data['holes']);
                        }
                    }
                    $courses = $course_model->searchNearby($lat, $lng, 50, 20);
                }
            }
        }
    } else {
        $courses = $course_model->searchCourses($search_query, $country, '', $city, 20);

        if (empty($courses)) {
            $api = new GolfCourseAPI();
            $api_result = $api->searchCourses($search_query, $country, '', $city, 20);

            if (isset($api_result['error'])) {
                // API fallita, usa dati di fallback
                $fallback_courses = FallbackGolfData::searchByName($search_query ?: $country ?: $city);

                if (!empty($fallback_courses)) {
                    foreach ($fallback_courses as $course_data) {
                        $course_id = $course_model->saveCourse($course_data);
                        if ($course_id && isset($course_data['holes'])) {
                            $course_model->saveHoles($course_id, $course_data['holes']);
                        }
                    }
                    $courses = $course_model->searchCourses($search_query, $country, '', $city, 20);
                    $error = 'API non disponibile. Mostrati campi di esempio italiani.';
                } else {
                    $api_error = true;
                    $error = 'Errore nella ricerca API: ' . $api_result['error'];
                }
            } else if (isset($api_result['data'])) {
                foreach ($api_result['data'] as $course_data) {
                    $course_id = $course_model->saveCourse($course_data);
                    if ($course_id && isset($course_data['holes'])) {
                        $course_model->saveHoles($course_id, $course_data['holes']);
                    }
                }
                $courses = $course_model->searchCourses($search_query, $country, '', $city, 20);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seleziona Campo da Golf - Golf Counter</title>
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
            max-width: 600px;
            margin: 0 auto;
        }

        .header {
            background: rgba(255, 255, 255, 0.1);
            padding: 2rem;
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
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

        .search-section {
            background: rgba(255, 255, 255, 0.1);
            padding: 2rem;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 2rem;
        }

        .search-tabs {
            display: flex;
            margin-bottom: 1.5rem;
            border-radius: 10px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.1);
        }

        .tab-btn {
            flex: 1;
            padding: 1rem;
            border: none;
            background: transparent;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .tab-btn.active {
            background: rgba(255, 255, 255, 0.2);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .form-group {
            margin-bottom: 1.5rem;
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
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
        }

        .btn.secondary {
            background: rgba(255, 255, 255, 0.2);
        }

        .btn.location {
            background: linear-gradient(45deg, #007bff, #0056b3);
        }

        .btn.location:hover {
            box-shadow: 0 6px 20px rgba(0, 123, 255, 0.3);
        }

        .course-results {
            margin-top: 2rem;
        }

        .course-item {
            background: rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .course-item:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .course-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .course-location {
            opacity: 0.8;
            margin-bottom: 0.5rem;
        }

        .course-details {
            display: flex;
            gap: 1rem;
            font-size: 0.9rem;
            opacity: 0.7;
        }

        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            text-align: center;
        }

        .alert-error {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.3);
        }

        .alert-info {
            background: rgba(23, 162, 184, 0.2);
            border: 1px solid rgba(23, 162, 184, 0.3);
        }

        .custom-course-btn {
            background: rgba(255, 193, 7, 0.2);
            border: 1px solid rgba(255, 193, 7, 0.3);
            color: white;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .loading {
            text-align: center;
            padding: 2rem;
            opacity: 0.7;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">⛳</div>
            <h1>Seleziona Campo da Golf</h1>
            <p>Cerca il tuo campo preferito o creane uno personalizzato</p>
        </div>

        <div class="search-section">
            <div class="search-tabs">
                <button class="tab-btn active" onclick="switchTab('search')">🔍 Cerca Nome</button>
                <button class="tab-btn" onclick="switchTab('location')">📍 Vicino a Me</button>
            </div>

            <div id="search-tab" class="tab-content active">
                <form method="GET">
                    <div class="form-group">
                        <label for="q">Nome Campo o Città:</label>
                        <input type="text" id="q" name="q" value="<?php echo htmlspecialchars($search_query); ?>"
                               placeholder="Es. Golf Club Roma, Milano...">
                    </div>

                    <div class="form-group">
                        <label for="country">Paese:</label>
                        <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($country); ?>"
                               placeholder="Es. Italy, Spain, France...">
                    </div>

                    <button type="submit" class="btn">🔍 Cerca Campi</button>
                </form>
            </div>

            <div id="location-tab" class="tab-content">
                <p style="margin-bottom: 1rem; opacity: 0.8;">Trova campi da golf nelle vicinanze della tua posizione</p>
                <button type="button" class="btn location" onclick="searchByLocation()">
                    📍 Usa la Mia Posizione
                </button>
                <div id="location-status" style="margin-top: 1rem; text-align: center; opacity: 0.7;"></div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
                <?php if ($api_error): ?>
                    <br><small>Prova con una ricerca diversa o controlla la connessione internet.</small>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($courses)): ?>
            <div class="course-results">
                <h3 style="margin-bottom: 1rem;">Campi Trovati (<?php echo count($courses); ?>):</h3>

                <?php foreach ($courses as $course): ?>
                    <div class="course-item" onclick="selectCourse(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars($course['name'], ENT_QUOTES); ?>')">
                        <div class="course-name"><?php echo htmlspecialchars($course['name']); ?></div>
                        <div class="course-location">
                            <?php
                            $location = array_filter([$course['city'], $course['state'], $course['country']]);
                            echo htmlspecialchars(implode(', ', $location));
                            ?>
                        </div>
                        <div class="course-details">
                            <?php if (isset($course['distance'])): ?>
                                <span>📍 <?php echo number_format($course['distance'], 1); ?> km</span>
                            <?php endif; ?>
                            <?php if ($course['phone']): ?>
                                <span>📞 <?php echo htmlspecialchars($course['phone']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif (!empty($search_query) || !empty($country) || !empty($use_location)): ?>
            <div class="alert alert-info">
                Nessun campo trovato con i criteri di ricerca. Prova con termini diversi.
            </div>
        <?php endif; ?>

        <div style="margin-top: 2rem;">
            <a href="create_custom_game.php" class="btn custom-course-btn">
                ⚙️ Crea Partita Personalizzata (senza campo specifico)
            </a>
        </div>

        <div style="margin-top: 1rem;">
            <a href="index.php" class="btn secondary">
                ← Torna alla Home
            </a>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

            document.querySelector(`[onclick="switchTab('${tabName}')"]`).classList.add('active');
            document.getElementById(`${tabName}-tab`).classList.add('active');
        }

        function searchByLocation() {
            const statusDiv = document.getElementById('location-status');
            statusDiv.innerHTML = '🔄 Rilevamento posizione...';

            if (!navigator.geolocation) {
                statusDiv.innerHTML = '❌ Geolocalizzazione non supportata dal browser';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    statusDiv.innerHTML = '🔄 Ricerca campi in corso...';

                    window.location.href = `select_course.php?location=1&lat=${lat}&lng=${lng}`;
                },
                function(error) {
                    let message = '❌ ';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            message += 'Permesso di geolocalizzazione negato';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            message += 'Posizione non disponibile';
                            break;
                        case error.TIMEOUT:
                            message += 'Timeout nella rilevazione posizione';
                            break;
                        default:
                            message += 'Errore nella geolocalizzazione';
                            break;
                    }
                    statusDiv.innerHTML = message;
                }
            );
        }

        function selectCourse(courseId, courseName) {
            window.location.href = `create_game_with_course.php?course_id=${courseId}&course_name=${encodeURIComponent(courseName)}`;
        }
    </script>
</body>
</html>