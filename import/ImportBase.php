<?php
/**
 * Classe base per script di import/arricchimento dati golf courses.
 * Fornisce connessione DB, logging HTML, rate limiting, fetch HTTP.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/GolfCourse.php';

class ImportBase {
    protected $conn;
    protected $course_model;
    protected $rate_limit_ms;
    protected $last_request_time = 0;

    // Contatori
    protected $stats = [
        'inserted' => 0,
        'updated' => 0,
        'skipped' => 0,
        'errors' => 0,
        'processed' => 0,
    ];

    protected $start_time;
    protected $script_title;

    public function __construct($title = 'Import Script', $rate_limit_ms = 1100) {
        $this->script_title = $title;
        $this->rate_limit_ms = $rate_limit_ms;
        $this->start_time = microtime(true);

        set_time_limit(0);
        error_reporting(E_ALL);
        ini_set('display_errors', 1);

        $database = new Database();
        $this->conn = $database->getConnection();
        $this->ensureSchema();
        $this->course_model = new GolfCourse();
    }

    /**
     * Verifica e aggiunge colonne/indici mancanti nel DB.
     * Sicuro da rieseguire (controlla prima se esistono).
     */
    private function ensureSchema() {
        $columns = [
            ['golf_courses', 'total_holes', 'INT NULL'],
            ['golf_courses', 'data_source', 'VARCHAR(50) NULL'],
            ['golf_courses', 'data_quality_score', 'INT NULL'],
            ['golf_courses', 'osm_id', 'VARCHAR(100) NULL'],
        ];

        foreach ($columns as [$table, $col, $definition]) {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :col
            ");
            $stmt->execute([':table' => $table, ':col' => $col]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)['cnt'] == 0) {
                $this->conn->exec("ALTER TABLE {$table} ADD COLUMN {$col} {$definition}");
            }
        }

        $indexes = [
            ['golf_courses', 'idx_data_source', 'data_source'],
            ['golf_courses', 'idx_osm_id', 'osm_id'],
            ['golf_courses', 'idx_quality_score', 'data_quality_score'],
        ];

        foreach ($indexes as [$table, $idx_name, $idx_cols]) {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :idx
            ");
            $stmt->execute([':table' => $table, ':idx' => $idx_name]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)['cnt'] == 0) {
                $this->conn->exec("ALTER TABLE {$table} ADD INDEX {$idx_name} ({$idx_cols})");
            }
        }
    }

    public function htmlHeader() {
        echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>";
        echo "<title>{$this->script_title}</title>";
        echo "<style>
body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; max-width: 1200px; margin: 0 auto; }
h1 { color: #2c3e50; }
.success { color: #27ae60; }
.error { color: #e74c3c; }
.warning { color: #f39c12; }
.info { color: #3498db; }
.item { background: white; padding: 10px 15px; margin: 5px 0; border-left: 4px solid #3498db; font-size: 14px; }
.item.inserted { border-left-color: #27ae60; }
.item.updated { border-left-color: #f39c12; }
.item.skipped { border-left-color: #95a5a6; }
.item.error { border-left-color: #e74c3c; }
.stats { background: #2c3e50; color: white; padding: 15px 20px; border-radius: 5px; margin: 20px 0; }
.stats span { margin-right: 20px; }
.progress { background: #ecf0f1; padding: 8px 15px; margin: 10px 0; border-radius: 3px; font-size: 13px; }
</style></head><body>";
        echo "<h1>⛳ {$this->script_title}</h1>";
        $this->flush();
    }

    public function htmlFooter() {
        $elapsed = round(microtime(true) - $this->start_time, 1);
        echo "<div class='stats'>";
        echo "<h3>Riepilogo</h3>";
        echo "<span>✅ Inseriti: {$this->stats['inserted']}</span>";
        echo "<span>🔄 Aggiornati: {$this->stats['updated']}</span>";
        echo "<span>⏭️ Saltati: {$this->stats['skipped']}</span>";
        echo "<span>❌ Errori: {$this->stats['errors']}</span>";
        echo "<span>📊 Processati: {$this->stats['processed']}</span>";
        echo "<br><br><span>⏱️ Tempo: {$elapsed}s</span>";
        echo "</div>";
        echo "</body></html>";
    }

    protected function log($message, $type = 'info') {
        echo "<div class='item {$type}'>{$message}</div>";
        $this->flush();
    }

    protected function logProgress($current, $total) {
        if ($total > 0 && $current % 50 === 0) {
            $pct = round($current / $total * 100, 1);
            $elapsed = round(microtime(true) - $this->start_time, 1);
            echo "<div class='progress'>Progresso: {$current}/{$total} ({$pct}%) - Tempo: {$elapsed}s</div>";
            $this->flush();
        }
    }

    protected function flush() {
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }

    protected function rateLimit() {
        $now = microtime(true) * 1000;
        $diff = $now - $this->last_request_time;
        if ($diff < $this->rate_limit_ms) {
            usleep((int)(($this->rate_limit_ms - $diff) * 1000));
        }
        $this->last_request_time = microtime(true) * 1000;
    }

    protected function fetchJson($url, $headers = []) {
        $this->rateLimit();

        $default_headers = [
            'Accept: application/json',
            'User-Agent: GolfCoursesAPI/1.0 (golf-counter import script; info@waitless.it)',
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($default_headers, $headers));
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['error' => 'cURL error: ' . $error];
        }

        if ($http_code !== 200) {
            return ['error' => "HTTP {$http_code}", 'body' => substr($response, 0, 500)];
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['error' => 'JSON decode error: ' . json_last_error_msg()];
        }

        return $data;
    }

    protected function postJson($url, $postData, $headers = []) {
        $this->rateLimit();

        $default_headers = [
            'Content-Type: application/x-www-form-urlencoded',
            'User-Agent: GolfCoursesAPI/1.0 (golf-counter import script; info@waitless.it)',
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($default_headers, $headers));
        curl_setopt($ch, CURLOPT_TIMEOUT, 180);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['error' => 'cURL error: ' . $error];
        }

        if ($http_code !== 200) {
            return ['error' => "HTTP {$http_code}", 'body' => substr($response, 0, 500)];
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['error' => 'JSON decode error: ' . json_last_error_msg()];
        }

        return $data;
    }

    protected function reverseGeocode($lat, $lng) {
        $url = "https://nominatim.openstreetmap.org/reverse?lat={$lat}&lon={$lng}&format=json&zoom=10&addressdetails=1";
        $data = $this->fetchJson($url);

        if (isset($data['error'])) {
            return null;
        }

        $address = $data['address'] ?? [];

        // Nominatim usa nomi diversi per le divisioni amministrative a seconda del paese:
        // state (USA, Germany), province (Canada, Italy), region (France, Portugal),
        // state_district (Portugal, India), county (UK, Ireland)
        $state = $address['state'] ?? $address['province'] ?? $address['region']
                 ?? $address['state_district'] ?? $address['county'] ?? '';

        $city = $address['city'] ?? $address['town'] ?? $address['village']
                ?? $address['municipality'] ?? $address['hamlet'] ?? '';

        return [
            'state' => $state,
            'city' => $city,
            'country' => $address['country'] ?? '',
            'country_code' => $address['country_code'] ?? '',
        ];
    }

    /**
     * Reconnect to the database. Useful for long-running imports
     * to avoid "MySQL server has gone away" errors.
     */
    protected function reconnectDb() {
        $this->conn = null;
        $this->course_model = null;
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->course_model = new GolfCourse();
    }

    public function getStats() {
        return $this->stats;
    }
}
?>
