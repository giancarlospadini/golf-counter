<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Svuota Database</title></head><body>";
echo "<h2>Svuota Database Golf Courses</h2>";

require_once 'config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    echo "<h3>Cancellazione dati esistenti...</h3>";

    // Cancella le buche
    $stmt = $conn->prepare("DELETE FROM course_holes");
    $stmt->execute();
    $holes_deleted = $stmt->rowCount();
    echo "✅ Cancellate $holes_deleted buche<br>";

    // Cancella i campi
    $stmt = $conn->prepare("DELETE FROM golf_courses");
    $stmt->execute();
    $courses_deleted = $stmt->rowCount();
    echo "✅ Cancellati $courses_deleted campi da golf<br>";

    echo "<br><h3>Database svuotato con successo!</h3>";
    echo "<p>Ora puoi testare la ricerca e i nuovi dati verranno caricati dal sistema di fallback aggiornato.</p>";

    echo "<hr>";
    echo "<p><a href='select_course.php'>➡️ Vai alla ricerca campi</a></p>";
    echo "<p><a href='test_forli_search.php'>🔍 Test ricerca Forlì</a></p>";

} catch (Exception $e) {
    echo "❌ Errore: " . htmlspecialchars($e->getMessage());
}

echo "</body></html>";
?>
