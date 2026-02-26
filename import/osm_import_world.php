<?php
/**
 * Fase 2.2 - Import campi da golf da OpenStreetMap (Mondo)
 * Usa bounding box per evitare timeout Overpass con area query.
 *
 * Parametri URL:
 *   ?country=US        - Codice paese (obbligatorio, o "all")
 *   ?dry_run=1         - Solo conteggio
 *
 * Paesi: USA, Canada, Australia, Japan, South Korea, South Africa,
 *        New Zealand, Thailand, Malaysia, UAE, Mexico, Argentina, Brazil, Chile
 */

require_once __DIR__ . '/ImportBase.php';

class OsmImportWorld extends ImportBase {

    // Bounding box [south, west, north, east] + nome paese
    private $countries = [
        'US' => ['name' => 'United States', 'bbox' => [24.5, -125.0, 49.5, -66.9]],
        'CA' => ['name' => 'Canada', 'bbox' => [41.7, -141.0, 83.1, -52.6]],
        'AU' => ['name' => 'Australia', 'bbox' => [-44.0, 112.9, -10.0, 154.0]],
        'JP' => ['name' => 'Japan', 'bbox' => [24.0, 122.9, 45.6, 153.9]],
        'KR' => ['name' => 'South Korea', 'bbox' => [33.1, 124.6, 38.6, 131.9]],
        'ZA' => ['name' => 'South Africa', 'bbox' => [-35.0, 16.3, -22.1, 32.9]],
        'NZ' => ['name' => 'New Zealand', 'bbox' => [-47.3, 166.4, -34.4, 178.6]],
        'TH' => ['name' => 'Thailand', 'bbox' => [5.6, 97.3, 20.5, 105.6]],
        'MY' => ['name' => 'Malaysia', 'bbox' => [0.9, 99.6, 7.4, 119.3]],
        'AE' => ['name' => 'United Arab Emirates', 'bbox' => [22.6, 51.5, 26.1, 56.4]],
        'MX' => ['name' => 'Mexico', 'bbox' => [14.5, -118.4, 32.7, -86.7]],
        'AR' => ['name' => 'Argentina', 'bbox' => [-55.1, -73.6, -21.8, -53.6]],
        'BR' => ['name' => 'Brazil', 'bbox' => [-33.8, -73.9, 5.3, -34.8]],
        'CL' => ['name' => 'Chile', 'bbox' => [-55.9, -75.6, -17.5, -66.9]],
        'CN' => ['name' => 'China', 'bbox' => [18.2, 73.5, 53.6, 135.1]],
        'IN' => ['name' => 'India', 'bbox' => [6.7, 68.2, 35.5, 97.4]],
        'ID' => ['name' => 'Indonesia', 'bbox' => [-11.0, 95.0, 6.1, 141.0]],
        'PH' => ['name' => 'Philippines', 'bbox' => [4.6, 116.9, 21.1, 126.6]],
    ];

    private $overpass_url = 'https://overpass-api.de/api/interpreter';

    public function __construct() {
        parent::__construct('Import Golf Courses - World', 5000);
    }

    public function run() {
        $this->htmlHeader();

        $country_code = strtoupper($_GET['country'] ?? '');
        $dry_run = isset($_GET['dry_run']) && $_GET['dry_run'] === '1';

        if (empty($country_code)) {
            $this->showMenu();
            $this->htmlFooter();
            return;
        }

        if ($country_code === 'ALL') {
            foreach ($this->countries as $code => $info) {
                echo "<h2>{$info['name']} ({$code})</h2>";
                $this->flush();
                $this->importCountry($code, $info, $dry_run);
                echo "<hr>";
                sleep(10); // Pausa tra paesi per Overpass
            }
        } else {
            if (!isset($this->countries[$country_code])) {
                $this->log("Codice paese '{$country_code}' non supportato", 'error');
                $this->htmlFooter();
                return;
            }
            $this->importCountry($country_code, $this->countries[$country_code], $dry_run);
        }

        $this->htmlFooter();
    }

    private function showMenu() {
        $this->log("Seleziona un paese:", 'info');
        echo "<div class='item'>";
        foreach ($this->countries as $code => $info) {
            $bbox = implode(',', $info['bbox']);
            echo "<a href='?country={$code}' style='display:inline-block;margin:5px;padding:5px 10px;background:#3498db;color:white;border-radius:3px;text-decoration:none;'>{$code} - {$info['name']}</a> ";
        }
        echo "<br><br><a href='?country=all' style='display:inline-block;margin:5px;padding:8px 15px;background:#e74c3c;color:white;border-radius:3px;text-decoration:none;font-weight:bold;'>ALL - Importa tutti</a>";
        echo "</div>";
    }

    private function importCountry($code, $info, $dry_run) {
        $name = $info['name'];
        $bbox = $info['bbox']; // [south, west, north, east]

        $this->log("Scaricamento campi da golf da OSM per <strong>{$name}</strong> (bounding box)...", 'info');

        // Per paesi grandi (USA, Canada, Australia, China), dividi in sub-box
        $area_sq = ($bbox[2] - $bbox[0]) * ($bbox[3] - $bbox[1]);
        if ($area_sq > 1000) {
            $this->log("Paese grande (area {$area_sq}°²), divido in sotto-regioni...", 'info');
            $this->importLargeCountry($code, $name, $bbox, $dry_run);
            return;
        }

        $elements = $this->queryOverpass($bbox);
        if ($elements === null) return;

        $this->processElements($elements, $name, $dry_run);
    }

    private function importLargeCountry($code, $name, $bbox, $dry_run) {
        // Usa strip piu' piccoli (5°) per evitare "MySQL server has gone away"
        $lat_step = 5;
        $south = $bbox[0];
        $north = $bbox[2];
        $west = $bbox[1];
        $east = $bbox[3];

        $strip = 1;
        for ($lat = $south; $lat < $north; $lat += $lat_step) {
            $strip_north = min($lat + $lat_step, $north);
            $sub_bbox = [$lat, $west, $strip_north, $east];

            // Reconnect DB before each strip to avoid connection timeout
            $this->reconnectDb();

            $this->log("Strip {$strip}: lat {$lat} - {$strip_north}", 'info');
            $this->flush();

            $elements = $this->queryOverpass($sub_bbox);
            if ($elements !== null) {
                $this->processElements($elements, $name, $dry_run);
            }

            $strip++;
            sleep(10); // Pausa tra strip per Overpass
        }
    }

    private function queryOverpass($bbox) {
        $bbox_str = implode(',', $bbox);

        $query = <<<OVERPASS
[out:json][timeout:120];
(
  way["leisure"="golf_course"]({$bbox_str});
  relation["leisure"="golf_course"]({$bbox_str});
);
out center tags;
OVERPASS;

        $data = $this->postJson($this->overpass_url, 'data=' . urlencode($query));

        if (isset($data['error'])) {
            $this->log("Errore Overpass: " . $data['error'], 'error');
            return null;
        }

        $elements = $data['elements'] ?? [];
        $this->log("Trovati <strong>" . count($elements) . "</strong> campi in questa regione", 'info');
        return $elements;
    }

    private function processElements($elements, $country_name, $dry_run) {
        $total = count($elements);
        if ($total === 0) return;

        if ($dry_run) {
            $this->log("DRY RUN - nessun inserimento", 'warning');
            return;
        }

        foreach ($elements as $i => $element) {
            $this->stats['processed']++;

            $tags = $element['tags'] ?? [];
            $name = $tags['name'] ?? '';
            if (empty($name)) { $this->stats['skipped']++; continue; }

            $lat = $element['center']['lat'] ?? $element['lat'] ?? null;
            $lng = $element['center']['lon'] ?? $element['lon'] ?? null;
            $osm_type = $element['type'] ?? 'way';
            $osm_id = "osm_{$osm_type}_{$element['id']}";

            $phone = $tags['phone'] ?? $tags['contact:phone'] ?? null;
            $website = $tags['website'] ?? $tags['contact:website'] ?? $tags['url'] ?? null;
            $email = $tags['email'] ?? $tags['contact:email'] ?? null;
            $holes = isset($tags['golf:holes']) ? (int)$tags['golf:holes'] : (isset($tags['holes']) ? (int)$tags['holes'] : null);

            $course_data = [
                'id' => $osm_id,
                'name' => mb_substr($name, 0, 255),
                'country' => $country_name,
                'state' => mb_substr($tags['addr:state'] ?? $tags['addr:province'] ?? '', 0, 100),
                'city' => mb_substr($tags['addr:city'] ?? $tags['addr:town'] ?? '', 0, 100),
                'address' => $tags['addr:street'] ?? '',
                'latitude' => $lat,
                'longitude' => $lng,
                'phone' => $phone ? mb_substr($phone, 0, 50) : null,
                'website' => $website ? mb_substr($website, 0, 255) : null,
                'email' => $email ? mb_substr($email, 0, 255) : null,
                'total_holes' => $holes,
                'data_source' => 'OSM',
                'osm_id' => $osm_id,
            ];

            // Check duplicati
            $existing = $this->course_model->findByOsmId($osm_id);
            if ($existing) { $this->stats['skipped']++; continue; }

            if ($lat && $lng) {
                $duplicate = $this->course_model->findDuplicateByProximity($name, $lat, $lng, 0.5);
                if ($duplicate) {
                    try {
                        $this->course_model->updateFieldsIfEmpty($duplicate['id'], [
                            'osm_id' => $osm_id,
                            'phone' => $course_data['phone'],
                            'website' => $course_data['website'],
                            'email' => $course_data['email'],
                        ]);
                        $this->stats['updated']++;
                    } catch (Exception $e) {
                        $this->stats['errors']++;
                    }
                    continue;
                }
            }

            try {
                $new_id = $this->course_model->saveCourse($course_data);
                if ($new_id) {
                    $this->stats['inserted']++;
                } else {
                    $this->stats['errors']++;
                }
            } catch (Exception $e) {
                $this->log("DB error: " . mb_substr($e->getMessage(), 0, 100), 'error');
                $this->stats['errors']++;
            }

            if (($i + 1) % 50 === 0) {
                $pct = round(($i + 1) / $total * 100, 1);
                echo "<div class='progress'>Progresso: " . ($i + 1) . "/{$total} ({$pct}%)</div>";
                $this->flush();
            }

            // Reconnect DB every 500 records to avoid "MySQL server has gone away"
            if (($i + 1) % 500 === 0) {
                $this->reconnectDb();
            }
        }
    }
}

$importer = new OsmImportWorld();
$importer->run();
?>
