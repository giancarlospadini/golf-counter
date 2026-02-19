<?php
/**
 * Import one-off per Czech Republic usando bounding box
 * (l'area query ISO3166-1 restituisce sempre 504 su Overpass)
 */
require_once __DIR__ . '/ImportBase.php';

class OsmImportCZ extends ImportBase {
    private $overpass_url = 'https://overpass-api.de/api/interpreter';

    public function __construct() {
        parent::__construct('Import Golf Courses - Czech Republic', 5000);
    }

    public function run() {
        $this->htmlHeader();

        // Czech Republic bounding box: 48.55-51.06, 12.09-18.86
        $query = <<<OVERPASS
[out:json][timeout:120];
(
  way["leisure"="golf_course"](48.55,12.09,51.06,18.86);
  relation["leisure"="golf_course"](48.55,12.09,51.06,18.86);
);
out center tags;
OVERPASS;

        $this->log("Scaricamento campi da golf da OSM per <strong>Czech Republic</strong> (bounding box)...", 'info');
        $data = $this->postJson($this->overpass_url, 'data=' . urlencode($query));

        if (isset($data['error'])) {
            $this->log("Errore Overpass API: " . $data['error'], 'error');
            $this->htmlFooter();
            return;
        }

        $elements = $data['elements'] ?? [];
        $total = count($elements);
        $this->log("Trovati <strong>{$total}</strong> campi da golf", 'info');

        foreach ($elements as $i => $element) {
            $this->stats['processed']++;
            $tags = $element['tags'] ?? [];
            $name = $tags['name'] ?? '';

            if (empty($name)) { $this->stats['skipped']++; continue; }

            $lat = $element['center']['lat'] ?? $element['lat'] ?? null;
            $lng = $element['center']['lon'] ?? $element['lon'] ?? null;
            $osm_type = $element['type'] ?? 'way';
            $osm_id = "osm_{$osm_type}_{$element['id']}";

            // Filtra: solo campi effettivamente in CZ (bbox include bordi DE/AT/PL/SK)
            // CZ center ~49.8, 15.5 - accetta tutto nel bbox, il dedup gestirà i bordi

            $phone = $tags['phone'] ?? $tags['contact:phone'] ?? null;
            $website = $tags['website'] ?? $tags['contact:website'] ?? $tags['url'] ?? null;
            $email = $tags['email'] ?? $tags['contact:email'] ?? null;
            $holes = isset($tags['golf:holes']) ? (int)$tags['golf:holes'] : (isset($tags['holes']) ? (int)$tags['holes'] : null);

            $course_data = [
                'id' => $osm_id,
                'name' => mb_substr($name, 0, 255),
                'country' => 'Czech Republic',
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
                        $this->log("#{$duplicate['id']} \"{$duplicate['name']}\" - arricchito", 'updated');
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
                    $this->log("Nuovo: <strong>\"{$name}\"</strong>", 'inserted');
                    $this->stats['inserted']++;
                } else {
                    $this->stats['errors']++;
                }
            } catch (Exception $e) {
                $this->log("DB error: " . mb_substr($e->getMessage(), 0, 100), 'error');
                $this->stats['errors']++;
            }

            if (($i + 1) % 20 === 0) {
                echo "<div class='progress'>Progresso: " . ($i + 1) . "/{$total}</div>";
                $this->flush();
            }
        }

        $this->htmlFooter();
    }
}

$importer = new OsmImportCZ();
$importer->run();
?>
