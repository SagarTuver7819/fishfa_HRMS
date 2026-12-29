<?php
/**
 * Clear Department Head (Admin)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/department_head_helper.php';

requireDepartmentHeadsManager();

$wantsJson = requestWantsJson();
$deptId = (int) ($_POST['department_id'] ?? $_POST['id'] ?? $_GET['department_id'] ?? 0);
$result = clearDepartmentHead($deptId);
if (!$result['ok']) {
    if ($wantsJson) {
        jsonResponse(['ok' => false, 'error' => (string) ($result['error'] ?? 'Clear failed.')]);
    }
    header('Location: ' . app_url('roles/department_heads.php?msg=error&err=' . rawurlencode($result['error'] ?? 'Clear failed.')));
    exit;
}

if ($wantsJson) {
    jsonResponse(['ok' => true, 'message' => 'Department head cleared.']);
}

header('Location: ' . app_url('roles/department_heads.php?msg=cleared'));
exit;
