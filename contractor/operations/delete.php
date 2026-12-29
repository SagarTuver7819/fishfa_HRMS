<?php
require_once __DIR__ . '/../_bootstrap.php';
$id = requestRecordId();
if ($id > 0) {
    $conn = getDBConnection();
    $stmt = $conn->prepare('UPDATE contractor_operation_sheets SET status = 0 WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}
ajaxDone('Rate list deleted.');
redirectWithToast(app_url('contractor/operations/index.php'), 'Rate list deleted.');
