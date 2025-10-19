<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(300); // 5 minuti per completare

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>";
echo "<title>Popolamento Database Golf Italiani</title>";
echo "<style>
body { font-family: Arial; padding: 20px; background: #f5f5f5; }
.success { color: green; }
.error { color: red; }
.info { color: blue; }
.course { background: white; padding: 15px; margin: 10px 0; border-left: 4px solid #28a745; }
h2 { color: #333; }
.stats { background: #e9ecef; padding: 15px; border-radius: 5px; margin: 20px 0; }
</style></head><body>";

echo "<h1>🏌️ Popolamento Database Golf Italiani</h1>";

require_once 'config/database.php';
require_once 'models/GolfCourse.php';

$database = new Database();
$conn = $database->getConnection();
$course_model = new GolfCourse();

// Array completo di campi da golf italiani REALI raccolti da ricerche web
$golf_courses = [
    // LAZIO
    [
        'name' => 'Circolo del Golf Roma Acquasanta',
        'country' => 'Italy',
        'state' => 'Lazio',
        'city' => 'Roma',
        'address' => 'Via Appia Nuova, 716/A, 00178 Roma',
        'latitude' => 41.8458,
        'longitude' => 12.5578,
        'phone' => '+39 06 78 03 407',
        'website' => 'https://golfroma.it',
        'holes' => 18
    ],
    [
        'name' => 'Parco di Roma Golf Club',
        'country' => 'Italy',
        'state' => 'Lazio',
        'city' => 'Roma',
        'address' => 'Via dei Due Ponti, 110, 00189 Roma',
        'latitude' => 41.96697,
        'longitude' => 12.47297,
        'phone' => '+39 06 3313381',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Olgiata Golf Club',
        'country' => 'Italy',
        'state' => 'Lazio',
        'city' => 'Roma',
        'address' => 'Largo Olgiata, 15, 00123 Roma',
        'latitude' => 42.0667,
        'longitude' => 12.3667,
        'phone' => '+39 06 30889141',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Marco Simone Golf and Country Club',
        'country' => 'Italy',
        'state' => 'Lazio',
        'city' => 'Guidonia',
        'address' => 'Via di Marco Simone, 84/88, 00012 Guidonia (RM)',
        'latitude' => 42.0333,
        'longitude' => 12.6333,
        'phone' => '+39 0774 366469',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Archi di Claudio Golf Club',
        'country' => 'Italy',
        'state' => 'Lazio',
        'city' => 'Roma',
        'address' => 'Via Gamiana, 45, 00178 Roma',
        'latitude' => 41.8333,
        'longitude' => 12.5667,
        'phone' => '+39 06 7187550',
        'website' => 'https://www.archidiclaudiogolf.it',
        'holes' => 18
    ],

    // VENETO
    [
        'name' => 'Circolo Golf Venezia',
        'country' => 'Italy',
        'state' => 'Veneto',
        'city' => 'Venezia',
        'address' => 'Strada Vecchia, 1, 30126 Alberoni, Venezia',
        'latitude' => 45.3833,
        'longitude' => 12.3167,
        'phone' => '+39 041 731333',
        'website' => 'https://www.circologolfvenezia.it',
        'holes' => 18
    ],
    [
        'name' => 'Golf Club Ca\' Amata',
        'country' => 'Italy',
        'state' => 'Veneto',
        'city' => 'Castelfranco Veneto',
        'address' => 'Via Loreggia di Selvarosa, Castelfranco Veneto (TV)',
        'latitude' => 45.6667,
        'longitude' => 11.9167,
        'phone' => '+39 0423 493537',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Golf Club Jesolo',
        'country' => 'Italy',
        'state' => 'Veneto',
        'city' => 'Jesolo',
        'address' => 'Via St. Andrews, 2, 30016 Jesolo (VE)',
        'latitude' => 45.5333,
        'longitude' => 12.6500,
        'phone' => '+39 0421 372862',
        'website' => null,
        'holes' => 18
    ],

    // TOSCANA
    [
        'name' => 'Golf Club Parco di Firenze',
        'country' => 'Italy',
        'state' => 'Toscana',
        'city' => 'Firenze',
        'address' => 'Via Dell\'Isolotto, 10, 50142 Firenze',
        'latitude' => 43.7714,
        'longitude' => 11.2542,
        'phone' => '+39 055 785627',
        'website' => 'https://www.parcodifirenze.it',
        'holes' => 9
    ],
    [
        'name' => 'Circolo Golf Ugolino',
        'country' => 'Italy',
        'state' => 'Toscana',
        'city' => 'Firenze',
        'address' => 'via Chiantigiana, 3, Firenze',
        'latitude' => 43.7500,
        'longitude' => 11.3000,
        'phone' => '+39 055 230100',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Poggio Dei Medici Golf Club',
        'country' => 'Italy',
        'state' => 'Toscana',
        'city' => 'Scarperia',
        'address' => 'Via S Gavino 27, 50038 Scarperia (FI)',
        'latitude' => 43.9667,
        'longitude' => 11.3667,
        'phone' => '+39 055 843 0436',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Golf Club Castiglion Del Bosco',
        'country' => 'Italy',
        'state' => 'Toscana',
        'city' => 'Montalcino',
        'address' => 'Strada Provinciale Castiglion del Bosco, 53024 Montalcino (SI)',
        'latitude' => 43.09548,
        'longitude' => 11.42546,
        'phone' => '+39 0577 1913154',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Punta Ala Golf Club',
        'country' => 'Italy',
        'state' => 'Toscana',
        'city' => 'Punta Ala',
        'address' => 'Via Del Golf 1, 58040 Punta Ala (GR)',
        'latitude' => 42.8167,
        'longitude' => 10.7333,
        'phone' => '+39 0564 922121',
        'website' => null,
        'holes' => 18
    ],
    [
        'name' => 'Versilia Golf Club',
        'country' => 'Italy',
        'state' => 'Toscana',
        'city' => 'Pietrasanta',
        'address' => 'Via della Sipe, 100, Pietrasanta (LU)',
        'latitude' => 43.9667,
        'longitude' => 10.2333,
        'phone' => '+39 0584 881574',
        'website' => null,
        'holes' => 18
    ],

    // LOMBARDIA
    [
        'name' => 'Golf Club Villa d\'Este',
        'country' => 'Italy',
        'state' => 'Lombardia',
        'city' => 'Montorfano',
        'address' => 'Via Cantù, 13, 22030 Montorfano (CO)',
        'latitude' => 45.7833,
        'longitude' => 9.1167,
        'phone' => '+39 031 200200',
        'website' => 'https://www.golfvilladeste.it',
        'holes' => 18
    ],

    // PIEMONTE
    [
        'name' => 'Circolo Golf Torino La Mandria',
        'country' => 'Italy',
        'state' => 'Piemonte',
        'city' => 'Robassomero',
        'address' => 'Via Lanzo, 10075 Robassomero (TO)',
        'latitude' => 45.20332,
        'longitude' => 7.54645,
        'phone' => '+39 011 9234090',
        'website' => 'https://www.circologolftorino.it',
        'holes' => 36
    ],
    [
        'name' => 'Royal Park Golf I Roveri',
        'country' => 'Italy',
        'state' => 'Piemonte',
        'city' => 'Fiano',
        'address' => 'Rotta Cerbiatta, 24, Fiano (TO)',
        'latitude' => 45.18821,
        'longitude' => 7.55367,
        'phone' => '+39 011 9235719',
        'website' => 'https://www.royalparkgolf.it',
        'holes' => 36
    ],
    [
        'name' => 'Golf Club I Ciliegi',
        'country' => 'Italy',
        'state' => 'Piemonte',
        'city' => 'Pecetto Torinese',
        'address' => 'Strada Valle Sauglio, 130, 10020 Pecetto Torinese (TO)',
        'latitude' => 45.0128,
        'longitude' => 7.7592,
        'phone' => '+39 011 8609550',
        'website' => 'https://iciliegigolfclub.it',
        'holes' => 9
    ],

    // EMILIA-ROMAGNA
    [
        'name' => 'Oasi di Magliano - I Fiordalisi Golf Club',
        'country' => 'Italy',
        'state' => 'Emilia-Romagna',
        'city' => 'Forli',
        'address' => 'Via Maglianella, 11/b, 47121 Forlì (FC)',
        'latitude' => 44.1833,
        'longitude' => 12.0833,
        'phone' => '+39 338 281 3694',
        'website' => 'https://www.forligolf.com',
        'holes' => 9
    ],
    [
        'name' => 'Adriatic Golf Club Cervia',
        'country' => 'Italy',
        'state' => 'Emilia-Romagna',
        'city' => 'Cervia',
        'address' => 'Via Jelenia Gora, 48015 Cervia (RA)',
        'latitude' => 44.2654,
        'longitude' => 12.3486,
        'phone' => '+39 0544 992786',
        'website' => 'https://www.adriaticgolf.it',
        'holes' => 18
    ],
    [
        'name' => 'Rimini Golf Club',
        'country' => 'Italy',
        'state' => 'Emilia-Romagna',
        'city' => 'Rimini',
        'address' => 'Via Santa Giustina, 47923 Rimini (RN)',
        'latitude' => 44.0678,
        'longitude' => 12.5695,
        'phone' => '+39 0541 372030',
        'website' => 'https://www.riminigolf.it',
        'holes' => 18
    ],
    [
        'name' => 'Riviera Golf Club',
        'country' => 'Italy',
        'state' => 'Emilia-Romagna',
        'city' => 'San Giovanni in Marignano',
        'address' => 'San Giovanni in Marignano (RN)',
        'latitude' => 43.9497,
        'longitude' => 12.6913,
        'phone' => '+39 0541 955080',
        'website' => null,
        'holes' => 27
    ],
];

echo "<div class='stats'>";
echo "<h2>📊 Statistiche</h2>";
echo "<p><strong>Totale campi da inserire:</strong> " . count($golf_courses) . "</p>";
echo "</div>";

$inserted = 0;
$errors = 0;

echo "<h2>Inserimento campi nel database:</h2>";

foreach ($golf_courses as $course_data) {
    echo "<div class='course'>";
    echo "<h3>⛳ " . htmlspecialchars($course_data['name']) . "</h3>";
    echo "<p><strong>Località:</strong> " . htmlspecialchars($course_data['city']) . ", " . htmlspecialchars($course_data['state']) . "</p>";

    try {
        // Salva il campo
        $course_id = $course_model->saveCourse($course_data);

        if ($course_id) {
            // Genera buche standard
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
echo "<p class='success'><strong>✅ Campi inseriti con successo:</strong> $inserted</p>";
echo "<p class='error'><strong>❌ Errori:</strong> $errors</p>";
echo "<p class='info'><strong>📍 Totale campi nel database:</strong> $inserted</p>";
echo "</div>";

echo "<hr>";
echo "<h3>🔗 Link Utili:</h3>";
echo "<p><a href='select_course.php'>➡️ Cerca Campi da Golf</a></p>";
echo "<p><a href='select_course.php?q=Forlì&country=Italy'>🔍 Test Forlì</a></p>";
echo "<p><a href='select_course.php?location=1&lat=41.9028&lng=12.4964'>📍 Test Roma (geolocalizzazione)</a></p>";
echo "<p><a href='select_course.php?location=1&lat=43.7696&lng=11.2558'>📍 Test Firenze (geolocalizzazione)</a></p>";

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
