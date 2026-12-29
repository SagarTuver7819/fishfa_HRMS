<?php
/**
 * Delete Custom Role (Admin)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';

requireAdmin();

$wantsJson = requestWantsJson();
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$result = deleteRole($id);
if (!$result['ok']) {
    if ($wantsJson) {
        jsonResponse(['ok' => false, 'error' => (string) ($result['error'] ?? 'Delete failed.')]);
    }
    redirectWithToast(app_url('roles/index.php'), (string) ($result['error'] ?? 'Delete failed.'), 'error');
}

if ($wantsJson) {
    jsonResponse(['ok' => true, 'message' => 'Role deleted.']);
}

redirectWithToast(app_url('roles/index.php'), 'Role deleted.');
