<?php
/**
 * Fase 4.1 - Deduplicazione campi da golf
 * Trova e rimuove campi duplicati basandosi su prossimità geografica + similarità nome.
 *
 * Parametri URL:
 *   ?mode=report    - Solo report, non elimina nulla (default)
 *   ?mode=execute   - Esegue l'unione dei duplicati
 *   ?threshold=0.5  - Soglia distanza in km (default: 0.5)
 *   ?similarity=70  - Soglia similarità nome in % (default: 70)
 *
 * Strategia di merge:
 *   - Mantiene il record con più dati compilati (quality score più alto)
 *   - Trasferisce i campi mancanti dal duplicato al record principale
 *   - Elimina il duplicato
 */

require_once __DIR__ . '/ImportBase.php';

class DeduplicateCourses extends ImportBase {

    private $threshold_km;
    private $similarity_pct;
    private $duplicates_found = [];

    public function __construct() {
        parent::__construct('Deduplicazione Campi da Golf', 0);
    }

    public function run() {
        $this->htmlHeader();

        $mode = $_GET['mode'] ?? 'report';
        $this->threshold_km = isset($_GET['threshold']) ? (float)$_GET['threshold'] : 0.5;
        $this->similarity_pct = isset($_GET['similarity']) ? (int)$_GET['similarity'] : 70;

        $this->log("Modalità: <strong>" . strtoupper($mode) . "</strong>", 'info');
        $this->log("Soglia distanza: <strong>{$this->threshold_km} km</strong>", 'info');
        $this->log("Soglia similarità nome: <strong>{$this->similarity_pct}%</strong>", 'info');

        if ($mode === 'execute') {
            echo "<div class='item error'><strong>ATTENZIONE: I duplicati verranno eliminati!</strong></div>";
        } else {
            echo "<div class='item info'>Modalità report - nessuna modifica. Usa <a href='?mode=execute&threshold={$this->threshold_km}&similarity={$this->similarity_pct}'><strong>?mode=execute</strong></a> per eliminare i duplicati.</div>";
        }

        $this->flush();

        // Trova duplicati
        $this->findDuplicates();

        $total_groups = count($this->duplicates_found);
        $total_duplicates = 0;
        foreach ($this->duplicates_found as $group) {
            $total_duplicates += count($group['duplicates']);
        }

        $this->log("Trovati <strong>{$total_groups}</strong> gruppi di duplicati ({$total_duplicates} record da eliminare)", 'info');

        if ($total_groups === 0) {
            $this->log("Nessun duplicato trovato!", 'success');
            $this->htmlFooter();
            return;
        }

        // Mostra/Esegui
        foreach ($this->duplicates_found as $i => $group) {
            $this->stats['processed']++;
            $keep = $group['keep'];
            $dupes = $group['duplicates'];

            echo "<div style='background:white;padding:15px;margin:10px 0;border-left:4px solid #e74c3c;'>";
            echo "<strong>Gruppo " . ($i + 1) . ":</strong> Mantieni #{$keep['id']} \"{$keep['name']}\" ";
            echo "(score: " . ($keep['data_quality_score'] ?? '?') . ")<br>";

            foreach ($dupes as $dupe) {
                $distance = round($dupe['distance'] * 1000); // metri
                echo "<span style='color:#e74c3c;'>  ❌ Elimina #{$dupe['id']} \"{$dupe['name']}\" ";
                echo "(score: " . ($dupe['data_quality_score'] ?? '?') . ", distanza: {$distance}m, ";
                echo "similarità: {$dupe['similarity']}%)</span><br>";
            }
            echo "</div>";

            if ($mode === 'execute') {
                $this->mergeDuplicates($keep, $dupes);
            }

            $this->flush();
        }

        if ($mode === 'execute') {
            $this->log("Eliminati <strong>{$this->stats['updated']}</strong> duplicati", 'success');
        }

        $this->htmlFooter();
    }

    private function findDuplicates() {
        // Carica tutti i campi ordinati per ID
        $stmt = $this->conn->prepare("
            SELECT id, name, latitude, longitude, country, state, city, phone, website,
                   data_quality_score, data_source, osm_id
            FROM golf_courses
            WHERE latitude IS NOT NULL AND longitude IS NOT NULL
            ORDER BY id
        ");
        $stmt->execute();
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = count($courses);
        $this->log("Analizzando <strong>{$total}</strong> campi con coordinate...", 'info');

        // Set di ID già processati come duplicati
        $processed_ids = [];

        for ($i = 0; $i < $total; $i++) {
            if (($i + 1) % 500 === 0) {
                echo "<div class='progress'>Analisi: " . ($i + 1) . "/{$total}</div>";
                $this->flush();
            }

            $course = $courses[$i];

            if (isset($processed_ids[$course['id']])) {
                continue;
            }

            $group_duplicates = [];

            // Cerca duplicati solo tra i campi successivi (evita confronti doppi)
            for ($j = $i + 1; $j < $total; $j++) {
                $candidate = $courses[$j];

                if (isset($processed_ids[$candidate['id']])) {
                    continue;
                }

                // Calcolo rapido distanza approssimata (per filtrare prima della Haversine)
                $lat_diff = abs($course['latitude'] - $candidate['latitude']);
                $lng_diff = abs($course['longitude'] - $candidate['longitude']);

                // ~0.009 gradi = ~1km a latitudini medie europee
                if ($lat_diff > 0.01 || $lng_diff > 0.015) {
                    continue;
                }

                // Calcolo distanza precisa (Haversine)
                $distance = $this->haversineDistance(
                    $course['latitude'], $course['longitude'],
                    $candidate['latitude'], $candidate['longitude']
                );

                if ($distance > $this->threshold_km) {
                    continue;
                }

                // Controllo similarità nome
                $similarity = 0;
                similar_text(
                    strtolower(trim($course['name'])),
                    strtolower(trim($candidate['name'])),
                    $similarity
                );

                if ($similarity >= $this->similarity_pct) {
                    $candidate['distance'] = $distance;
                    $candidate['similarity'] = round($similarity, 1);
                    $group_duplicates[] = $candidate;
                    $processed_ids[$candidate['id']] = true;
                }
            }

            if (!empty($group_duplicates)) {
                // Decidi quale tenere: quello con quality score più alto
                $all = array_merge([$course], $group_duplicates);
                usort($all, function($a, $b) {
                    $score_a = $a['data_quality_score'] ?? 0;
                    $score_b = $b['data_quality_score'] ?? 0;
                    if ($score_a !== $score_b) return $score_b - $score_a;
                    return $a['id'] - $b['id']; // a parità, tieni il più vecchio
                });

                $keep = $all[0];
                $dupes = array_slice($all, 1);

                // Ricalcola distanza e similarità per i duplicati rispetto al record mantenuto
                foreach ($dupes as &$dupe) {
                    $dupe['distance'] = $this->haversineDistance(
                        $keep['latitude'], $keep['longitude'],
                        $dupe['latitude'], $dupe['longitude']
                    );
                    $sim = 0;
                    similar_text(strtolower($keep['name']), strtolower($dupe['name']), $sim);
                    $dupe['similarity'] = round($sim, 1);
                }
                unset($dupe);

                $this->duplicates_found[] = [
                    'keep' => $keep,
                    'duplicates' => $dupes,
                ];

                $processed_ids[$keep['id']] = true;
            }
        }
    }

    private function mergeDuplicates($keep, $duplicates) {
        foreach ($duplicates as $dupe) {
            // Trasferisci campi mancanti dal duplicato al record principale
            $fields_to_transfer = [];
            foreach (['phone', 'website', 'state', 'city', 'osm_id'] as $field) {
                if (empty($keep[$field]) && !empty($dupe[$field])) {
                    $fields_to_transfer[$field] = $dupe[$field];
                }
            }

            if (!empty($fields_to_transfer)) {
                $this->course_model->updateFieldsIfEmpty($keep['id'], $fields_to_transfer);
            }

            // Trasferisci eventuali buche
            $dupe_holes = $this->course_model->getCourseHoles($dupe['id']);
            $keep_holes = $this->course_model->getCourseHoles($keep['id']);
            if (!empty($dupe_holes) && empty($keep_holes)) {
                // Aggiorna il course_id delle buche
                $stmt = $this->conn->prepare("UPDATE course_holes SET course_id = :keep_id WHERE course_id = :dupe_id");
                $stmt->bindValue(':keep_id', $keep['id']);
                $stmt->bindValue(':dupe_id', $dupe['id']);
                $stmt->execute();
            }

            // Elimina il duplicato
            $stmt = $this->conn->prepare("DELETE FROM golf_courses WHERE id = :id");
            $stmt->bindValue(':id', $dupe['id']);
            $stmt->execute();

            $this->stats['updated']++;
        }
    }

    private function haversineDistance($lat1, $lon1, $lat2, $lon2) {
        $earth_radius = 6371; // km

        $dlat = deg2rad($lat2 - $lat1);
        $dlon = deg2rad($lon2 - $lon1);

        $a = sin($dlat / 2) * sin($dlat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dlon / 2) * sin($dlon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earth_radius * $c;
    }
}

$dedup = new DeduplicateCourses();
$dedup->run();
?>
