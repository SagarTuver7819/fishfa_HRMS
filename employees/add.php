<?php
/**
 * Add Employee — opens the shared form in add mode.
 */
unset($_GET['id']);
$empFormMode = 'add';
require __DIR__ . '/_form.php';
