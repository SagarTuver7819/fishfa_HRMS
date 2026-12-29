<?php
/**
 * Shared Master Soft Delete
 * Requires $masterKey set before include.
 */

require_once __DIR__ . '/bootstrap.php';

$id = requestRecordId();
if ($id > 0) {
    softDeleteMasterRow($master['table'], $id);
}

ajaxDone($master['singular'] . ' deleted successfully.');
redirectWithToast($masterListUrl, $master['singular'] . ' deleted successfully.');
