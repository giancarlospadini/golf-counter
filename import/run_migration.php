<?php
/**
 * Esegue la migrazione del database: aggiunge colonne e indici mancanti.
 * Sicuro da rieseguire (controlla se colonne/indici esistono già).
 */

require_once __DIR__ . '/../config/database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<h1>Database Migration</h1><pre>";

try {
    $database = new Database();
    $conn = $database->getConnection();

    // Colonne da aggiungere
    $columns = [
        ['golf_courses', 'total_holes', 'INT NULL'],
        ['golf_courses', 'data_source', 'VARCHAR(50) NULL'],
        ['golf_courses', 'data_quality_score', 'INT NULL'],
        ['golf_courses', 'osm_id', 'VARCHAR(100) NULL'],
    ];

    foreach ($columns as [$table, $col, $definition]) {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :col
        ");
        $stmt->execute([':table' => $table, ':col' => $col]);
        $exists = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'] > 0;

        if ($exists) {
            echo "✓ Colonna {$table}.{$col} già esistente\n";
        } else {
            $conn->exec("ALTER TABLE {$table} ADD COLUMN {$col} {$definition}");
            echo "✚ Colonna {$table}.{$col} aggiunta\n";
        }
    }

    // Indici da aggiungere
    $indexes = [
        ['golf_courses', 'idx_data_source', 'data_source'],
        ['golf_courses', 'idx_osm_id', 'osm_id'],
        ['golf_courses', 'idx_quality_score', 'data_quality_score'],
    ];

    foreach ($indexes as [$table, $idx_name, $idx_cols]) {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :idx
        ");
        $stmt->execute([':table' => $table, ':idx' => $idx_name]);
        $exists = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'] > 0;

        if ($exists) {
            echo "✓ Indice {$idx_name} già esistente\n";
        } else {
            $conn->exec("ALTER TABLE {$table} ADD INDEX {$idx_name} ({$idx_cols})");
            echo "✚ Indice {$idx_name} aggiunto\n";
        }
    }

    echo "\n<strong>Migrazione completata con successo!</strong>\n";

} catch (Exception $e) {
    echo "\n<strong style='color:red'>ERRORE: " . $e->getMessage() . "</strong>\n";
}

echo "</pre>";
?>
