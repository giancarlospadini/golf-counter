<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: text/plain; charset=utf-8');

$database = new Database();
$conn = $database->getConnection();

echo "=== Test Schema Migration ===\n\n";

// Check existing columns
$stmt = $conn->prepare("
    SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'golf_courses'
    ORDER BY ORDINAL_POSITION
");
$stmt->execute();
$columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "Colonne golf_courses:\n";
foreach ($columns as $col) {
    $marker = in_array($col, ['osm_id', 'data_source', 'data_quality_score', 'total_holes']) ? ' <-- NUOVA' : '';
    echo "  - {$col}{$marker}\n";
}

$missing = [];
foreach (['osm_id', 'data_source', 'data_quality_score', 'total_holes'] as $needed) {
    if (!in_array($needed, $columns)) {
        $missing[] = $needed;
    }
}

echo "\n";
if (empty($missing)) {
    echo "OK: Tutte le colonne necessarie esistono!\n";
} else {
    echo "MANCANTI: " . implode(', ', $missing) . "\n";
    echo "\nProvo ad aggiungerle...\n";

    $defs = [
        'total_holes' => 'INT NULL',
        'data_source' => 'VARCHAR(50) NULL',
        'data_quality_score' => 'INT NULL',
        'osm_id' => 'VARCHAR(100) NULL',
    ];

    foreach ($missing as $col) {
        try {
            $conn->exec("ALTER TABLE golf_courses ADD COLUMN {$col} {$defs[$col]}");
            echo "  + Aggiunta colonna {$col}\n";
        } catch (Exception $e) {
            echo "  ! Errore {$col}: " . $e->getMessage() . "\n";
        }
    }

    // Add indexes
    $indexes = [
        'idx_data_source' => 'data_source',
        'idx_osm_id' => 'osm_id',
        'idx_quality_score' => 'data_quality_score',
    ];
    foreach ($indexes as $name => $col) {
        try {
            $stmt = $conn->prepare("
                SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'golf_courses' AND INDEX_NAME = :idx
            ");
            $stmt->execute([':idx' => $name]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)['cnt'] == 0) {
                $conn->exec("ALTER TABLE golf_courses ADD INDEX {$name} ({$col})");
                echo "  + Aggiunto indice {$name}\n";
            }
        } catch (Exception $e) {
            echo "  ! Errore indice {$name}: " . $e->getMessage() . "\n";
        }
    }

    echo "\nMigrazione completata!\n";
}
?>
