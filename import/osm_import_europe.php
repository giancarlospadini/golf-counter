<?php
/**
 * Fase 2.1 - Import campi da golf da OpenStreetMap (Europa)
 * Usa Overpass API per scaricare campi paese per paese.
 *
 * Parametri URL:
 *   ?country=DE        - Codice ISO 3166-1 del paese (obbligatorio, o "all" per tutti)
 *   ?dry_run=1         - Solo conteggio, non inserisce nel DB
 *
 * Esempi:
 *   ?country=DE         - Importa Germania
 *   ?country=all        - Importa tutti i paesi europei mancanti (uno alla volta)
 *
 * Paesi supportati (codice ISO):
 *   DE=Germania, AT=Austria, PT=Portogallo, IE=Irlanda, NL=Paesi Bassi,
 *   BE=Belgio, SE=Svezia, NO=Norvegia, DK=Danimarca, FI=Finlandia,
 *   PL=Polonia, CZ=Rep.Ceca, HU=Ungheria, HR=Croazia, GR=Grecia,
 *   TR=Turchia, BG=Bulgaria, RO=Romania, SK=Slovacchia, SI=Slovenia,
 *   LU=Lussemburgo, IS=Islanda, EE=Estonia, LV=Lettonia, LT=Lituania
 */

require_once __DIR__ . '/ImportBase.php';

class OsmImportEurope extends ImportBase {

    // Mappa ISO -> nome paese in inglese (come usato nel DB)
    private $countries = [
        'DE' => 'Germany',
        'AT' => 'Austria',
        'PT' => 'Portugal',
        'IE' => 'Ireland',
        'NL' => 'Netherlands',
        'BE' => 'Belgium',
        'SE' => 'Sweden',
        'NO' => 'Norway',
        'DK' => 'Denmark',
        'FI' => 'Finland',
        'PL' => 'Poland',
        'CZ' => 'Czech Republic',
        'HU' => 'Hungary',
        'HR' => 'Croatia',
        'GR' => 'Greece',
        'TR' => 'Turkey',
        'BG' => 'Bulgaria',
        'RO' => 'Romania',
        'SK' => 'Slovakia',
        'SI' => 'Slovenia',
        'LU' => 'Luxembourg',
        'IS' => 'Iceland',
        'EE' => 'Estonia',
        'LV' => 'Latvia',
        'LT' => 'Lithuania',
    ];

    private $overpass_url = 'https://overpass-api.de/api/interpreter';

    public function __construct() {
        // Rate limit 5 sec tra richieste Overpass (sono query pesanti)
        parent::__construct('Import Golf Courses from OpenStreetMap', 5000);
    }

    public function run() {
        $this->htmlHeader();

        $country_code = strtoupper($_GET['country'] ?? '');
        $dry_run = isset($_GET['dry_run']) && $_GET['dry_run'] === '1';

        if (empty($country_code)) {
            $this->log("Parametro <strong>?country=XX</strong> obbligatorio. Paesi disponibili:", 'error');
            echo "<div class='item'>";
            foreach ($this->countries as $code => $name) {
                echo "<a href='?country={$code}' style='display:inline-block;margin:5px;padding:5px 10px;background:#3498db;color:white;border-radius:3px;text-decoration:none;'>{$code} - {$name}</a> ";
            }
            echo "<br><br><a href='?country=all' style='display:inline-block;margin:5px;padding:8px 15px;background:#e74c3c;color:white;border-radius:3px;text-decoration:none;font-weight:bold;'>ALL - Importa tutti</a>";
            echo "</div>";
            $this->htmlFooter();
            return;
        }

        if ($country_code === 'ALL') {
            $this->runAll($dry_run);
        } else {
            if (!isset($this->countries[$country_code])) {
                $this->log("Codice paese '{$country_code}' non riconosciuto", 'error');
                $this->htmlFooter();
                return;
            }
            $this->importCountry($country_code, $this->countries[$country_code], $dry_run);
        }

        $this->htmlFooter();
    }

    private function runAll($dry_run) {
        foreach ($this->countries as $code => $name) {
            echo "<h2>🌍 {$name} ({$code})</h2>";
            $this->flush();
            $this->importCountry($code, $name, $dry_run);
            echo "<hr>";
        }
    }

    private function importCountry($iso_code, $country_name, $dry_run) {
        $this->log("Scaricamento campi da golf da OSM per <strong>{$country_name} ({$iso_code})</strong>...", 'info');

        // Query Overpass: trova tutti i golf_course (way + relation) nel paese
        $query = <<<OVERPASS
[out:json][timeout:120];
area["ISO3166-1"="{$iso_code}"]->.country;
(
  way["leisure"="golf_course"](area.country);
  relation["leisure"="golf_course"](area.country);
);
out center tags;
OVERPASS;

        $data = $this->postJson($this->overpass_url, 'data=' . urlencode($query));

        if (isset($data['error'])) {
            $this->log("Errore Overpass API: " . $data['error'], 'error');
            if (isset($data['body'])) {
                $this->log("Dettagli: " . htmlspecialchars(substr($data['body'], 0, 300)), 'error');
            }
            return;
        }

        $elements = $data['elements'] ?? [];
        $total = count($elements);

        $this->log("Trovati <strong>{$total}</strong> campi da golf in OSM per {$country_name}", 'info');

        if ($dry_run) {
            $this->log("DRY RUN - nessun inserimento nel database", 'warning');
            return;
        }

        if ($total === 0) {
            return;
        }

        foreach ($elements as $i => $element) {
            $this->stats['processed']++;

            if (($i + 1) % 20 === 0 || $i === 0) {
                $pct = round(($i + 1) / $total * 100, 1);
                echo "<div class='progress'>Progresso: " . ($i + 1) . "/{$total} ({$pct}%)</div>";
                $this->flush();
            }

            $course_data = $this->parseOsmElement($element, $country_name);

            if (!$course_data) {
                $this->stats['skipped']++;
                continue;
            }

            // Controlla duplicato per osm_id
            $existing = $this->course_model->findByOsmId($course_data['osm_id']);
            if ($existing) {
                $this->stats['skipped']++;
                continue;
            }

            // Controlla duplicato per prossimita' + nome
            if ($course_data['latitude'] && $course_data['longitude']) {
                $duplicate = $this->course_model->findDuplicateByProximity(
                    $course_data['name'],
                    $course_data['latitude'],
                    $course_data['longitude'],
                    0.5 // 500m
                );

                if ($duplicate) {
                    // Aggiorna osm_id e campi vuoti del record esistente
                    try {
                        $this->course_model->updateFieldsIfEmpty($duplicate['id'], [
                            'osm_id' => $course_data['osm_id'],
                            'phone' => $course_data['phone'],
                            'website' => $course_data['website'],
                            'email' => $course_data['email'],
                            'state' => $course_data['state'],
                            'city' => $course_data['city'],
                            'data_source' => $course_data['data_source'],
                        ]);
                        $this->log("#{$duplicate['id']} \"{$duplicate['name']}\" - arricchito con dati OSM", 'updated');
                        $this->stats['updated']++;
                    } catch (Exception $e) {
                        $this->log("DB error update #{$duplicate['id']}: " . mb_substr($e->getMessage(), 0, 100), 'error');
                        $this->stats['errors']++;
                    }
                    continue;
                }
            }

            // Inserisci nuovo campo
            $course_data['id'] = $course_data['osm_id']; // external_id = osm_id
            try {
                $new_id = $this->course_model->saveCourse($course_data);

                if ($new_id) {
                    $this->log("Nuovo: <strong>\"{$course_data['name']}\"</strong> ({$course_data['city']}, {$course_data['state']})", 'inserted');
                    $this->stats['inserted']++;
                } else {
                    $this->log("Errore inserimento: \"{$course_data['name']}\"", 'error');
                    $this->stats['errors']++;
                }
            } catch (Exception $e) {
                $this->log("DB error per \"{$course_data['name']}\": " . mb_substr($e->getMessage(), 0, 100), 'error');
                $this->stats['errors']++;
            }
        }
    }

    private function parseOsmElement($element, $country_name) {
        $tags = $element['tags'] ?? [];
        $name = $tags['name'] ?? '';

        // Salta elementi senza nome
        if (empty($name)) {
            return null;
        }

        // Coordinate: usa 'center' per way/relation
        $lat = $element['center']['lat'] ?? $element['lat'] ?? null;
        $lng = $element['center']['lon'] ?? $element['lon'] ?? null;

        // Tipo OSM (way o relation)
        $osm_type = $element['type'] ?? 'way';
        $osm_id = "osm_{$osm_type}_{$element['id']}";

        // Estrai dati dai tag OSM
        $phone = $tags['phone'] ?? $tags['contact:phone'] ?? null;
        $website = $tags['website'] ?? $tags['contact:website'] ?? $tags['url'] ?? null;
        $email = $tags['email'] ?? $tags['contact:email'] ?? null;

        $state = $tags['addr:state'] ?? $tags['addr:province'] ?? '';
        $city = $tags['addr:city'] ?? $tags['addr:town'] ?? '';
        $address = $tags['addr:street'] ?? '';
        if (!empty($tags['addr:housenumber']) && !empty($address)) {
            $address = $tags['addr:housenumber'] . ' ' . $address;
        }
        if (!empty($tags['addr:postcode'])) {
            $address .= ', ' . $tags['addr:postcode'];
        }

        // Numero buche
        $holes = null;
        if (isset($tags['golf:holes'])) {
            $holes = (int)$tags['golf:holes'];
        } elseif (isset($tags['holes'])) {
            $holes = (int)$tags['holes'];
        }

        return [
            'name' => mb_substr($name, 0, 255),
            'country' => $country_name,
            'state' => $state ? mb_substr($state, 0, 100) : '',
            'city' => $city ? mb_substr($city, 0, 100) : '',
            'address' => $address,
            'latitude' => $lat,
            'longitude' => $lng,
            'phone' => $phone ? mb_substr($phone, 0, 50) : null,
            'website' => $website ? mb_substr($website, 0, 255) : null,
            'email' => $email ? mb_substr($email, 0, 255) : null,
            'total_holes' => $holes,
            'data_source' => 'OSM',
            'osm_id' => $osm_id,
        ];
    }
}

$importer = new OsmImportEurope();
$importer->run();
?>
