<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Debug Select Course</h2>";

$search_query = $_GET['q'] ?? '';
$country = $_GET['country'] ?? '';
$city = $_GET['city'] ?? '';
$use_location = $_GET['location'] ?? '';
$lat = $_GET['lat'] ?? '';
$lng = $_GET['lng'] ?? '';

echo "<h3>Parametri ricevuti:</h3>";
echo "Query: " . htmlspecialchars($search_query) . "<br>";
echo "Country: " . htmlspecialchars($country) . "<br>";
echo "City: " . htmlspecialchars($city) . "<br>";
echo "Use Location: " . htmlspecialchars($use_location) . "<br>";
echo "Lat: " . htmlspecialchars($lat) . "<br>";
echo "Lng: " . htmlspecialchars($lng) . "<br>";

if (!empty($use_location) && !empty($lat) && !empty($lng)) {
    echo "<h3>Ricerca per location in corso...</h3>";

    try {
        // Test database
        require_once 'config/database.php';
        require_once 'models/GolfCourse.php';

        echo "✅ Database e modelli caricati<br>";

        $course_model = new GolfCourse();
        echo "✅ Model istanziato<br>";

        // Prima cerca nel database locale
        $courses = $course_model->searchNearby($lat, $lng, 50, 20);
        echo "🔍 Campi trovati nel database locale: " . count($courses) . "<br>";

        if (empty($courses)) {
            echo "🌐 Nessun campo locale, provo con API...<br>";

            require_once 'services/GolfCourseAPI.php';
            $api = new GolfCourseAPI();

            $api_result = $api->searchCoursesByLocation($lat, $lng, 50, 20);

            echo "📡 Risposta API:<br>";
            echo "<pre>" . print_r($api_result, true) . "</pre>";

            if (isset($api_result['error'])) {
                echo "❌ Errore API: " . $api_result['error'] . "<br>";
            } else {
                echo "✅ API risposta OK<br>";

                if (isset($api_result['data']) && is_array($api_result['data'])) {
                    echo "💾 Salvataggio " . count($api_result['data']) . " campi...<br>";

                    foreach ($api_result['data'] as $index => $course_data) {
                        echo "Salvando campo " . ($index + 1) . ": " . ($course_data['name'] ?? 'Senza nome') . "<br>";

                        try {
                            $course_id = $course_model->saveCourse($course_data);
                            echo "✅ Campo salvato con ID: $course_id<br>";

                            if ($course_id && isset($course_data['holes'])) {
                                $holes_saved = $course_model->saveHoles($course_id, $course_data['holes']);
                                echo "🏌️ Buche salvate: " . ($holes_saved ? "✅" : "❌") . "<br>";
                            }
                        } catch (Exception $e) {
                            echo "❌ Errore salvataggio campo: " . $e->getMessage() . "<br>";
                        }
                    }

                    // Riprova la ricerca locale
                    $courses = $course_model->searchNearby($lat, $lng, 50, 20);
                    echo "🔍 Campi trovati dopo sync: " . count($courses) . "<br>";
                } else {
                    echo "⚠️ API non ha restituito dati validi<br>";
                }
            }
        }

        if (!empty($courses)) {
            echo "<h3>Campi trovati:</h3>";
            foreach ($courses as $course) {
                echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 5px;'>";
                echo "<strong>" . htmlspecialchars($course['name']) . "</strong><br>";
                echo htmlspecialchars($course['city'] . ", " . $course['country']) . "<br>";
                if (isset($course['distance'])) {
                    echo "Distanza: " . number_format($course['distance'], 1) . " km<br>";
                }
                echo "</div>";
            }
        } else {
            echo "❌ Nessun campo trovato<br>";
        }

    } catch (Exception $e) {
        echo "❌ Errore generale: " . $e->getMessage() . "<br>";
        echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>";
    }
} else {
    echo "<h3>❌ Parametri mancanti per la ricerca location</h3>";
}

echo "<br><a href='debug_api.php'>🔧 Vai al Debug API</a>";
echo "<br><a href='select_course.php'>🔙 Torna alla pagina normale</a>";
?>