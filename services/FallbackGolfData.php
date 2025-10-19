<?php
class FallbackGolfData {
    public static function getItalianCourses() {
        return [
            [
                'id' => 'fallback_1',
                'name' => 'Circolo del Golf Roma Acquasanta',
                'country' => 'Italy',
                'state' => 'Lazio',
                'city' => 'Roma',
                'address' => 'Via Appia Nuova, 716/A, 00178 Roma',
                'latitude' => 41.8458,
                'longitude' => 12.5578,
                'phone' => '+39 06 78 03 407',
                'website' => 'https://golfroma.it',
                'holes' => self::getStandardHoles(18)
            ],
            [
                'id' => 'fallback_2',
                'name' => 'Circolo Golf Venezia',
                'country' => 'Italy',
                'state' => 'Veneto',
                'city' => 'Venezia',
                'address' => 'Strada Vecchia, 1, 30126 Alberoni, Venezia',
                'latitude' => 45.3833,
                'longitude' => 12.3167,
                'phone' => '+39 041 731333',
                'website' => 'https://www.circologolfvenezia.it',
                'holes' => self::getStandardHoles(18)
            ],
            [
                'id' => 'fallback_3',
                'name' => 'Golf Club Parco di Firenze',
                'country' => 'Italy',
                'state' => 'Toscana',
                'city' => 'Firenze',
                'address' => 'Via Dell\'Isolotto, 10, 50142 Firenze',
                'latitude' => 43.7714,
                'longitude' => 11.2542,
                'phone' => '+39 055 785627',
                'website' => 'https://www.parcodifirenze.it',
                'holes' => self::getStandardHoles(9)
            ],
            [
                'id' => 'fallback_4',
                'name' => 'Golf Club Villa d\'Este',
                'country' => 'Italy',
                'state' => 'Lombardy',
                'city' => 'Montorfano',
                'address' => 'Via Cantù, 13, 22030 Montorfano CO',
                'latitude' => 45.7833,
                'longitude' => 9.1167,
                'phone' => '+39 031 200200',
                'website' => 'https://www.golfvilladeste.it',
                'holes' => [
                    ['hole_number' => 1, 'par' => 4, 'yards' => 385, 'handicap' => 5],
                    ['hole_number' => 2, 'par' => 3, 'yards' => 165, 'handicap' => 17],
                    ['hole_number' => 3, 'par' => 5, 'yards' => 520, 'handicap' => 3],
                    ['hole_number' => 4, 'par' => 4, 'yards' => 420, 'handicap' => 1],
                    ['hole_number' => 5, 'par' => 3, 'yards' => 180, 'handicap' => 15],
                    ['hole_number' => 6, 'par' => 4, 'yards' => 390, 'handicap' => 9],
                    ['hole_number' => 7, 'par' => 5, 'yards' => 485, 'handicap' => 7],
                    ['hole_number' => 8, 'par' => 4, 'yards' => 375, 'handicap' => 13],
                    ['hole_number' => 9, 'par' => 4, 'yards' => 410, 'handicap' => 11],
                    ['hole_number' => 10, 'par' => 4, 'yards' => 395, 'handicap' => 6],
                    ['hole_number' => 11, 'par' => 3, 'yards' => 170, 'handicap' => 18],
                    ['hole_number' => 12, 'par' => 5, 'yards' => 510, 'handicap' => 4],
                    ['hole_number' => 13, 'par' => 4, 'yards' => 415, 'handicap' => 2],
                    ['hole_number' => 14, 'par' => 3, 'yards' => 175, 'handicap' => 16],
                    ['hole_number' => 15, 'par' => 4, 'yards' => 385, 'handicap' => 10],
                    ['hole_number' => 16, 'par' => 5, 'yards' => 495, 'handicap' => 8],
                    ['hole_number' => 17, 'par' => 4, 'yards' => 365, 'handicap' => 14],
                    ['hole_number' => 18, 'par' => 4, 'yards' => 405, 'handicap' => 12]
                ]
            ],
            [
                'id' => 'fallback_5',
                'name' => 'Adriatic Golf Club Cervia',
                'country' => 'Italy',
                'state' => 'Emilia-Romagna',
                'city' => 'Cervia',
                'address' => 'Via Jelenia Gora, 48015 Cervia RA',
                'latitude' => 44.2654,
                'longitude' => 12.3486,
                'phone' => '+39 0544 992786',
                'website' => 'https://www.adriaticgolf.it',
                'holes' => self::getStandardHoles(18)
            ],
            [
                'id' => 'fallback_6',
                'name' => 'Golf Club Le Fonti',
                'country' => 'Italy',
                'state' => 'Emilia-Romagna',
                'city' => 'Bologna',
                'address' => 'Via Ranzani, 13/3, 40127 Bologna BO',
                'latitude' => 44.4949,
                'longitude' => 11.3426,
                'phone' => '+39 051 412867',
                'website' => null,
                'holes' => self::getStandardHoles(9)
            ],
            [
                'id' => 'fallback_7',
                'name' => 'Rimini Golf Club',
                'country' => 'Italy',
                'state' => 'Emilia-Romagna',
                'city' => 'Rimini',
                'address' => 'Via Santa Giustina, 47923 Rimini RN',
                'latitude' => 44.0678,
                'longitude' => 12.5695,
                'phone' => '+39 0541 372030',
                'website' => 'https://www.riminigolf.it',
                'holes' => self::getStandardHoles(18)
            ],
            [
                'id' => 'fallback_8',
                'name' => 'Oasi di Magliano - I Fiordalisi Golf Club',
                'country' => 'Italy',
                'state' => 'Emilia-Romagna',
                'city' => 'Forli',
                'address' => 'Via Maglianella, 11/b, 47121 Forlì FC',
                'latitude' => 44.1833,
                'longitude' => 12.0833,
                'phone' => '+39 338 281 3694',
                'website' => 'https://www.forligolf.com',
                'holes' => self::getStandardHoles(9)
            ]
        ];
    }

    private static function getStandardHoles($count) {
        $holes = [];
        $par_sequence_18 = [4, 3, 5, 4, 3, 4, 5, 4, 4, 4, 3, 5, 4, 3, 4, 5, 4, 4];
        $par_sequence_9 = [4, 3, 5, 4, 3, 4, 5, 4, 4];

        $par_sequence = $count == 18 ? $par_sequence_18 : $par_sequence_9;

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

    public static function searchNearby($latitude, $longitude, $radius = 50) {
        $courses = self::getItalianCourses();
        $nearby = [];

        foreach ($courses as $course) {
            $distance = self::calculateDistance(
                $latitude, $longitude,
                $course['latitude'], $course['longitude']
            );

            if ($distance <= $radius) {
                $course['distance'] = $distance;
                $nearby[] = $course;
            }
        }

        // Ordina per distanza
        usort($nearby, function($a, $b) {
            return $a['distance'] <=> $b['distance'];
        });

        return $nearby;
    }

    public static function searchByName($query) {
        $courses = self::getItalianCourses();
        $results = [];

        $query_normalized = self::normalizeString($query);

        foreach ($courses as $course) {
            $name_normalized = self::normalizeString($course['name']);
            $city_normalized = self::normalizeString($course['city']);
            $state_normalized = self::normalizeString($course['state']);

            if (
                strpos($name_normalized, $query_normalized) !== false ||
                strpos($city_normalized, $query_normalized) !== false ||
                strpos($state_normalized, $query_normalized) !== false
            ) {
                $results[] = $course;
            }
        }

        return $results;
    }

    private static function normalizeString($str) {
        // Converti in lowercase
        $str = strtolower($str);

        // Rimuovi accenti
        $unwanted_array = [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'ý' => 'y', 'ÿ' => 'y',
            'ñ' => 'n', 'ç' => 'c'
        ];
        $str = strtr($str, $unwanted_array);

        return $str;
    }

    private static function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $earth_radius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earth_radius * $c;
    }
}
?>