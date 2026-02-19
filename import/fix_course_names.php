<?php
/**
 * Fase 1.1 - Pulizia nomi errati
 * Trova campi con nomi sospetti (solo numeri, troppo corti) e li corregge
 * usando reverse geocoding per generare un nome significativo.
 *
 * Uso: visitare via browser o CLI
 *   php import/fix_course_names.php
 */

require_once __DIR__ . '/ImportBase.php';

class FixCourseNames extends ImportBase {

    public function __construct() {
        parent::__construct('Fix Course Names', 1100);
    }

    public function run() {
        $this->htmlHeader();

        // Trova campi con nomi sospetti
        $bad_courses = $this->course_model->getCoursesWithBadNames();
        $total = count($bad_courses);

        $this->log("Trovati <strong>{$total}</strong> campi con nomi sospetti", 'info');

        if ($total === 0) {
            $this->log("Nessun campo da correggere!", 'success');
            $this->htmlFooter();
            return;
        }

        foreach ($bad_courses as $i => $course) {
            $this->stats['processed']++;
            $this->logProgress($i + 1, $total);

            $old_name = $course['name'];
            $lat = $course['latitude'];
            $lng = $course['longitude'];

            if (!$lat || !$lng) {
                $this->log("#{$course['id']} \"{$old_name}\" - Nessuna coordinata, impossibile correggere", 'warning');
                $this->stats['skipped']++;
                continue;
            }

            // Reverse geocoding per ottenere contesto
            $geo = $this->reverseGeocode($lat, $lng);

            if (!$geo) {
                $this->log("#{$course['id']} \"{$old_name}\" - Reverse geocoding fallito", 'error');
                $this->stats['errors']++;
                continue;
            }

            // Genera un nome sensato
            $new_name = $this->generateName($old_name, $geo, $course['country']);

            if ($new_name === $old_name) {
                $this->log("#{$course['id']} \"{$old_name}\" - Impossibile generare nome migliore", 'skipped');
                $this->stats['skipped']++;
                continue;
            }

            // Aggiorna il nome e i campi geografici mancanti
            $updates = ['name' => $new_name];
            if (empty($course['country']) && !empty($geo['country'])) {
                $updates['country'] = $geo['country'];
            }

            $this->course_model->updateFieldsIfEmpty($course['id'], [
                'state' => $geo['state'],
                'city' => $geo['city'],
            ]);

            // Il nome lo aggiorniamo sempre (non solo se vuoto)
            $stmt = $this->conn->prepare("UPDATE golf_courses SET name = :name, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
            $stmt->bindValue(':name', $new_name);
            $stmt->bindValue(':id', $course['id']);
            $stmt->execute();

            $this->log("#{$course['id']} \"{$old_name}\" → <strong>\"{$new_name}\"</strong> ({$geo['city']}, {$geo['state']}, {$geo['country']})", 'inserted');
            $this->stats['updated']++;
        }

        $this->htmlFooter();
    }

    private function generateName($old_name, $geo, $existing_country) {
        $city = $geo['city'] ?: $geo['state'];

        if (!$city) {
            return $old_name;
        }

        // Se il nome e' solo un numero, genera "Golf Course [City]"
        if (preg_match('/^[0-9]+$/', $old_name)) {
            return "Golf Course " . $city;
        }

        // Se il nome e' troppo corto (1-2 caratteri), aggiungi la citta'
        if (mb_strlen($old_name) < 3) {
            return "Golf Course " . $city . " (" . $old_name . ")";
        }

        return $old_name;
    }
}

$fixer = new FixCourseNames();
$fixer->run();
?>
