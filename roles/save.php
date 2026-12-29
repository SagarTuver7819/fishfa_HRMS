<?php
/**
 * Save Custom Role (Admin)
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
    header('Location: ' . app_url('roles/index.php'));
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$data = [
    'name' => $_POST['name'] ?? '',
    'code' => $_POST['code'] ?? '',
    'description' => $_POST['description'] ?? '',
    'status' => $_POST['status'] ?? 1,
    'see_all_companies' => !empty($_POST['see_all_companies']) ? 1 : 0,
    'own_unit_only' => !empty($_POST['own_unit_only']) ? 1 : 0,
];

$result = saveRole($data, $id);
if (!$result['ok']) {
    if ($wantsJson) {
        jsonResponse(['ok' => false, 'error' => (string) ($result['error'] ?? 'Save failed.')]);
    }
    $_SESSION['role_form'] = ['error' => $result['error'], 'data' => $data];
    $q = $id > 0 ? ('?id=' . $id) : '';
    header('Location: ' . app_url('roles/edit.php' . $q));
    exit;
}

$msg = $id > 0 ? 'updated' : 'added';
$newId = (int) ($result['id'] ?? $id);
$redirect = $id <= 0
    ? app_url('roles/permissions.php?role_id=' . $newId)
    : app_url('roles/index.php');
$message = $id > 0 ? 'Role updated.' : 'Role created.';

if ($wantsJson) {
    jsonResponse([
        'ok' => true,
        'message' => $message,
        'redirect' => $redirect,
        'id' => $newId,
    ]);
}

if ($id <= 0) {
    header('Location: ' . app_url('roles/permissions.php?role_id=' . $newId . '&msg=added'));
    exit;
}
header('Location: ' . app_url('roles/index.php?msg=' . $msg));
exit;
