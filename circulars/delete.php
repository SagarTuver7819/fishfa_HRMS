<?php
/**
 * Delete Circular (HR / Admin)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/circular_helper.php';

requireStaff();
require_once __DIR__ . '/../includes/permission_helper.php';
requireAccess('circulars', 'delete');

$id = requestRecordId();
$result = deleteCircular($id);

if (!$result['ok']) {
    if (requestWantsJson()) {
        jsonResponse(['ok' => false, 'error' => (string) ($result['error'] ?? 'Delete failed.')]);
    }
    redirectWithToast(app_url('circulars/index.php'), (string) ($result['error'] ?? 'Delete failed.'), 'error');
}

ajaxDone('Circular deleted.');
redirectWithToast(app_url('circulars/index.php'), 'Circular deleted.');
