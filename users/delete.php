<?php
/**
 * Delete Staff User (Admin)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';

requireAdmin();

$id = requestRecordId();
$result = deleteStaffUser($id);
if (!$result['ok']) {
    if (requestWantsJson()) {
        jsonResponse(['ok' => false, 'error' => (string) ($result['error'] ?? 'Delete failed.')]);
    }
    redirectWithToast(app_url('users/index.php'), (string) ($result['error'] ?? 'Delete failed.'), 'error');
}
ajaxDone('Staff user deleted.');
redirectWithToast(app_url('users/index.php'), 'Staff user deleted.');
