<?php
/**
 * Save interview result / status
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/recruitment_helper.php';

requireLogin();
if (!isAdmin() && !isHR() && !(function_exists('isStaffUser') && isStaffUser()) && !canAccess('recruitment', 'edit')) {
    if (requestWantsJson()) {
        jsonResponse(['ok' => false, 'error' => 'You cannot update this interview.'], 403);
    }
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (requestWantsJson()) {
        jsonResponse(['ok' => false, 'error' => 'POST required.'], 405);
    }
    header('Location: ' . app_url('recruitment/interviews.php'));
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$res = saveRecruitmentInterviewUpdate($id, [
    'status' => $_POST['status'] ?? '',
    'interview_mode' => $_POST['interview_mode'] ?? '',
    'interview_date' => $_POST['interview_date'] ?? '',
    'offer_department' => $_POST['offer_department'] ?? '',
    'offer_post' => $_POST['offer_post'] ?? '',
    'awaited_with' => $_POST['awaited_with'] ?? '',
    'not_selected_reason' => $_POST['not_selected_reason'] ?? '',
    'hr_remarks' => $_POST['hr_remarks'] ?? '',
], (int) ($_SESSION['user_id'] ?? 0));

if (empty($res['ok'])) {
    if (requestWantsJson()) {
        jsonResponse(['ok' => false, 'error' => (string) ($res['error'] ?? 'Update failed')]);
    }
    redirectWithToast(app_url('recruitment/interview.php?id=' . $id), (string) ($res['error'] ?? 'Update failed'), 'error');
}

ajaxDone('Interview status updated.');
redirectWithToast(app_url('recruitment/interview.php?id=' . $id), 'Interview status updated.');
