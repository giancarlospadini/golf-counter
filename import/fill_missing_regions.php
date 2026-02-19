<?php
/**
 * Fase 1.2 - Reverse geocoding per campi senza state/city
 * Usa Nominatim (1 req/sec) per riempire state e city mancanti.
 *
 * Parametri URL:
 *   ?offset=0     - offset di partenza (default 0)
 *   ?batch=100    - dimensione batch (default 100, max consigliato 150)
 *   ?country=Italy - filtra per paese specifico (opzionale)
 *
 * Lo script e' riprendibile: usa offset per continuare da dove si e' fermato.
 * Con batch=100, ogni esecuzione dura ~2 minuti.
 *
 * Uso:
 *   https://www.waitless.it/golf/import/fill_missing_regions.php?offset=0&batch=100
 */

require_once __DIR__ . '/ImportBase.php';

class FillMissingRegions extends ImportBase {

    public function __construct() {
        // 1100ms rate limit per Nominatim (1 req/sec + margine)
        parent::__construct('Fill Missing Regions (Reverse Geocoding)', 1100);
    }

    public function run() {
        $this->htmlHeader();

        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        $batch = isset($_GET['batch']) ? min((int)$_GET['batch'], 200) : 100;
        $country_filter = $_GET['country'] ?? '';

        // Conta totale campi senza state
        $count_sql = "SELECT COUNT(*) as total FROM golf_courses
                      WHERE (state IS NULL OR state = '') AND latitude IS NOT NULL AND longitude IS NOT NULL";
        $count_params = [];

        if ($country_filter) {
            $count_sql .= " AND country LIKE :country";
            $count_params[':country'] = '%' . $country_filter . '%';
        }

        $stmt = $this->conn->prepare($count_sql);
        foreach ($count_params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        $this->log("Totale campi senza state: <strong>{$total}</strong>", 'info');
        $this->log("Batch: offset={$offset}, limit={$batch}" . ($country_filter ? ", country={$country_filter}" : ''), 'info');
        $this->log("Tempo stimato: ~" . round($batch * 1.1 / 60, 1) . " minuti per questo batch", 'info');

        // Carica batch
        $sql = "SELECT id, name, latitude, longitude, country FROM golf_courses
                WHERE (state IS NULL OR state = '') AND latitude IS NOT NULL AND longitude IS NOT NULL";
        if ($country_filter) {
            $sql .= " AND country LIKE :country";
        }
        $sql .= " ORDER BY id LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($sql);
        if ($country_filter) {
            $stmt->bindValue(':country', '%' . $country_filter . '%');
        }
        $stmt->bindValue(':limit', $batch, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $batch_count = count($courses);
        $this->log("Caricati <strong>{$batch_count}</strong> campi per questo batch", 'info');

        if ($batch_count === 0) {
            $this->log("Nessun campo da processare!", 'success');
            $this->htmlFooter();
            return;
        }

        foreach ($courses as $i => $course) {
            $this->stats['processed']++;

            // Log progresso ogni 10 elementi per mantenere connessione attiva
            if (($i + 1) % 10 === 0 || $i === 0) {
                $pct = round(($i + 1) / $batch_count * 100, 1);
                $elapsed = round(microtime(true) - $this->start_time, 1);
                echo "<div class='progress'>Progresso: " . ($i + 1) . "/{$batch_count} ({$pct}%) - Tempo: {$elapsed}s</div>";
                $this->flush();
            }

            $geo = $this->reverseGeocode($course['latitude'], $course['longitude']);

            if (!$geo) {
                $this->log("#{$course['id']} \"{$course['name']}\" - Geocoding fallito ({$course['latitude']}, {$course['longitude']})", 'error');
                $this->stats['errors']++;
                continue;
            }

            $updates = [];
            if (!empty($geo['state'])) {
                $updates['state'] = $geo['state'];
            }
            if (!empty($geo['city'])) {
                $updates['city'] = $geo['city'];
            }
            if (empty($course['country']) && !empty($geo['country'])) {
                $updates['country'] = $geo['country'];
            }

            if (empty($updates)) {
                $this->log("#{$course['id']} \"{$course['name']}\" - Nominatim non ha restituito dati utili", 'skipped');
                $this->stats['skipped']++;
                continue;
            }

            $this->course_model->updateFieldsIfEmpty($course['id'], $updates);

            $state_str = $updates['state'] ?? '-';
            $city_str = $updates['city'] ?? '-';
            $this->log("#{$course['id']} \"{$course['name']}\" → state=\"{$state_str}\", city=\"{$city_str}\"", 'updated');
            $this->stats['updated']++;
        }

        // Link al prossimo batch
        $next_offset = $offset + $batch;
        if ($next_offset < $total) {
            $remaining = $total - $next_offset;
            $next_url = "?offset={$next_offset}&batch={$batch}" . ($country_filter ? "&country={$country_filter}" : '');
            echo "<div style='margin: 20px 0; padding: 15px; background: #3498db; border-radius: 5px;'>";
            echo "<a href='{$next_url}' style='color: white; font-size: 18px; text-decoration: none;'>";
            echo "▶ Prossimo batch ({$remaining} rimanenti) →</a></div>";
        } else {
            $this->log("Tutti i campi sono stati processati!", 'success');
        }

        $this->htmlFooter();
    }
}

$filler = new FillMissingRegions();
$filler->run();
?>
