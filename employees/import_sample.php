<?php
/**
 * Employee Import sample — real .xlsx
 * Header + one demo row. No extra notes.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/employee_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';

requireLogin();

function employeeSampleXlsxCol($index)
{
    $index = (int) $index + 1;
    $name = '';
    while ($index > 0) {
        $index--;
        $name = chr(65 + ($index % 26)) . $name;
        $index = intdiv($index, 26);
    }
    return $name;
}

function employeeSampleXlsxEscape($value)
{
    return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/**
 * @param string[] $headers
 * @param string[] $row
 * @param string[] $mandatory
 */
function employeeSampleWriteXlsx($path, array $headers, array $row, array $mandatory)
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('ZipArchive is required to create Excel file.');
    }

    $strings = [];
    $addStr = static function ($text) use (&$strings) {
        $text = (string) $text;
        $strings[] = $text;
        return count($strings) - 1;
    };

    $headerCells = '';
    foreach ($headers as $i => $h) {
        $isReq = in_array($h, $mandatory, true);
        $label = $isReq ? ($h . ' *') : $h;
        $sid = $addStr($label);
        $style = $isReq ? 2 : 1;
        $ref = employeeSampleXlsxCol($i) . '1';
        $headerCells .= '<c r="' . $ref . '" t="s" s="' . $style . '"><v>' . $sid . '</v></c>';
    }

    $dataCells = '';
    $colsXml = '<cols>';
    foreach ($headers as $i => $h) {
        $isReq = in_array($h, $mandatory, true);
        $label = $isReq ? ($h . ' *') : $h;
        $cell = (string) ($row[$h] ?? '');
        $sid = $addStr($cell);
        $ref = employeeSampleXlsxCol($i) . '2';
        $dataCells .= '<c r="' . $ref . '" t="s"><v>' . $sid . '</v></c>';

        $len = max(
            function_exists('mb_strlen') ? mb_strlen($label, 'UTF-8') : strlen($label),
            function_exists('mb_strlen') ? mb_strlen($cell, 'UTF-8') : strlen($cell)
        );
        $width = min(48, max(12, $len + 3));
        $colNo = $i + 1;
        $colsXml .= '<col min="' . $colNo . '" max="' . $colNo . '" width="' . $width . '" customWidth="1" bestFit="1"/>';
    }
    $colsXml .= '</cols>';

    $ss = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($strings) . '" uniqueCount="' . count($strings) . '">';
    foreach ($strings as $s) {
        $ss .= '<si><t>' . employeeSampleXlsxEscape($s) . '</t></si>';
    }
    $ss .= '</sst>';

    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . $colsXml
        . '<sheetData>'
        . '<row r="1">' . $headerCells . '</row>'
        . '<row r="2">' . $dataCells . '</row>'
        . '</sheetData></worksheet>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="3">'
        . '<font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFDC2626"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="3">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="3">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
        . '</cellXfs>'
        . '</styleSheet>';

    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Could not create Excel file.');
    }
    $zip->addFromString('[Content_Types].xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>'
    );
    $zip->addFromString('_rels/.rels',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>'
    );
    $zip->addFromString('xl/workbook.xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Employees" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>'
    );
    $zip->addFromString('xl/_rels/workbook.xml.rels',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
        . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>'
    );
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->addFromString('xl/sharedStrings.xml', $ss);
    $zip->addFromString('xl/styles.xml', $styles);
    $zip->close();
}

$deptId = isset($_GET['department_id']) ? (int) $_GET['department_id'] : 0;
$deptName = '';
$omitDepartment = false;
if ($deptId > 0) {
    $dept = getDepartmentById($deptId);
    if ($dept) {
        $deptName = (string) $dept['department_name'];
        $omitDepartment = true;
    }
}

$conn = getDBConnection();
ensureEmployeesTable($conn);
ensureMasterTables($conn);

if ($deptName === '') {
    $dq = $conn->query("SELECT department_name FROM departments WHERE status = 1 ORDER BY sort_order ASC, id ASC LIMIT 1");
    if ($dq && ($dr = $dq->fetch_assoc())) {
        $deptName = (string) $dr['department_name'];
    } else {
        $deptName = 'Admin';
    }
}

$designation = 'Manager';
$ds = $conn->query("SELECT name FROM designations WHERE status = 1 ORDER BY sort_order ASC, id ASC LIMIT 1");
if ($ds && ($drow = $ds->fetch_assoc()) && trim((string) $drow['name']) !== '') {
    $designation = (string) $drow['name'];
}

$shiftName = '07:00-19:00';
$shiftType = 'Day';
$shiftTime = '07:00 - 19:00';
$sh = $conn->query("SELECT name, shift_type, start_time, end_time FROM shifts WHERE status = 1 ORDER BY id ASC LIMIT 1");
if ($sh && ($srow = $sh->fetch_assoc())) {
    $shiftName = (string) $srow['name'];
    $shiftType = (($srow['shift_type'] ?? '') === 'Night') ? 'Night' : 'Day';
    if (function_exists('formatShiftTimeRange')) {
        $range = formatShiftTimeRange($srow);
        if ($range !== '') {
            $shiftTime = $range;
        }
    }
}

$subDept = '';
$sd = $conn->prepare(
    'SELECT s.name FROM sub_departments s
     INNER JOIN departments d ON d.id = s.department_id
     WHERE s.status = 1 AND d.status = 1 AND UPPER(TRIM(d.department_name)) = UPPER(TRIM(?))
     ORDER BY s.id ASC LIMIT 1'
);
if ($sd) {
    $sd->bind_param('s', $deptName);
    $sd->execute();
    $sdRow = $sd->get_result()->fetch_assoc();
    $sd->close();
    $subDept = $sdRow ? (string) $sdRow['name'] : '';
}
$conn->close();

$headers = employeeImportHeaders($omitDepartment);
$mandatory = employeeImportMandatoryKeys($omitDepartment);

$demoMap = [
    'employee_code' => 'DEMO001',
    'employee_name' => 'DEMO EMPLOYEE',
    'father_husband_name' => 'DEMO FATHER',
    'date_of_birth' => '15-01-1995',
    'gender' => 'Male',
    'blood_group' => 'B+',
    'marital_status' => 'Married',
    'marital_remark' => '',
    'permanent_address' => 'LODHIKA GIDC, METODA, RAJKOT',
    'present_address' => 'LODHIKA GIDC, METODA, RAJKOT',
    'mobile_number' => '9876543210',
    'emergency_mobile' => '9876500000',
    'emergency_contact_name' => 'DEMO CONTACT',
    'emergency_contact_relation' => 'Father',
    'office_email' => 'demo.employee@fishfa.local',
    'office_mobile' => '9876543210',
    'aadhar_number' => '123456789012',
    'pan_number' => 'ABCDE1234F',
    'pay_type' => 'Salary',
    'main_contractor_code' => '',
    'biometric_user_id' => 'DEMO001',
    'department' => $deptName,
    'sub_department' => $subDept,
    'designation' => $designation,
    'desk_no' => 'D-101',
    'canteen_use' => 'Yes',
    'assigned_state' => '',
    'assigned_location' => '',
    'date_of_joining' => '01-04-2024',
    'date_of_exit' => '',
    'status' => 'Active',
    'shift' => $shiftName,
    'shift_type' => $shiftType,
    'shift_time' => $shiftTime,
    'pf_deduction' => 'Yes',
    'pf_start_date' => '01-04-2024',
    'pf_employee_contribution' => '1800',
    'uan_number' => '100123456789',
    'decided_salary' => '15000',
    'reporting_head' => '',
    'family_name_1' => 'DEMO SPOUSE',
    'family_relation_1' => 'Spouse',
    'family_occupation_1' => 'Homemaker',
    'family_name_2' => '',
    'family_relation_2' => '',
    'family_occupation_2' => '',
    'bank_name' => 'SBI',
    'bank_account_number' => '12345678901',
    'bank_account_number_confirm' => '12345678901',
    'ifsc_code' => 'SBIN0001234',
    'bank_branch_address' => 'METODA BRANCH, RAJKOT',
    'week_off_day' => 'Sunday',
    'week_off_benefits' => 'Yes',
    'holiday_benefits' => 'Yes',
    'overtime_benefits' => 'No',
    'extra_note' => '',
];

$safeDept = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $deptName);
$filename = $omitDepartment
    ? ('Employee_Import_' . $safeDept . '_' . date('Ymd') . '.xlsx')
    : ('Employee_Import_Sample_' . date('Ymd') . '.xlsx');

$tmp = tempnam(sys_get_temp_dir(), 'empxlsx');
if ($tmp === false) {
    die('Could not create temp file.');
}
$xlsxPath = $tmp . '.xlsx';
@unlink($tmp);

try {
    employeeSampleWriteXlsx($xlsxPath, $headers, $demoMap, $mandatory);
} catch (Throwable $e) {
    @unlink($xlsxPath);
    die(htmlspecialchars($e->getMessage()));
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . (string) filesize($xlsxPath));
header('Cache-Control: max-age=0');
readfile($xlsxPath);
@unlink($xlsxPath);
exit;
