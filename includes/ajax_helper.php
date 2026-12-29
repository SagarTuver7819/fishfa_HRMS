<?php
/**
 * AJAX / JSON helpers for form saves.
 */

if (!function_exists('requestWantsJson')) {
    function requestWantsJson(): bool
    {
        $xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        return $xhr
            || !empty($_POST['ajax'])
            || !empty($_GET['ajax'])
            || str_contains($accept, 'application/json');
    }
}

if (!function_exists('jsonResponse')) {
    function jsonResponse(array $payload, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
