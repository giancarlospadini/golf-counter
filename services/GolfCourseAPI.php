<?php
require_once __DIR__ . '/../config/app.php';

class GolfCourseAPI {
    private $base_url;
    private $api_key;
    private $debug = true;

    public function __construct($api_key = null) {
        $this->base_url = AppConfig::getGolfApiBaseUrl();
        $this->api_key = $api_key ?? AppConfig::getGolfApiKey();
    }

    public function searchCourses($query = '', $country = '', $state = '', $city = '', $limit = 20) {
        $params = [
            'q' => $query,
            'country' => $country,
            'state' => $state,
            'city' => $city,
            'limit' => $limit
        ];

        return $this->makeRequest('/courses', $params);
    }

    public function getCourseById($course_id) {
        return $this->makeRequest('/courses/' . $course_id);
    }

    public function searchCoursesByLocation($lat, $lng, $radius = 50, $limit = 20) {
        $params = [
            'lat' => $lat,
            'lng' => $lng,
            'radius' => $radius,
            'limit' => $limit
        ];

        return $this->makeRequest('/courses/nearby', $params);
    }

    private function makeRequest($endpoint, $params = []) {
        // Prova diversi endpoint possibili
        $possible_urls = [
            $this->base_url . $endpoint,
            $this->base_url . '/v1' . $endpoint,
            $this->base_url . '/api/v1' . $endpoint
        ];

        foreach ($possible_urls as $base_url) {
            $url = $base_url;

            if (!empty($params)) {
                $url .= '?' . http_build_query(array_filter($params));
            }

            $result = $this->curlRequest($url);

            if (!isset($result['error']) || $result['http_code'] != 404) {
                if ($this->debug) {
                    $result['debug_url'] = $url;
                }
                return $result;
            }
        }

        return ['error' => 'All API endpoints failed', 'attempted_urls' => $possible_urls];
    }

    private function curlRequest($url) {
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'User-Agent: Golf-Counter-App/1.0',
            'X-Requested-With: XMLHttpRequest'
        ];

        if ($this->api_key) {
            $headers[] = 'Authorization: Key ' . $this->api_key;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Temporaneamente per debug
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 3);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        $curl_info = curl_getinfo($ch);
        curl_close($ch);

        if ($response === false) {
            $error_msg = 'Connessione API fallita';
            if ($curl_error) {
                $error_msg .= ': ' . $curl_error;
            }
            return [
                'error' => $error_msg,
                'curl_info' => $curl_info
            ];
        }

        $data = json_decode($response, true);

        if ($http_code !== 200) {
            $error_msg = 'API non disponibile';

            // Messaggi di errore più descrittivi
            if ($http_code == 401 || $http_code == 403) {
                $error_msg = 'API richiede autenticazione (API key non configurata)';
            } elseif ($http_code == 404) {
                $error_msg = 'Endpoint API non trovato';
            } elseif ($http_code == 429) {
                $error_msg = 'Troppi richieste all\'API (rate limit)';
            } elseif ($http_code >= 500) {
                $error_msg = 'Servizio API temporaneamente non disponibile';
            }

            return [
                'error' => $error_msg,
                'http_code' => $http_code,
                'response' => $data,
                'raw_response' => $this->debug ? substr($response, 0, 500) : null,
                'url' => $this->debug ? $url : null
            ];
        }

        return $data;
    }

    public function testConnection() {
        return $this->makeRequest('/courses', ['limit' => 1]);
    }
}
?>