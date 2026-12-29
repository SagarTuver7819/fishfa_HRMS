<?php
/**
 * Save / submit employee KPI sheet (draft / hour / final)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/employee_helper.php';
require_once __DIR__ . '/../includes/kpi_helper.php';

requireLogin();
kpiModuleGuard();

$empId = (int) ($_SESSION['employee_id'] ?? 0);
if ($empId <= 0 || !isEmployee() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithToast(app_url('employee/dashboard.php'), 'Access denied.', 'error');
    exit;
}

$sheetId = (int) ($_POST['sheet_id'] ?? 0);
$action = strtolower(trim((string) ($_POST['action'] ?? 'draft')));
$ack = !empty($_POST['responsibility_ack']);
$slotIndex = (int) ($_POST['slot_index'] ?? 0);
$activities = $_POST['activity'] ?? [];
if (!is_array($activities)) {
    $activities = [];
}

$conn = getDBConnection();
ensureKpiTables($conn);
$sheet = kpiGetSheetById($sheetId, $conn);

if (!$sheet || (int) $sheet['employee_id'] !== $empId) {
    $conn->close();
    redirectWithToast(app_url('employee/kpi.php'), 'Invalid KPI sheet.', 'error');
    exit;
}

if (($sheet['kpi_date'] ?? '') !== date('Y-m-d')) {
    $conn->close();
    redirectWithToast(app_url('employee/kpi.php'), 'Only today\'s KPI can be filled.', 'error');
    exit;
}

$byIndex = [];
foreach ($activities as $idx => $text) {
    $byIndex[(int) $idx] = $text;
}

if ($action === 'hour') {
    $text = $byIndex[$slotIndex] ?? '';
    $res = kpiSubmitHour($sheetId, $slotIndex, $text, $conn);
    $conn->close();
    if (!$res['ok']) {
        redirectWithToast(app_url('employee/kpi.php'), (string) ($res['error'] ?? 'Hour submit failed'), 'error');
    }
    redirectWithToast(app_url('employee/kpi.php#slot-' . $slotIndex), 'Hour submitted.');
    exit;
}

$save = kpiSaveDraft($sheetId, $byIndex, $conn);
if (!$save['ok']) {
    $conn->close();
    redirectWithToast(app_url('employee/kpi.php'), (string) ($save['error'] ?? 'Save failed'), 'error');
    exit;
}

if ($action === 'submit') {
    $sub = kpiSubmitSheet($sheetId, $ack, $conn);
    $conn->close();
    if (!$sub['ok']) {
        redirectWithToast(app_url('employee/kpi.php'), (string) ($sub['error'] ?? 'Submit failed'), 'error');
    }
    redirectWithToast(app_url('employee/kpi.php'), 'KPI submitted.');
    exit;
}

$conn->close();
redirectWithToast(app_url('employee/kpi.php'), 'KPI saved.');
exit;
