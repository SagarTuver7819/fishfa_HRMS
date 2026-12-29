<?php
/**
 * Employee self-service: update own profile photo only
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/employee_helper.php';
require_once __DIR__ . '/../includes/department_head_helper.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('employee/dashboard.php'));
    exit;
}

$empId = (int) ($_SESSION['employee_id'] ?? 0);
if ($empId <= 0) {
    redirectWithToast(app_url('employee/dashboard.php'), 'Access denied.', 'error');
    exit;
}

$emp = getEmployeeById($empId);
if (!$emp) {
    redirectWithToast(app_url('employee/dashboard.php'), 'Access denied.', 'error');
    exit;
}

$redirect = app_url('employees/view.php?id=' . $empId);

try {
    ensureEmployeesTable();
    $oldPhoto = (string) ($emp['photo_file'] ?? '');
    $newPhoto = applyEmployeeDocumentUpload('photo_file', $empId, 'photo', $oldPhoto);
    if ($newPhoto === $oldPhoto) {
        redirectWithToast($redirect, 'Please choose a photo to upload.', 'error');
        exit;
    }
    $conn = getDBConnection();
    $st = $conn->prepare('UPDATE employees SET photo_file = ? WHERE id = ? LIMIT 1');
    $st->bind_param('si', $newPhoto, $empId);
    $st->execute();
    $st->close();
    $conn->close();
    redirectWithToast($redirect, 'Profile photo updated successfully.');
    exit;
} catch (Throwable $e) {
    redirectWithToast($redirect, 'Could not update photo. Use JPG, PNG or WEBP (max 5MB).', 'error');
    exit;
}
