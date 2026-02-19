<?php
/**
 * Golf Courses Statistics API
 * Fornisce statistiche sul database
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    // Totale campi
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM golf_courses");
    $stmt->execute();
    $total_courses = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Campi per regione
    $stmt = $conn->prepare("SELECT state, COUNT(*) as count FROM golf_courses GROUP BY state ORDER BY count DESC");
    $stmt->execute();
    $by_region = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Campi per numero di buche
    $stmt = $conn->prepare("
        SELECT
            CASE
                WHEN COUNT(h.id) >= 27 THEN '27+'
                WHEN COUNT(h.id) >= 18 THEN '18'
                WHEN COUNT(h.id) >= 9 THEN '9'
                ELSE 'Other'
            END as holes_category,
            COUNT(DISTINCT c.id) as count
        FROM golf_courses c
        LEFT JOIN course_holes h ON c.id = h.course_id
        GROUP BY c.id
        ORDER BY holes_category
    ");
    $stmt->execute();
    $by_holes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Totale buche
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM course_holes");
    $stmt->execute();
    $total_holes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Campi per paese
    $stmt = $conn->prepare("SELECT country, COUNT(*) as count FROM golf_courses WHERE country IS NOT NULL AND country != '' GROUP BY country ORDER BY count DESC");
    $stmt->execute();
    $by_country = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Totale paesi
    $total_countries = count($by_country);

    $response = [
        'success' => true,
        'data' => [
            'total_courses' => (int)$total_courses,
            'total_holes' => (int)$total_holes,
            'total_countries' => $total_countries,
            'by_country' => $by_country,
            'by_region' => $by_region,
            'by_holes' => $by_holes,
            'last_updated' => date('Y-m-d H:i:s')
        ]
    ];

    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
