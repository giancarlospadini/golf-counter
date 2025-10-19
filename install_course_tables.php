<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Installazione Tabelle Golf Courses</h2>";

try {
    require_once 'config/database.php';
    $database = new Database();
    $conn = $database->getConnection();

    echo "✅ Connesso al database<br><br>";

    // SQL per creare le tabelle
    $sql_commands = [
        "CREATE TABLE IF NOT EXISTS golf_courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            external_id VARCHAR(255) UNIQUE,
            name VARCHAR(255) NOT NULL,
            country VARCHAR(100),
            state VARCHAR(100),
            city VARCHAR(100),
            address TEXT,
            latitude DECIMAL(10, 8),
            longitude DECIMAL(11, 8),
            phone VARCHAR(50),
            website VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_country (country),
            INDEX idx_state (state),
            INDEX idx_city (city),
            INDEX idx_location (latitude, longitude),
            INDEX idx_external_id (external_id)
        )",

        "CREATE TABLE IF NOT EXISTS course_holes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            hole_number INT NOT NULL,
            par INT NOT NULL,
            yards INT,
            meters INT,
            handicap_index INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (course_id) REFERENCES golf_courses(id) ON DELETE CASCADE,
            UNIQUE KEY unique_course_hole (course_id, hole_number),
            INDEX idx_course_hole (course_id, hole_number)
        )"
    ];

    // Controlla se le colonne esistono nella tabella games
    $check_columns = "SHOW COLUMNS FROM games LIKE 'course_id'";
    $stmt = $conn->prepare($check_columns);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        echo "🔧 Aggiungendo colonne alla tabella games...<br>";
        $conn->exec("ALTER TABLE games ADD COLUMN course_id INT NULL");
        $conn->exec("ALTER TABLE games ADD COLUMN course_name VARCHAR(255) NULL");
        echo "✅ Colonne aggiunte alla tabella games<br>";
    } else {
        echo "✅ Colonne course_id e course_name già esistono in games<br>";
    }

    // Controlla se le colonne esistono nella tabella scores
    $check_scores = "SHOW COLUMNS FROM scores LIKE 'hole_par'";
    $stmt = $conn->prepare($check_scores);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        echo "🔧 Aggiungendo colonne alla tabella scores...<br>";
        $conn->exec("ALTER TABLE scores ADD COLUMN hole_par INT NULL");
        $conn->exec("ALTER TABLE scores ADD COLUMN hole_yards INT NULL");
        echo "✅ Colonne aggiunte alla tabella scores<br>";
    } else {
        echo "✅ Colonne hole_par e hole_yards già esistono in scores<br>";
    }

    // Crea le tabelle
    foreach ($sql_commands as $index => $sql) {
        try {
            $conn->exec($sql);
            echo "✅ Comando " . ($index + 1) . " eseguito con successo<br>";
        } catch (PDOException $e) {
            echo "⚠️ Comando " . ($index + 1) . " già eseguito o errore: " . $e->getMessage() . "<br>";
        }
    }

    echo "<br><h3>✅ Installazione completata!</h3>";
    echo "<p>Ora puoi provare la ricerca dei campi da golf.</p>";

    // Test delle tabelle
    echo "<br><h3>Verifica Tabelle:</h3>";
    $tables = ['golf_courses', 'course_holes'];
    foreach ($tables as $table) {
        $stmt = $conn->prepare("SHOW TABLES LIKE '$table'");
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM $table");
            $count_stmt->execute();
            $count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
            echo "✅ Tabella $table esiste (contiene $count record)<br>";
        } else {
            echo "❌ Tabella $table NON esiste<br>";
        }
    }

    echo "<br><a href='select_course.php?location=1&lat=44.2007171&lng=12.0348419' style='background: #28a745; color: white; padding: 10px; text-decoration: none; border-radius: 5px;'>🌍 Testa Ricerca per Location</a>";

} catch (Exception $e) {
    echo "❌ Errore: " . $e->getMessage() . "<br>";
    echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>";
}
?>