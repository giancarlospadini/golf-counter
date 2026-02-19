<?php
/**
 * Fase 1.3 - Calcolo data quality score per tutti i campi
 * Assegna un punteggio 0-100 basato sulla completezza dei dati.
 *
 * Punteggio:
 *   Nome valido: +15
 *   Country: +10
 *   State: +10
 *   City: +10
 *   Coordinate: +15
 *   Telefono: +10
 *   Website: +10
 *   Buche: +20
 *
 * Uso: visitare via browser o CLI
 */

require_once __DIR__ . '/ImportBase.php';

class CalculateQualityScores extends ImportBase {

    public function __construct() {
        parent::__construct('Calculate Data Quality Scores', 0);
    }

    public function run() {
        $this->htmlHeader();

        // Carica tutti i campi
        $stmt = $this->conn->prepare("SELECT c.id, c.name, c.country, c.state, c.city,
            c.latitude, c.longitude, c.phone, c.website,
            (SELECT COUNT(*) FROM course_holes h WHERE h.course_id = c.id) as hole_count
            FROM golf_courses c ORDER BY c.id");
        $stmt->execute();
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = count($courses);
        $this->log("Calcolando quality score per <strong>{$total}</strong> campi", 'info');

        $update_stmt = $this->conn->prepare("UPDATE golf_courses SET data_quality_score = :score WHERE id = :id");

        $score_distribution = [
            '0-20' => 0,
            '21-40' => 0,
            '41-60' => 0,
            '61-80' => 0,
            '81-100' => 0,
        ];

        foreach ($courses as $i => $course) {
            $this->stats['processed']++;
            $this->logProgress($i + 1, $total);

            $score = $this->calculateScore($course);

            $update_stmt->bindValue(':score', $score, PDO::PARAM_INT);
            $update_stmt->bindValue(':id', $course['id'], PDO::PARAM_INT);
            $update_stmt->execute();

            // Distribuzione
            if ($score <= 20) $score_distribution['0-20']++;
            elseif ($score <= 40) $score_distribution['21-40']++;
            elseif ($score <= 60) $score_distribution['41-60']++;
            elseif ($score <= 80) $score_distribution['61-80']++;
            else $score_distribution['81-100']++;

            $this->stats['updated']++;
        }

        // Mostra distribuzione
        echo "<div class='stats'><h3>Distribuzione Quality Score</h3>";
        foreach ($score_distribution as $range => $count) {
            $pct = $total > 0 ? round($count / $total * 100, 1) : 0;
            $bar_width = $pct * 3;
            echo "<div style='margin: 5px 0;'>";
            echo "<span style='display:inline-block;width:80px;'>{$range}:</span>";
            echo "<span style='display:inline-block;width:{$bar_width}px;height:20px;background:#3498db;border-radius:3px;'></span>";
            echo " {$count} ({$pct}%)</div>";
        }
        echo "</div>";

        $this->htmlFooter();
    }

    private function calculateScore($course) {
        $score = 0;

        // Nome valido (+15): presente, non solo numeri, lunghezza >= 3
        $name = trim($course['name'] ?? '');
        if ($name && !preg_match('/^[0-9]+$/', $name) && mb_strlen($name) >= 3) {
            $score += 15;
        }

        // Country (+10)
        if (!empty(trim($course['country'] ?? ''))) {
            $score += 10;
        }

        // State (+10)
        if (!empty(trim($course['state'] ?? ''))) {
            $score += 10;
        }

        // City (+10)
        if (!empty(trim($course['city'] ?? ''))) {
            $score += 10;
        }

        // Coordinate (+15)
        if ($course['latitude'] && $course['longitude']) {
            $score += 15;
        }

        // Telefono (+10)
        if (!empty(trim($course['phone'] ?? ''))) {
            $score += 10;
        }

        // Website (+10)
        if (!empty(trim($course['website'] ?? ''))) {
            $score += 10;
        }

        // Buche (+20)
        if ($course['hole_count'] > 0) {
            $score += 20;
        }

        return $score;
    }
}

$calculator = new CalculateQualityScores();
$calculator->run();
?>
