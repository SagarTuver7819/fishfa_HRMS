<?php
/**
 * Holiday save — redirect back to department scope when applicable
 */
$masterKey = 'holidays';
require_once __DIR__ . '/../_core/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (requestWantsJson()) {
        jsonResponse(['ok' => false, 'error' => 'POST required.'], 405);
    }
    header('Location: ' . $masterListUrl);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$returnDeptId = (int) ($_POST['return_department_id'] ?? 0);
$data = collectMasterPostData($master, $_POST);

$error = validateMasterData($master, $data);
if ($error !== '') {
    ajaxStop(htmlspecialchars($error) . ' <a href="javascript:history.back()">Go Back</a>');
}

// From / To date range for Holiday type
$type = (string) ($data['holiday_type'] ?? 'Holiday');
$from = $data['holiday_date'] ?? null;
$to = $data['holiday_to_date'] ?? null;
if ($type === 'Holiday') {
    if ($from === null || $from === '') {
        ajaxStop('From Date is required for Holiday type. <a href="javascript:history.back()">Go Back</a>');
    }
    if ($to === null || $to === '') {
        $to = $from;
    }
    if ($to < $from) {
        ajaxStop('To Date cannot be before From Date. <a href="javascript:history.back()">Go Back</a>');
    }
    $data['holiday_date'] = $from;
    $data['holiday_to_date'] = $to;
} else {
    // Week-Off: dates optional
    if (($to === null || $to === '') && $from) {
        $data['holiday_to_date'] = $from;
    }
}

// 0 / empty = All Departments
$deptId = (int) ($data['department_id'] ?? 0);
$data['department_id'] = $deptId;

$result = saveMasterRow($master, $data, $id);
if (!$result['ok']) {
    ajaxStop('Save failed: ' . htmlspecialchars($result['error']) . ' <a href="javascript:history.back()">Go Back</a>');
}

$savedId = (int) $result['id'];
if ($savedId > 0 && $deptId === 0) {
    $conn = getDBConnection();
    $up = $conn->prepare('UPDATE holidays SET department_id = NULL WHERE id = ?');
    $up->bind_param('i', $savedId);
    $up->execute();
    $up->close();
    $conn->close();
}

$ajaxRedir = app_url('masters/holidays/index.php' . ($returnDeptId > 0 ? ('?department_id=' . $returnDeptId) : ''));
$message = $id > 0 ? 'Holiday updated successfully.' : 'Holiday added successfully.';
ajaxDone($message, $ajaxRedir);
redirectWithToast($ajaxRedir, $message);
