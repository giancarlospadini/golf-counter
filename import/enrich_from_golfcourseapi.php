<?php
/**
 * Fase 3 - Enrichment da golfcourseapi.com
 *
 * Scansiona l'API golfcourseapi.com (25,697 campi) e arricchisce i nostri
 * record con dati mancanti: address, phone, website, hole data (par, yards).
 *
 * Limiti free tier: 300 req/giorno, 20 campi/pagina = 6000 campi/giorno.
 * Servono ~5 giorni per scansionare tutto il database.
 *
 * Parametri URL:
 *   ?start_page=1     - Pagina iniziale (default: 1)
 *   ?max_requests=290  - Max richieste per questa sessione (default: 290, lascia margine)
 *   ?dry_run=1         - Solo report, non modifica il DB
 *
 * Uso giornaliero:
 *   Giorno 1: ?start_page=1
 *   Giorno 2: ?start_page=291
 *   Giorno 3: ?start_page=581
 *   Giorno 4: ?start_page=871
 *   Giorno 5: ?start_page=1161
 */

require_once __DIR__ . '/ImportBase.php';
require_once __DIR__ . '/../config/app.php';

class EnrichFromGolfCourseAPI extends ImportBase {

    private $api_key;
    private $api_base;
    private $match_threshold_km = 1.0; // 1km per il match
    private $enriched = 0;
    private $holes_added = 0;
    private $no_match = 0;

    public function __construct() {
        // Rate limit: minimo 300ms tra richieste (l'API è veloce)
        parent::__construct('Enrich from GolfCourseAPI.com', 300);
        $this->api_key = AppConfig::getGolfApiKey();
        $this->api_base = AppConfig::getGolfApiBaseUrl();
    }

    public function run() {
        $this->htmlHeader();

        $start_page = max(1, (int)($_GET['start_page'] ?? 1));
        $max_requests = min(295, max(1, (int)($_GET['max_requests'] ?? 290)));
        $dry_run = isset($_GET['dry_run']) && $_GET['dry_run'] === '1';

        $this->log("Configurazione: start_page={$start_page}, max_requests={$max_requests}" . ($dry_run ? " [DRY RUN]" : ""), 'info');

        // Prima richiesta per ottenere metadata
        $first = $this->fetchPage($start_page);
        if (!$first) {
            $this->log("Errore nel recupero della prima pagina", 'error');
            $this->htmlFooter();
            return;
        }

        $total_pages = $first['metadata']['last_page'] ?? 0;
        $total_records = $first['metadata']['total_records'] ?? 0;
        $this->log("API contiene <strong>{$total_records}</strong> campi in {$total_pages} pagine", 'info');

        $end_page = min($start_page + $max_requests - 1, $total_pages);
        $this->log("Sessione: pagine {$start_page} - {$end_page} ({$max_requests} richieste)", 'info');

        // Processa la prima pagina
        $this->processPage($first['courses'] ?? [], $dry_run);
        $requests_made = 1;

        // Processa le pagine successive
        for ($page = $start_page + 1; $page <= $end_page; $page++) {
            $data = $this->fetchPage($page);
            $requests_made++;

            if (!$data || empty($data['courses'])) {
                $this->log("Pagina {$page}: nessun dato o errore", 'warning');
                continue;
            }

            $this->processPage($data['courses'], $dry_run);

            if ($requests_made % 25 === 0) {
                $pct = round(($requests_made / $max_requests) * 100, 1);
                echo "<div class='progress'>Pagina {$page}/{$end_page} - Richieste: {$requests_made}/{$max_requests} ({$pct}%) - Match: {$this->enriched} - Buche: {$this->holes_added}</div>";
                $this->flush();
            }
        }

        // Riepilogo
        echo "<hr>";
        $this->log("Richieste API effettuate: <strong>{$requests_made}</strong>", 'info');
        $this->log("Campi API analizzati: <strong>" . ($requests_made * 20) . "</strong>", 'info');
        $this->log("Match trovati e arricchiti: <strong>{$this->enriched}</strong>", 'info');
        $this->log("Buche aggiunte: <strong>{$this->holes_added}</strong>", 'info');
        $this->log("Senza match nel nostro DB: <strong>{$this->no_match}</strong>", 'info');

        // Link per prossima sessione
        $next_page = $end_page + 1;
        if ($next_page <= $total_pages) {
            echo "<div style='margin-top:20px;padding:15px;background:#2ecc71;border-radius:5px;'>";
            echo "<strong>Prossima sessione (domani):</strong> ";
            echo "<a href='?start_page={$next_page}&max_requests={$max_requests}' style='color:white;font-size:18px;'>";
            echo "?start_page={$next_page}</a>";
            echo " (pagine {$next_page}-" . min($next_page + $max_requests - 1, $total_pages) . ")";
            echo "</div>";
        } else {
            echo "<div style='margin-top:20px;padding:15px;background:#27ae60;border-radius:5px;color:white;'>";
            echo "<strong>COMPLETATO!</strong> Tutto il database golfcourseapi.com è stato scansionato.";
            echo "</div>";
        }

        $this->htmlFooter();
    }

    private function fetchPage($page) {
        $url = "{$this->api_base}/v1/courses?page={$page}";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Key ' . $this->api_key,
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code === 429) {
            $this->log("Rate limit raggiunto! Riprova domani.", 'error');
            return null;
        }

        if ($http_code !== 200) {
            $this->log("HTTP {$http_code} per pagina {$page}", 'error');
            return null;
        }

        $this->rateLimit();
        return json_decode($response, true);
    }

    private function processPage($courses, $dry_run) {
        foreach ($courses as $api_course) {
            $this->stats['processed']++;

            $lat = $api_course['location']['latitude'] ?? null;
            $lng = $api_course['location']['longitude'] ?? null;
            $name = $api_course['course_name'] ?? $api_course['club_name'] ?? '';

            if (!$lat || !$lng || !$name) {
                $this->no_match++;
                continue;
            }

            // Cerca match nel nostro DB per prossimità
            $match = $this->course_model->findDuplicateByProximity(
                $name, $lat, $lng, $this->match_threshold_km
            );

            if (!$match) {
                $this->no_match++;
                continue;
            }

            // Match trovato! Arricchisci con dati mancanti
            $updates = [];

            $address = $api_course['location']['address'] ?? '';
            if (!empty($address)) {
                $updates['address'] = $address;
            }

            if ($dry_run) {
                $this->log("MATCH: \"{$name}\" → #{$match['id']} \"{$match['name']}\"", 'info');
                $this->enriched++;
                continue;
            }

            // Aggiorna campi vuoti
            if (!empty($updates)) {
                try {
                    $this->course_model->updateFieldsIfEmpty($match['id'], $updates);
                } catch (Exception $e) {
                    // ignora errori di update
                }
            }

            // Importa dati buche se disponibili e non già presenti
            $tees = $api_course['tees'] ?? [];
            if (!empty($tees)) {
                $holes_added = $this->importHoleData($match['id'], $tees);
                if ($holes_added > 0) {
                    $this->holes_added += $holes_added;
                    $this->log("#{$match['id']} \"{$match['name']}\" + {$holes_added} buche", 'inserted');
                } else {
                    $this->log("#{$match['id']} \"{$match['name']}\" arricchito (buche già presenti)", 'updated');
                }
            } else {
                $this->log("#{$match['id']} \"{$match['name']}\" arricchito (no hole data)", 'updated');
            }

            $this->enriched++;
        }
    }

    private function importHoleData($course_id, $tees) {
        // Controlla se il corso ha già buche
        $stmt = $this->conn->prepare("SELECT COUNT(*) as cnt FROM course_holes WHERE course_id = :id");
        $stmt->execute([':id' => $course_id]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)['cnt'] > 0) {
            return 0; // Già ha dati buche
        }

        // Cerca il tee set migliore (preferisci male/championship, poi female)
        $best_tee = null;
        foreach (['male', 'female'] as $gender) {
            if (isset($tees[$gender]) && !empty($tees[$gender])) {
                // Prendi il primo tee set con holes data
                foreach ($tees[$gender] as $tee) {
                    if (!empty($tee['holes'])) {
                        $best_tee = $tee;
                        break 2;
                    }
                }
            }
        }

        if (!$best_tee || empty($best_tee['holes'])) {
            // Aggiorna almeno total_holes e par dal tee metadata
            foreach (['male', 'female'] as $gender) {
                if (isset($tees[$gender])) {
                    foreach ($tees[$gender] as $tee) {
                        if (isset($tee['number_of_holes'])) {
                            try {
                                $stmt = $this->conn->prepare("UPDATE golf_courses SET total_holes = :holes WHERE id = :id AND (total_holes IS NULL OR total_holes = 0)");
                                $stmt->execute([':holes' => $tee['number_of_holes'], ':id' => $course_id]);
                            } catch (Exception $e) {}
                            return 0;
                        }
                    }
                }
            }
            return 0;
        }

        // Inserisci hole-by-hole data
        $holes_inserted = 0;
        $stmt = $this->conn->prepare("
            INSERT INTO course_holes (course_id, hole_number, par, yards, handicap_index)
            VALUES (:course_id, :hole_number, :par, :yards, :handicap)
        ");

        foreach ($best_tee['holes'] as $i => $hole) {
            try {
                $stmt->execute([
                    ':course_id' => $course_id,
                    ':hole_number' => $i + 1,
                    ':par' => $hole['par'] ?? 4,
                    ':yards' => $hole['yardage'] ?? null,
                    ':handicap' => $hole['handicap'] ?? null,
                ]);
                $holes_inserted++;
            } catch (Exception $e) {
                // Duplicate o altro errore, skippa
            }
        }

        // Aggiorna total_holes
        if ($holes_inserted > 0) {
            try {
                $total = $best_tee['number_of_holes'] ?? $holes_inserted;
                $stmt = $this->conn->prepare("UPDATE golf_courses SET total_holes = :holes WHERE id = :id");
                $stmt->execute([':holes' => $total, ':id' => $course_id]);
            } catch (Exception $e) {}
        }

        return $holes_inserted;
    }
}

$importer = new EnrichFromGolfCourseAPI();
$importer->run();
?>
