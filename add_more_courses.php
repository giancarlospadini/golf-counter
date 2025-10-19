<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(300);

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>";
echo "<title>Aggiungi Altri Campi da Golf Italiani</title>";
echo "<style>
body { font-family: Arial; padding: 20px; background: #f5f5f5; }
.success { color: green; }
.error { color: red; }
.course { background: white; padding: 15px; margin: 10px 0; border-left: 4px solid #28a745; }
h2 { color: #333; }
.stats { background: #e9ecef; padding: 15px; border-radius: 5px; margin: 20px 0; }
.region { background: #007bff; color: white; padding: 10px; margin: 20px 0; border-radius: 5px; }
</style></head><body>";

echo "<h1>⛳ Aggiungi Altri Campi da Golf Italiani</h1>";

require_once 'config/database.php';
require_once 'models/GolfCourse.php';

$database = new Database();
$conn = $database->getConnection();
$course_model = new GolfCourse();

// Nuovi campi da golf raccolti dalle ricerche
$new_courses = [
    // SICILIA
    [
        'name' => 'Golf Club Palermo - Parco Airoldi',
        'country' => 'Italy',
        'state' => 'Sicilia',
        'city' => 'Palermo',
        'address' => 'Piazza Leoni, 9, 90143 Palermo',
        'latitude' => 38.1667,
        'longitude' => 13.3500,
        'phone' => '+39 091 543534',
        'website' => null,
        'holes' => 9
    ],
    [
        'name' => 'Il Picciolo Etna Golf Club',
        'country' => 'Italy',
        'state' => 'Sicilia',
        'city' => 'Castiglione di Sicilia',
        'address' => 'Castiglione di Sicilia (CT)',
        'latitude' => 37.8833,
        'longitude' => 15.1167,
        'phone' => '+39 0942 986252',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Verdura Golf & Spa Resort',
        'country' => 'Italy',
        'state' => 'Sicilia',
        'city' => 'Sciacca',
        'address' => 'SS 115 km 131, 92019 Sciacca (AG)',
        'latitude' => 37.4833,
        'longitude' => 13.0833,
        'phone' => '+39 0925 998001',
        'website' => null,
        'holes' => 36
    ],

    // SARDEGNA
    [
        'name' => 'Cagliari Golf Club',
        'country' => 'Italy',
        'state' => 'Sardegna',
        'city' => 'Quartu Sant\'Elena',
        'address' => 'Flumini di Quartu, Cagliari',
        'latitude' => 39.24013,
        'longitude' => 9.28050,
        'phone' => '+39 371 334 4380',
        'website' => null,
        'holes' => 9
    ],
    [
        'name' => 'Tanka Golf Villasimius',
        'country' => 'Italy',
        'state' => 'Sardegna',
        'city' => 'Villasimius',
        'address' => 'Via Degli Oleandri, 4, 09049 Villasimius (CA)',
        'latitude' => 39.13097,
        'longitude' => 9.51893,
        'phone' => '+39 347 172 4373',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Is Molas Golf Club',
        'country' => 'Italy',
        'state' => 'Sardegna',
        'city' => 'Santa Margherita di Pula',
        'address' => 'SS 195 Km 30.600, 09010 Santa Margherita di Pula (CA)',
        'latitude' => 38.9667,
        'longitude' => 8.9333,
        'phone' => '+39 070 9241013',
        'website' => null,
        'holes' => 27
    ],
    [
        'name' => 'Is Arenas Golf & Country Club',
        'country' => 'Italy',
        'state' => 'Sardegna',
        'city' => 'Narbolia',
        'address' => 'Pineta Is Arenas, 09070 Narbolia (OR)',
        'latitude' => 40.0333,
        'longitude' => 8.5833,
        'phone' => '+39 0783 52235',
        'website' => null,
        'holes' => 18
    ],

    // CAMPANIA
    [
        'name' => 'Circolo Golf Napoli',
        'country' => 'Italy',
        'state' => 'Campania',
        'city' => 'Pozzuoli',
        'address' => 'Via Campiglione, 11, 80078 Arcofelice (NA)',
        'latitude' => 40.8500,
        'longitude' => 14.0833,
        'phone' => '+39 081 5264296',
        'website' => null,
        'holes' => 9
    ],

    // PUGLIA
    [
        'name' => 'Barialto Golf Club',
        'country' => 'Italy',
        'state' => 'Puglia',
        'city' => 'Casamassima',
        'address' => 'S.S. 100 KM. 16, 70010 Casamassima (BA)',
        'latitude' => 40.9500,
        'longitude' => 16.9167,
        'phone' => '+39 080 6977105',
        'website' => null,
        'holes' => 18
    ],

    // LIGURIA
    [
        'name' => 'Golf Club Marigola',
        'country' => 'Italy',
        'state' => 'Liguria',
        'city' => 'Lerici',
        'address' => 'Via Biaggini, 5, 19032 Lerici (SP)',
        'latitude' => 44.0833,
        'longitude' => 9.9167,
        'phone' => '+39 0187 970193',
        'website' => null,
        'holes' => 9
    ],
    [
        'name' => 'Circolo Golf Rapallo',
        'country' => 'Italy',
        'state' => 'Liguria',
        'city' => 'Rapallo',
        'address' => 'Via Mameli, 377, 16035 Rapallo (GE)',
        'latitude' => 44.3500,
        'longitude' => 9.2333,
        'phone' => '+39 0185 261777',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Golf Club Genova Sant\'Anna',
        'country' => 'Italy',
        'state' => 'Liguria',
        'city' => 'Cogoleto',
        'address' => 'Via Bellavista, 1, 16016 Cogoleto (GE)',
        'latitude' => 44.3833,
        'longitude' => 8.6333,
        'phone' => '+39 010 9135322',
        'website' => null,
        'holes' => 9
    ],

    // UMBRIA
    [
        'name' => 'Golf Club Perugia',
        'country' => 'Italy',
        'state' => 'Umbria',
        'city' => 'Perugia',
        'address' => 'Loc. Santa Sabina, 06132 Perugia (PG)',
        'latitude' => 43.1000,
        'longitude' => 12.3833,
        'phone' => '+39 075 5178581',
        'website' => null,
        'holes' => 18
    ],

    // LOMBARDIA (Altri campi)
    [
        'name' => 'Golf Club Bergamo L\'Albenza',
        'country' => 'Italy',
        'state' => 'Lombardia',
        'city' => 'Almenno San Bartolomeo',
        'address' => 'Via Longuelo, 12, 24030 Almenno San Bartolomeo (BG)',
        'latitude' => 45.7500,
        'longitude' => 9.5833,
        'phone' => '+39 035 640707',
        'website' => null,
        'holes' => 27
    ],
    [
        'name' => 'Golf Club Menaggio & Cadenabbia',
        'country' => 'Italy',
        'state' => 'Lombardia',
        'city' => 'Grandola ed Uniti',
        'address' => 'Via Golf, 12, 22010 Grandola ed Uniti (CO)',
        'latitude' => 46.0167,
        'longitude' => 9.2333,
        'phone' => '+39 0344 32103',
        'website' => null,
        'holes' => 18
    ],

    // VENETO (Altri campi)
    [
        'name' => 'Golf Club Frassanelle',
        'country' => 'Italy',
        'state' => 'Veneto',
        'city' => 'Rovolon',
        'address' => 'Via Rialto 5/A, 35030 Rovolon (PD)',
        'latitude' => 45.3500,
        'longitude' => 11.7333,
        'phone' => '+39 049 9910722',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Golf Club Villafranca',
        'country' => 'Italy',
        'state' => 'Veneto',
        'city' => 'Villafranca di Verona',
        'address' => 'Via Casella, 34, 37069 Villafranca di Verona (VR)',
        'latitude' => 45.3667,
        'longitude' => 10.8500,
        'phone' => '+39 045 6305572',
        'website' => null,
        'holes' => 18
    ],

    // TOSCANA (Altri campi)
    [
        'name' => 'Tirrenia Golf Club',
        'country' => 'Italy',
        'state' => 'Toscana',
        'city' => 'Tirrenia',
        'address' => 'Viale San Guido, 56018 Tirrenia (PI)',
        'latitude' => 43.6333,
        'longitude' => 10.2833,
        'phone' => '+39 050 37518',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Cosmopolitan Golf & Country Club',
        'country' => 'Italy',
        'state' => 'Toscana',
        'city' => 'Tirrenia',
        'address' => 'Viale Pisorno 60, 56018 Tirrenia (PI)',
        'latitude' => 43.6333,
        'longitude' => 10.2833,
        'phone' => '+39 050 33633',
        'website' => null,
        'holes' => 18
    ],
];

echo "<div class='stats'>";
echo "<h2>📊 Statistiche</h2>";
echo "<p><strong>Nuovi campi da aggiungere:</strong> " . count($new_courses) . "</p>";
echo "</div>";

$inserted = 0;
$errors = 0;
$regions = [];

foreach ($new_courses as $course_data) {
    if (!isset($regions[$course_data['state']])) {
        $regions[$course_data['state']] = 0;
    }
    $regions[$course_data['state']]++;
}

echo "<h2>📍 Distribuzione per Regione:</h2>";
echo "<ul>";
foreach ($regions as $region => $count) {
    echo "<li><strong>$region:</strong> $count campi</li>";
}
echo "</ul>";

echo "<h2>Inserimento campi nel database:</h2>";

foreach ($new_courses as $course_data) {
    echo "<div class='course'>";
    echo "<h3>⛳ " . htmlspecialchars($course_data['name']) . "</h3>";
    echo "<p><strong>Località:</strong> " . htmlspecialchars($course_data['city']) . ", " . htmlspecialchars($course_data['state']) . "</p>";

    try {
        $course_id = $course_model->saveCourse($course_data);

        if ($course_id) {
            $holes = generateStandardHoles($course_data['holes']);
            $holes_saved = $course_model->saveHoles($course_id, $holes);

            if ($holes_saved) {
                echo "<p class='success'>✅ Salvato con ID: $course_id - {$course_data['holes']} buche</p>";
                $inserted++;
            } else {
                echo "<p class='error'>❌ Errore salvataggio buche</p>";
                $errors++;
            }
        } else {
            echo "<p class='error'>❌ Errore salvataggio campo</p>";
            $errors++;
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ Errore: " . htmlspecialchars($e->getMessage()) . "</p>";
        $errors++;
    }

    echo "</div>";
    flush();
}

echo "<div class='stats'>";
echo "<h2>📈 Risultato Finale</h2>";
echo "<p class='success'><strong>✅ Nuovi campi aggiunti:</strong> $inserted</p>";
echo "<p class='error'><strong>❌ Errori:</strong> $errors</p>";

// Conta totale nel database
$count_query = "SELECT COUNT(*) as total FROM golf_courses";
$stmt = $conn->prepare($count_query);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<p class='info'><strong>📍 Totale campi nel database:</strong> " . $result['total'] . "</p>";
echo "</div>";

echo "<hr>";
echo "<h3>🔗 Link Utili:</h3>";
echo "<p><a href='select_course.php'>➡️ Cerca Campi da Golf</a></p>";
echo "<p><a href='select_course.php?q=Sicilia'>🔍 Test Sicilia</a></p>";
echo "<p><a href='select_course.php?q=Sardegna'>🔍 Test Sardegna</a></p>";

echo "</body></html>";

function generateStandardHoles($count) {
    $holes = [];
    $par_sequence_18 = [4, 3, 5, 4, 3, 4, 5, 4, 4, 4, 3, 5, 4, 3, 4, 5, 4, 4];
    $par_sequence_9 = [4, 3, 5, 4, 3, 4, 5, 4, 4];
    $par_sequence_27 = array_merge($par_sequence_18, $par_sequence_9);
    $par_sequence_36 = array_merge($par_sequence_18, $par_sequence_18);

    if ($count == 9) {
        $par_sequence = $par_sequence_9;
    } elseif ($count == 27) {
        $par_sequence = $par_sequence_27;
    } elseif ($count == 36) {
        $par_sequence = $par_sequence_36;
    } else {
        $par_sequence = $par_sequence_18;
    }

    for ($i = 1; $i <= $count; $i++) {
        $par = $par_sequence[$i - 1];
        $base_yards = $par == 3 ? 150 : ($par == 4 ? 350 : 450);
        $variation = rand(-50, 50);

        $holes[] = [
            'hole_number' => $i,
            'par' => $par,
            'yards' => $base_yards + $variation,
            'handicap' => $i
        ];
    }

    return $holes;
}
?>
