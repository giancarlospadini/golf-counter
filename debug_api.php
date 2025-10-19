<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Debug GolfCourseAPI e Database</h2>";

// Test 1: Connessione database
echo "<h3>1. Test Database:</h3>";
try {
    require_once 'config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    echo "✅ Database connesso correttamente<br>";
} catch (Exception $e) {
    echo "❌ Errore database: " . $e->getMessage() . "<br>";
}

// Test 2: Schema database
echo "<h3>2. Test Tabelle Database:</h3>";
try {
    $tables = ['golf_courses', 'course_holes'];
    foreach ($tables as $table) {
        $stmt = $conn->prepare("SHOW TABLES LIKE '$table'");
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            echo "✅ Tabella $table esiste<br>";
        } else {
            echo "❌ Tabella $table NON esiste<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Errore controllo tabelle: " . $e->getMessage() . "<br>";
}

// Test 3: API GolfCourseAPI
echo "<h3>3. Test API GolfCourseAPI:</h3>";
try {
    require_once 'services/GolfCourseAPI.php';
    $api = new GolfCourseAPI();

    echo "🔄 Test connessione base...<br>";
    $test_result = $api->testConnection();
    echo "<pre>" . print_r($test_result, true) . "</pre>";

    echo "🔄 Test ricerca per location...<br>";
    $location_result = $api->searchCoursesByLocation(44.2007171, 12.0348419, 50, 5);
    echo "<pre>" . print_r($location_result, true) . "</pre>";

} catch (Exception $e) {
    echo "❌ Errore API: " . $e->getMessage() . "<br>";
}

// Test 4: Model GolfCourse
echo "<h3>4. Test Model GolfCourse:</h3>";
try {
    require_once 'models/GolfCourse.php';
    $course_model = new GolfCourse();
    echo "✅ Model GolfCourse caricato<br>";

    $courses = $course_model->searchNearby(44.2007171, 12.0348419, 50, 5);
    echo "🔍 Campi trovati nel database locale: " . count($courses) . "<br>";

} catch (Exception $e) {
    echo "❌ Errore Model: " . $e->getMessage() . "<br>";
}

// Test 5: cURL configuration
echo "<h3>5. Test cURL:</h3>";
if (function_exists('curl_version')) {
    $curl_info = curl_version();
    echo "✅ cURL versione: " . $curl_info['version'] . "<br>";
    echo "✅ SSL versione: " . $curl_info['ssl_version'] . "<br>";
} else {
    echo "❌ cURL non disponibile<br>";
}

// Test 6: Test diretto URL API
echo "<h3>6. Test URL API Diretto:</h3>";
$test_url = "https://api.golfcourseapi.com/courses?limit=1";
echo "🔄 Testing: $test_url<br>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $test_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'Golf-Counter-Debug/1.0');

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

echo "HTTP Code: $http_code<br>";
if ($curl_error) {
    echo "❌ cURL Error: $curl_error<br>";
}
echo "Response:<br><pre>" . htmlspecialchars(substr($response, 0, 1000)) . "</pre>";
?>