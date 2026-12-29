<?php
/**
 * Delete Policy (HR / Admin)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/policy_helper.php';

requireStaff();
require_once __DIR__ . '/../includes/permission_helper.php';
requireAccess('policies', 'delete');

$id = requestRecordId();
$result = deletePolicy($id);

if (!$result['ok']) {
    if (requestWantsJson()) {
        jsonResponse(['ok' => false, 'error' => (string) ($result['error'] ?? 'Delete failed.')]);
    }
    redirectWithToast(app_url('policies/index.php'), (string) ($result['error'] ?? 'Delete failed.'), 'error');
}

ajaxDone('Policy deleted.');
redirectWithToast(app_url('policies/index.php'), 'Policy deleted.');


