<?php
/**
 * Shared Master Save handler
 * Requires $masterKey set before include.
 */

require_once __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (requestWantsJson()) {
        jsonResponse(['ok' => false, 'error' => 'POST required.'], 405);
    }
    header('Location: ' . $masterListUrl);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$data = collectMasterPostData($master, $_POST);
$error = validateMasterData($master, $data);

if ($error !== '') {
    ajaxStop(htmlspecialchars($error) . ' <a href="javascript:history.back()">Go Back</a>');
}

$result = saveMasterRow($master, $data, $id);

if (!$result['ok']) {
    ajaxStop('Save failed: ' . htmlspecialchars($result['error']) . ' <a href="javascript:history.back()">Go Back</a>');
}

$message = $master['singular'] . ($id > 0 ? ' updated successfully.' : ' added successfully.');
ajaxDone($message, $masterListUrl);
redirectWithToast($masterListUrl, $message);
