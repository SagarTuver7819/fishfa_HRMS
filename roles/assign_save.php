<?php
/**
 * Save Role Assignment + Employee Portal Login (Admin)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';

requireAdmin();

$wantsJson = requestWantsJson();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($wantsJson) {
        jsonResponse(['ok' => false, 'error' => 'POST required.'], 405);
    }
    header('Location: ' . app_url('roles/assign.php'));
    exit;
}

$data = [
    'user_id' => $_POST['user_id'] ?? 0,
    'employee_id' => $_POST['employee_id'] ?? 0,
    'custom_role_id' => $_POST['custom_role_id'] ?? 0,
    'username' => $_POST['username'] ?? '',
    'password' => $_POST['password'] ?? '',
    'status' => $_POST['status'] ?? 1,
    'unit_branch_id' => (int) ($_POST['unit_branch_id'] ?? 0),
];

$role = getRoleById((int) $data['custom_role_id']);
$ownUnit = $role && !empty($role['own_unit_only']);
$result = null;
if ($ownUnit && (int) $data['employee_id'] > 0) {
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        'SELECT ub.id FROM employees e
         INNER JOIN unit_branches ub ON ub.id = ? AND ub.status = 1 AND ub.company_id = e.company_id
         WHERE e.id = ? LIMIT 1'
    );
    $empId = (int) $data['employee_id'];
    $unitId = $data['unit_branch_id'];
    $stmt->bind_param('ii', $unitId, $empId);
    $stmt->execute();
    $validUnit = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();
    if (!$validUnit) {
        $result = ['ok' => false, 'error' => 'Select a unit from the employee\'s company for this role.'];
    }
}

if ($result === null) {
    $result = assignEmployeePortalLogin($data);
}
if ($result['ok'] && $ownUnit) {
    $conn = getDBConnection();
    $stmt = $conn->prepare('UPDATE employees SET unit_branch_id = ? WHERE id = ?');
    $empId = (int) $data['employee_id'];
    $unitId = $data['unit_branch_id'];
    $stmt->bind_param('ii', $unitId, $empId);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}
if (!$result['ok']) {
    if ($wantsJson) {
        jsonResponse(['ok' => false, 'error' => (string) ($result['error'] ?? 'Save failed.')]);
    }
    $_SESSION['role_assign_form'] = ['error' => $result['error'], 'data' => $data];
    $q = ((int) $data['user_id'] > 0) ? ('?id=' . (int) $data['user_id']) : ('?role_id=' . (int) $data['custom_role_id']);
    header('Location: ' . app_url('roles/assign.php' . $q));
    exit;
}

$roleId = (int) $data['custom_role_id'];
$msg = !empty($result['updated']) ? 'updated' : 'assigned';
$message = $msg === 'updated' ? 'Existing login updated with new role.' : 'Role & employee login saved.';
$redirect = app_url('roles/assign.php?role_id=' . $roleId);

if ($wantsJson) {
    jsonResponse([
        'ok' => true,
        'message' => $message,
        'redirect' => $redirect,
    ]);
}

header('Location: ' . app_url('roles/assign.php?role_id=' . $roleId . '&msg=' . $msg));
exit;
