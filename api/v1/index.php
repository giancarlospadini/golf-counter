<?php
/**
 * Golf Courses API v1 - Documentation
 */

header('Content-Type: application/json; charset=utf-8');

$docs = [
    'api_name' => 'Golf Courses API',
    'version' => '1.0',
    'description' => 'RESTful API per accedere al database di 3400+ campi da golf mondiali',
    'base_url' => 'https://www.waitless.it/golf/api/v1/',
    'endpoints' => [
        [
            'method' => 'GET',
            'path' => '/courses',
            'description' => 'Cerca campi da golf',
            'parameters' => [
                'q' => 'Ricerca testuale (nome, città, indirizzo)',
                'country' => 'Filtra per paese (es. Italy)',
                'state' => 'Filtra per regione (es. Lazio, Toscana)',
                'city' => 'Filtra per città (es. Roma, Firenze)',
                'limit' => 'Numero massimo risultati (default: 50)'
            ],
            'example' => '/courses?q=Roma&limit=10'
        ],
        [
            'method' => 'GET',
            'path' => '/courses',
            'description' => 'Cerca campi vicini a coordinate GPS',
            'parameters' => [
                'lat' => 'Latitudine (richiesto)',
                'lng' => 'Longitudine (richiesto)',
                'radius' => 'Raggio in km (default: 50)',
                'limit' => 'Numero massimo risultati (default: 50)'
            ],
            'example' => '/courses?lat=41.9028&lng=12.4964&radius=30'
        ],
        [
            'method' => 'GET',
            'path' => '/courses',
            'description' => 'Ottieni dettagli campo specifico',
            'parameters' => [
                'id' => 'ID del campo (richiesto)'
            ],
            'example' => '/courses?id=1'
        ],
        [
            'method' => 'GET',
            'path' => '/stats',
            'description' => 'Statistiche database',
            'parameters' => [],
            'example' => '/stats'
        ]
    ],
    'response_format' => [
        'success' => 'boolean - true se richiesta OK',
        'status' => 'int - HTTP status code',
        'message' => 'string - Messaggio descrittivo',
        'data' => 'object/array - Dati richiesti'
    ],
    'examples' => [
        'search_by_city' => 'https://www.waitless.it/golf/api/v1/courses.php?city=Roma',
        'search_by_country' => 'https://www.waitless.it/golf/api/v1/courses.php?country=Spain&limit=10',
        'search_by_region' => 'https://www.waitless.it/golf/api/v1/courses.php?state=Toscana',
        'search_nearby' => 'https://www.waitless.it/golf/api/v1/courses.php?lat=45.4642&lng=9.1900&radius=50',
        'get_course' => 'https://www.waitless.it/golf/api/v1/courses.php?id=1',
        'get_stats' => 'https://www.waitless.it/golf/api/v1/stats.php'
    ]
];

echo json_encode($docs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>
