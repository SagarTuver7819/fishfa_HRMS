<?php
/**
 * Revoke Employee Portal Login (Admin)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';

requireAdmin();

$wantsJson = requestWantsJson();
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$result = revokeEmployeePortalLogin($id);
if (!$result['ok']) {
    if ($wantsJson) {
        jsonResponse(['ok' => false, 'error' => (string) ($result['error'] ?? 'Revoke failed.')]);
    }
    header('Location: ' . app_url('roles/assign.php?msg=error&err=' . rawurlencode($result['error'] ?? 'Revoke failed.')));
    exit;
}

if ($wantsJson) {
    jsonResponse(['ok' => true, 'message' => 'Employee portal login removed.']);
}

header('Location: ' . app_url('roles/assign.php?msg=revoked'));
exit;
