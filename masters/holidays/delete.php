<?php
$masterKey = 'holidays';
require_once __DIR__ . '/../_core/bootstrap.php';

$id = requestRecordId();
$returnDeptId = (int) ($_POST['department_id'] ?? $_GET['department_id'] ?? 0);
if ($id > 0) {
    softDeleteMasterRow($master['table'], $id);
}

$redir = app_url('masters/holidays/index.php' . ($returnDeptId > 0 ? ('?department_id=' . $returnDeptId) : ''));
ajaxDone('Holiday deleted successfully.');
redirectWithToast($redir, 'Holiday deleted successfully.');
