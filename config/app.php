<?php
/**
 * App Config - Base URL for assets & links
 * Works: local XAMPP folder, live subdomain, nested /employees /masters
 */

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/company.php';
require_once __DIR__ . '/../includes/date_helper.php';

// Timezone
$tz = env('APP_TIMEZONE', 'Asia/Kolkata');
if ($tz) {
    @date_default_timezone_set($tz);
}

if (!defined('APP_ENV')) {
    define('APP_ENV', env('APP_ENV', 'local'));
}

if (!defined('APP_URL')) {
    define('APP_URL', rtrim((string) env('APP_URL', ''), '/'));
}

/** Temporary: set true to show KPI module again. */
if (!defined('KPI_MODULE_VISIBLE')) {
    define('KPI_MODULE_VISIBLE', false);
}

function kpiModuleVisible()
{
    return defined('KPI_MODULE_VISIBLE') && KPI_MODULE_VISIBLE;
}

function kpiModuleGuard($asJson = false)
{
    if (kpiModuleVisible()) {
        return;
    }
    if ($asJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'hidden' => true, 'due' => []]);
        exit;
    }
    $home = 'dashboard.php';
    if (function_exists('usesEmployeePortal') && usesEmployeePortal()) {
        $home = 'employee/dashboard.php';
    } elseif (function_exists('isEmployee') && isEmployee()) {
        $home = 'employee/dashboard.php';
    }
    header('Location: ' . app_url($home));
    exit;
}

/**
 * Resolve APP_BASE once
 * Priority:
 *  1) .env APP_BASE_PATH (best for live subdomain / fixed folder)
 *  2) Project folder vs DOCUMENT_ROOT (works for every nested module)
 *  3) Auto-detect from SCRIPT_NAME
 */
if (!defined('APP_BASE')) {
    $base = '';
    $baseDetected = false;

    // If .env defines APP_BASE_PATH (even empty), prefer it
    if (array_key_exists('APP_BASE_PATH', $_ENV) || getenv('APP_BASE_PATH') !== false) {
        $base = rtrim(str_replace('\\', '/', (string) env('APP_BASE_PATH', '')), '/');
        if ($base === '/' || $base === '\\' || $base === '.') {
            $base = '';
        }
        $baseDetected = true;
    }

    // Local XAMPP: /fishfa_HRMS even when the page is /roles, /users, /canteen, ...
    if (!$baseDetected) {
        $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? @realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $appRoot = @realpath(dirname(__DIR__));
        if ($docRoot && $appRoot) {
            $docRootN = rtrim(str_replace('\\', '/', $docRoot), '/');
            $appRootN = rtrim(str_replace('\\', '/', $appRoot), '/');
            if (strcasecmp($appRootN, $docRootN) === 0) {
                $base = '';
                $baseDetected = true;
            } elseif (stripos($appRootN, $docRootN . '/') === 0) {
                $base = substr($appRootN, strlen($docRootN));
                $baseDetected = true;
            }
        }
    }

    if (!$baseDetected) {
        $scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

        // Any first-level app folder: /roles /users /training /canteen /employees /masters/slug ...
        $nested = 'masters|employees|contractor|payroll|hr|recruitment|leave|attendance|circulars|policies|roles|users|training|canteen|employee|employee_voice';
        if (preg_match('#^(.*?)/(?:' . $nested . ')(?:/.*)?$#', $scriptName, $m)) {
            $scriptName = ($m[1] === '' ? '/' : $m[1]);
        }

        $base = rtrim($scriptName, '/');
        if ($base === '' || $base === '\\' || $base === '.') {
            $base = '';
        }
    }

    /**
     * Live host safety (even if .env still has local values):
     * Drop XAMPP folder prefix when NOT running on localhost.
     */
    $httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $hostName = preg_replace('/:\d+$/', '', $httpHost);
    $isLocalHost = (
        $hostName === 'localhost'
        || $hostName === '127.0.0.1'
        || strpos($httpHost, 'localhost:') === 0
        || strpos($httpHost, '127.0.0.1:') === 0
    );

    if (!$isLocalHost) {
        if ($base === '/fishfa_rubber') {
            $base = '';
        }
        if (defined('APP_URL') && APP_URL !== '') {
            $urlHost = parse_url(APP_URL, PHP_URL_HOST);
            $urlPath = parse_url(APP_URL, PHP_URL_PATH);
            if ($urlHost && strcasecmp($urlHost, $hostName) === 0
                && ($urlPath === null || $urlPath === '' || $urlPath === '/')) {
                $base = '';
            }
        }
    }

    define('APP_BASE', $base);
}

/**
 * Build app URL from project-relative path
 * Example: app_url('employees/index.php?department_id=1')
 */
function app_url($path = '')
{
    $path = ltrim((string) $path, '/');
    if (APP_BASE === '') {
        return '/' . $path;
    }
    return APP_BASE . '/' . $path;
}

/**
 * Absolute URL (for emails / QR later) — optional
 */
function app_full_url($path = '')
{
    $rel = app_url($path);
    if (APP_URL !== '') {
        return APP_URL . '/' . ltrim($path, '/');
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . $rel;
}
