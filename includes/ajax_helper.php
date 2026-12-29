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

if (!function_exists('ajaxPlainError')) {
    function ajaxPlainError(string $message): string
    {
        $text = trim(html_entity_decode(strip_tags($message), ENT_QUOTES, 'UTF-8'));
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        $text = preg_replace('/\s*(Go Back|Back|Login)\s*$/i', '', $text) ?? $text;
        $text = trim($text, " \t.");
        if ($text !== '' && !preg_match('/[.!?]$/', $text)) {
            $text .= '.';
        }
        return $text !== '' ? $text : 'Something went wrong.';
    }
}

if (!function_exists('ajaxStop')) {
    function ajaxStop(string $message): void
    {
        if (requestWantsJson()) {
            jsonResponse(['ok' => false, 'error' => ajaxPlainError($message)]);
        }
        die($message);
    }
}

if (!function_exists('ajaxDone')) {
    function ajaxDone(string $message, string $redirect = '', array $extra = []): void
    {
        if (!requestWantsJson()) {
            return;
        }
        $payload = array_merge(['ok' => true, 'message' => $message], $extra);
        if ($redirect !== '') {
            $payload['redirect'] = $redirect;
        }
        jsonResponse($payload);
    }
}

if (!function_exists('requestRecordId')) {
    function requestRecordId(): int
    {
        return (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
    }
}

if (!function_exists('setFlashToast')) {
    function setFlashToast(string $message, string $type = 'success'): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash_toast'] = [
            'message' => $message,
            'type' => $type === 'error' ? 'error' : 'success',
        ];
    }
}

if (!function_exists('takeFlashToast')) {
    function takeFlashToast(): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['flash_toast']) || !is_array($_SESSION['flash_toast'])) {
            return null;
        }
        $flash = $_SESSION['flash_toast'];
        unset($_SESSION['flash_toast']);
        $message = trim((string) ($flash['message'] ?? ''));
        if ($message === '') {
            return null;
        }
        return [
            'message' => $message,
            'type' => (($flash['type'] ?? 'success') === 'error') ? 'error' : 'success',
        ];
    }
}

if (!function_exists('redirectWithToast')) {
    function redirectWithToast(string $url, string $message, string $type = 'success'): void
    {
        setFlashToast($message, $type);
        header('Location: ' . $url);
        exit;
    }
}
