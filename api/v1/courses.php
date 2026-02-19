<?php
/**
 * Golf Courses API v1
 * RESTful API per accedere ai campi da golf italiani
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Gestisci OPTIONS request per CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/GolfCourse.php';

// Funzione per risposta JSON
function jsonResponse($data, $status = 200, $message = null) {
    http_response_code($status);
    $response = [
        'success' => $status >= 200 && $status < 300,
        'status' => $status,
        'data' => $data
    ];

    if ($message) {
        $response['message'] = $message;
    }

    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

// Funzione per errore JSON
function jsonError($message, $status = 400) {
    jsonResponse(null, $status, $message);
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    $course_model = new GolfCourse();

    $method = $_SERVER['REQUEST_METHOD'];
    $request_uri = $_SERVER['REQUEST_URI'];

    // Parse parametri
    $query = $_GET['q'] ?? '';
    $country = $_GET['country'] ?? '';
    $state = $_GET['state'] ?? '';
    $city = $_GET['city'] ?? '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $id = $_GET['id'] ?? null;

    // Coordinate per ricerca nearby
    $lat = $_GET['lat'] ?? null;
    $lng = $_GET['lng'] ?? null;
    $radius = isset($_GET['radius']) ? (int)$_GET['radius'] : 50;

    // Solo GET supportato per ora
    if ($method !== 'GET') {
        jsonError('Method not allowed. Only GET is supported.', 405);
    }

    // Endpoint: GET /api/v1/courses?id=123
    if ($id) {
        $course = $course_model->getById($id);

        if (!$course) {
            jsonError('Course not found', 404);
        }

        // Aggiungi le buche
        $holes = $course_model->getCourseHoles($id);
        $course['holes'] = $holes;

        jsonResponse($course, 200, 'Course retrieved successfully');
    }

    // Endpoint: GET /api/v1/courses/nearby?lat=...&lng=...&radius=50
    elseif ($lat && $lng) {
        $courses = $course_model->searchNearby($lat, $lng, $radius, $limit);

        jsonResponse([
            'courses' => $courses,
            'count' => count($courses),
            'search_params' => [
                'latitude' => (float)$lat,
                'longitude' => (float)$lng,
                'radius_km' => $radius,
                'limit' => $limit
            ]
        ], 200, count($courses) . ' courses found');
    }

    // Endpoint: GET /api/v1/courses?q=...&country=...&state=...&city=...
    else {
        $courses = $course_model->searchCourses($query, $country, $state, $city, $limit);

        jsonResponse([
            'courses' => $courses,
            'count' => count($courses),
            'search_params' => [
                'query' => $query,
                'country' => $country,
                'state' => $state,
                'city' => $city,
                'limit' => $limit
            ]
        ], 200, count($courses) . ' courses found');
    }

} catch (Exception $e) {
    jsonError('Server error: ' . $e->getMessage(), 500);
}
?>
