<?php
require_once __DIR__ . '/../_bootstrap.php';

$id = requestRecordId();
if ($id > 0) {
    $conn = getDBConnection();
    $stmt = $conn->prepare('UPDATE contractor_grades SET status = 0 WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}
ajaxDone('Grade deleted.');
redirectWithToast(app_url('contractor/grades/index.php'), 'Grade deleted.');
