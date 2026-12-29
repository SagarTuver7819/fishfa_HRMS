<?php
/**
 * Delete recruitment application (Admin / HR / recruitment delete permission)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/recruitment_helper.php';

requireLogin();
if (!isAdmin() && !isHR() && !canAccess('recruitment', 'delete')) {
    if (requestWantsJson()) {
        jsonResponse(['ok' => false, 'error' => 'You do not have permission to delete applications.'], 403);
    }
    redirectWithToast(app_url('recruitment/index.php'), 'You do not have permission to delete applications.', 'error');
}

$res = deleteRecruitmentApplication(requestRecordId());
if (empty($res['ok'])) {
    if (requestWantsJson()) {
        jsonResponse(['ok' => false, 'error' => (string) ($res['error'] ?? 'Delete failed.')]);
    }
    redirectWithToast(app_url('recruitment/index.php'), (string) ($res['error'] ?? 'Delete failed.'), 'error');
}

$deletedMsg = 'Application ' . (string) ($res['application_no'] ?? '') . ' deleted.';
ajaxDone($deletedMsg, '', ['reload' => false]);
redirectWithToast(app_url('recruitment/index.php'), $deletedMsg);
