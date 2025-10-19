<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>";
echo "<title>Aggiornamento Database</title>";
echo "<style>
body { font-family: Arial; padding: 20px; background: #f5f5f5; }
.success { color: green; }
.error { color: red; }
.info { color: blue; }
h2 { color: #333; }
.step { background: white; padding: 15px; margin: 10px 0; border-left: 4px solid #28a745; }
</style></head><body>";

echo "<h1>🔧 Aggiornamento Database - Supporto Media e Info Extra</h1>";

require_once 'config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    echo "<div class='step'>";
    echo "<h2>Step 1: Aggiungi colonne alla tabella golf_courses</h2>";

    $columns_to_add = [
        "photo_url VARCHAR(500) NULL",
        "logo_url VARCHAR(500) NULL",
        "description TEXT NULL",
        "facilities TEXT NULL",
        "rating DECIMAL(3,2) NULL",
        "green_fee_min DECIMAL(10,2) NULL",
        "green_fee_max DECIMAL(10,2) NULL",
        "opening_hours VARCHAR(255) NULL",
        "email VARCHAR(255) NULL"
    ];

    foreach ($columns_to_add as $column) {
        $column_name = explode(' ', $column)[0];

        // Verifica se la colonna esiste già
        $stmt = $conn->prepare("SHOW COLUMNS FROM golf_courses LIKE '$column_name'");
        $stmt->execute();

        if ($stmt->rowCount() == 0) {
            try {
                $conn->exec("ALTER TABLE golf_courses ADD COLUMN $column");
                echo "<p class='success'>✅ Aggiunta colonna: $column_name</p>";
            } catch (Exception $e) {
                echo "<p class='error'>❌ Errore aggiunta $column_name: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p class='info'>ℹ️ Colonna $column_name già esistente</p>";
        }
    }
    echo "</div>";

    echo "<div class='step'>";
    echo "<h2>Step 2: Crea tabella course_photos</h2>";

    $sql_photos = "CREATE TABLE IF NOT EXISTS course_photos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NOT NULL,
        photo_url VARCHAR(500) NOT NULL,
        caption VARCHAR(255) NULL,
        is_primary BOOLEAN DEFAULT FALSE,
        display_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES golf_courses(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        $conn->exec($sql_photos);
        echo "<p class='success'>✅ Tabella course_photos creata</p>";
    } catch (Exception $e) {
        echo "<p class='info'>ℹ️ Tabella course_photos già esistente</p>";
    }
    echo "</div>";

    echo "<div class='step'>";
    echo "<h2>Step 3: Crea tabella course_reviews</h2>";

    $sql_reviews = "CREATE TABLE IF NOT EXISTS course_reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NOT NULL,
        user_name VARCHAR(100) NOT NULL,
        rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        comment TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES golf_courses(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        $conn->exec($sql_reviews);
        echo "<p class='success'>✅ Tabella course_reviews creata</p>";
    } catch (Exception $e) {
        echo "<p class='info'>ℹ️ Tabella course_reviews già esistente</p>";
    }
    echo "</div>";

    echo "<div class='step'>";
    echo "<h2>Step 4: Crea indici per performance</h2>";

    $indices = [
        "CREATE INDEX idx_course_rating ON golf_courses(rating)",
        "CREATE INDEX idx_photos_course ON course_photos(course_id)",
        "CREATE INDEX idx_reviews_course ON course_reviews(course_id)"
    ];

    foreach ($indices as $index_sql) {
        try {
            $conn->exec($index_sql);
            echo "<p class='success'>✅ Indice creato</p>";
        } catch (Exception $e) {
            echo "<p class='info'>ℹ️ Indice già esistente</p>";
        }
    }
    echo "</div>";

    echo "<div class='step'>";
    echo "<h2>✅ Aggiornamento Completato!</h2>";
    echo "<p>Il database è stato aggiornato con successo.</p>";
    echo "<p>Ora puoi aggiungere foto, descrizioni, recensioni e altre informazioni ai campi da golf.</p>";
    echo "</div>";

    echo "<hr>";
    echo "<p><a href='admin/index.php'>➡️ Vai al Pannello Admin</a></p>";

} catch (Exception $e) {
    echo "<div class='error'>";
    echo "<h2>❌ Errore</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "</body></html>";
?>
