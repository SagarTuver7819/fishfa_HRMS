<?php
/**
 * Edit Employee — requires ?id=. Add uses add.php.
 */
require_once __DIR__ . '/../config/app.php';

$empId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($empId <= 0) {
    $qs = $_GET;
    unset($qs['id']);
    $target = 'employees/add.php';
    if ($qs) {
        $target .= '?' . http_build_query($qs);
    }
    header('Location: ' . app_url($target));
    exit;
}

$empFormMode = 'edit';
require __DIR__ . '/_form.php';
