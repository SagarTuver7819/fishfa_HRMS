<?php
/**
 * Example Master Import Excel (HTML .xls) template
 * Requires $masterKey set before include.
 */

require_once __DIR__ . '/bootstrap.php';
requireAccess('masters', 'view');

$headers = masterImportHeaders($master);
$sample = [];
foreach ($master['fields'] as $field) {
    $sample[] = masterImportSampleValue($field, $master);
}

$safeName = preg_replace('/[^A-Za-z0-9_\-]+/', '_', (string) $master['singular']);
$filename = $safeName . '_Import_Example_' . date('Ymd') . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

echo "<table border=\"1\">\n<tr>";
foreach ($headers as $h) {
    echo '<th>' . htmlspecialchars($h) . '</th>';
}
echo "</tr>\n<tr>";
foreach ($sample as $cell) {
    echo '<td>' . htmlspecialchars((string) $cell) . '</td>';
}
echo "</tr>\n</table>";
exit;
