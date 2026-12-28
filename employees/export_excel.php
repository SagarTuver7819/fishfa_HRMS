<?php
/**
 * Export department / all employees as Excel (all columns)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/unit_scope.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/employee_helper.php';

requireLogin();

$deptId = isset($_GET['department_id']) ? (int) $_GET['department_id'] : 0;
$view   = isset($_GET['view']) && $_GET['view'] === 'exit' ? 'exit' : 'active';
$isExit = ($view === 'exit');

$conn = getDBConnection();
ensureEmployeesTable($conn);
if (function_exists('ensureMasterTables')) {
    require_once __DIR__ . '/../includes/master_helper.php';
    ensureMasterTables($conn);
}

$baseWhere = $isExit
    ? "(e.status = 0 OR (e.date_of_exit IS NOT NULL AND e.date_of_exit != '' AND e.date_of_exit != '0000-00-00'))"
    : "(e.status = 1 AND (e.date_of_exit IS NULL OR e.date_of_exit = '' OR e.date_of_exit = '0000-00-00'))";

$sql = "SELECT e.*, d.department_name,
               ast.name AS assigned_state_name,
               aloc.name AS assigned_location_name
        FROM employees e
        LEFT JOIN departments d ON d.id = e.department_id
        LEFT JOIN assigned_states ast ON ast.id = e.assigned_state_id
        LEFT JOIN assigned_locations aloc ON aloc.id = e.assigned_location_id
        WHERE $baseWhere";
$params = [];
$types = '';
if ($deptId > 0) {
    $sql .= " AND e.department_id = ?";
    $types = 'i';
    $params[] = $deptId;
}
$sql .= " ORDER BY d.department_name ASC, e.employee_code ASC";

if ($types !== '') {
    $stmt = $conn->prepare(unitScopeSql($sql));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query(unitScopeSql($sql));
    $stmt = null;
}

$deptName = 'All_Departments';
if ($deptId > 0) {
    $dept = getDepartmentById($deptId);
    if ($dept) {
        $deptName = preg_replace('/[^A-Za-z0-9]+/', '_', $dept['department_name']);
    }
}

$filePrefix = $isExit ? 'Exit_Employee_List_' : 'Dept_Employee_Report_';
$filename = $filePrefix . $deptName . '_' . date('Ymd') . '.xls';
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$headers = [
    'Sr', 'Employee Code', 'Pay Type', 'Employee Name', 'Father / Husband Name',
    'Department', 'Assigned State', 'Assigned Location', 'Designation', 'Date of Birth', 'Gender', 'Blood Group', 'Date of Joining', 'Exit Date',
    'Mobile', 'Emergency Mobile', 'Emergency Contact Name', 'Emergency Contact Relation', 'Aadhar', 'PAN',
    'Permanent Address', 'Present Address',
    'Shift Type', 'Shift Time', 'PF Deduction', 'PF Start Date', 'Employee PF Contribution', 'UAN',
    'Bank Name', 'Account Number', 'IFSC', 'Bank Branch',
    'Decided Salary', 'Reporting Person',
    'Week-off Day', 'Week-off Benefits', 'Holiday Benefits', 'Overtime Benefits', 'Canteen Use',
    'Extra Note', 'Status',
];

echo '<html><head><meta charset="UTF-8"></head><body>';
echo '<table border="1">';
echo '<tr>';
foreach ($headers as $h) {
    echo '<th>' . htmlspecialchars($h) . '</th>';
}
echo '</tr>';

$sr = 1;
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $cells = [
            $sr++,
            $row['employee_code'] ?? '',
            $row['pay_type'] ?? 'Salary',
            $row['employee_name'] ?? '',
            $row['father_husband_name'] ?? '',
            $row['department_name'] ?? '',
            $row['assigned_state_name'] ?? '',
            $row['assigned_location_name'] ?? '',
            $row['designation'] ?? '',
            formatDateDisplay($row['date_of_birth'] ?? ''),
            $row['gender'] ?? '',
            $row['blood_group'] ?? '',
            formatDateDisplay($row['date_of_joining'] ?? ''),
            formatDateDisplay($row['date_of_exit'] ?? ''),
            $row['mobile_number'] ?? '',
            $row['emergency_mobile'] ?? '',
            $row['emergency_contact_name'] ?? '',
            $row['emergency_contact_relation'] ?? '',
            $row['aadhar_number'] ?? '',
            $row['pan_number'] ?? '',
            $row['permanent_address'] ?? '',
            $row['present_address'] ?? '',
            $row['shift_type'] ?? '',
            $row['shift_time'] ?? '',
            $row['pf_deduction'] ?? '',
            formatDateDisplay($row['pf_start_date'] ?? ''),
            $row['pf_employee_contribution'] ?? '',
            $row['uan_number'] ?? '',
            $row['bank_name'] ?? '',
            $row['bank_account_number'] ?? '',
            $row['ifsc_code'] ?? '',
            $row['bank_branch_address'] ?? '',
            $row['decided_salary'] ?? '',
            $row['reporting_head'] ?? '',
            $row['week_off_day'] ?? '',
            $row['week_off_benefits'] ?? '',
            $row['holiday_benefits'] ?? '',
            $row['overtime_benefits'] ?? '',
            ($row['canteen_use'] ?? 'No') === 'Yes' ? 'Yes' : 'No',
            $row['extra_note'] ?? '',
            isEmployeeDeactive($row) ? 'Deactive' : 'Active',
        ];
        echo '<tr>';
        foreach ($cells as $c) {
            echo '<td>' . htmlspecialchars((string) $c) . '</td>';
        }
        echo '</tr>';
    }
}
echo '</table></body></html>';

if ($stmt) {
    $stmt->close();
}
$conn->close();
exit;
