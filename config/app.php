<?php
class AppConfig {
    // Golf Course API Configuration
    const GOLF_API_KEY = 'RXVL3UFBVRZLXZ63JACPWF2YLA';
    const GOLF_API_BASE_URL = 'https://api.golfcourseapi.com';

    public static function getGolfApiKey() {
        return self::GOLF_API_KEY;
    }

    public static function getGolfApiBaseUrl() {
        return self::GOLF_API_BASE_URL;
    }

    public static function getBaseUrl() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $path = dirname($_SERVER['PHP_SELF']);

        // Rimuovi trailing slash se presente
        $path = rtrim($path, '/');

        return $protocol . '://' . $host . $path;
    }

    public static function getFullUrl($page) {
        return self::getBaseUrl() . '/' . ltrim($page, '/');
    }
}
?>