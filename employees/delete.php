<?php
/**
 * employees/delete.php
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/employee_helper.php';
require_once __DIR__ . '/../includes/permission_helper.php';

requireLogin();

$id     = requestRecordId();
$deptId = (int) ($_POST['department_id'] ?? $_GET['department_id'] ?? 0);
requireAccess('employees', 'delete', $deptId);
$fromAll = (int) ($_POST['all'] ?? $_GET['all'] ?? 0);
$fromContractor = ((($_POST['from'] ?? $_GET['from'] ?? '') === 'contractor'));

if ($id > 0) {
    $conn = getDBConnection();
    ensureEmployeesTable($conn);
    $stmt = $conn->prepare("UPDATE employees SET status = 0 WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

ajaxDone('Employee deleted successfully.');
if ($fromContractor) {
    redirectWithToast(app_url('contractor/employees/index.php'), 'Employee deleted successfully.');
}
if ($fromAll || $deptId <= 0) {
    redirectWithToast(app_url('employees/index.php'), 'Employee deleted successfully.');
}
redirectWithToast(app_url('employees/index.php?department_id=' . $deptId), 'Employee deleted successfully.');
