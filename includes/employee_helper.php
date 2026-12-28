<?php
/**
 * Employee Helper Functions
 * Easy reusable functions for Join Employee module.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/unit_scope.php';
require_once __DIR__ . '/text_case.php';
require_once __DIR__ . '/company_helper.php';

/**
 * Make sure employees table exists (safe for first run)
 */
function ensureEmployeesTable($conn = null)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }

    ensureCompaniesSchema($conn);

    $conn->query("CREATE TABLE IF NOT EXISTS employees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_code VARCHAR(30) NOT NULL UNIQUE,
        department_id INT NOT NULL,
        employee_name VARCHAR(150) NOT NULL,
        father_husband_name VARCHAR(150) DEFAULT NULL,
        permanent_address TEXT,
        present_address TEXT,
        mobile_number VARCHAR(15) DEFAULT NULL,
        emergency_mobile VARCHAR(15) DEFAULT NULL,
        emergency_contact_name VARCHAR(150) DEFAULT NULL,
        emergency_contact_relation VARCHAR(100) DEFAULT NULL,
        aadhar_number VARCHAR(20) DEFAULT NULL,
        pan_number VARCHAR(20) DEFAULT NULL,
        date_of_birth DATE DEFAULT NULL,
        designation VARCHAR(100) DEFAULT NULL,
        date_of_joining DATE DEFAULT NULL,
        shift_type ENUM('Day', 'Night') DEFAULT 'Day',
        shift_time VARCHAR(50) DEFAULT NULL,
        pf_deduction ENUM('Yes', 'No') DEFAULT 'No',
        uan_number VARCHAR(30) DEFAULT NULL,
        bank_name VARCHAR(100) DEFAULT NULL,
        bank_account_number VARCHAR(40) DEFAULT NULL,
        ifsc_code VARCHAR(20) DEFAULT NULL,
        bank_branch_address TEXT,
        decided_salary DECIMAL(12, 2) DEFAULT NULL,
        reporting_head VARCHAR(150) DEFAULT NULL,
        extra_note TEXT,
        week_off_day VARCHAR(30) DEFAULT NULL,
        week_off_benefits ENUM('Yes', 'No') DEFAULT 'No',
        holiday_benefits ENUM('Yes', 'No') DEFAULT 'No',
        overtime_benefits ENUM('Yes', 'No') DEFAULT 'No',
        status TINYINT(1) NOT NULL DEFAULT 1,
        created_by INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_employees_department (department_id),
        INDEX idx_employees_name (employee_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    ensureEmployeeColumn($conn, 'pay_type', "pay_type ENUM('Salary','Jobwork','ContractorMain') NOT NULL DEFAULT 'Salary' AFTER designation");
    ensureEmployeePayTypeEnum($conn);
    ensureEmployeeColumn($conn, 'aadhar_file', "aadhar_file VARCHAR(255) DEFAULT NULL AFTER aadhar_number");
    ensureEmployeeColumn($conn, 'pan_file', "pan_file VARCHAR(255) DEFAULT NULL AFTER pan_number");
    employeeEnsureDepartmentNullable($conn);
    ensureEmployeeColumn($conn, 'import_source', "import_source VARCHAR(30) DEFAULT NULL");
    ensureEmployeeColumn($conn, 'sub_department_id', "sub_department_id INT DEFAULT NULL AFTER department_id");
    ensureEmployeeColumn($conn, 'main_contractor_id', "main_contractor_id INT DEFAULT NULL AFTER pay_type");
    ensureEmployeeColumn($conn, 'date_of_exit', "date_of_exit DATE DEFAULT NULL AFTER date_of_joining");
    ensureEmployeeColumn($conn, 'office_email', "office_email VARCHAR(150) DEFAULT NULL AFTER emergency_mobile");
    ensureEmployeeColumn($conn, 'office_mobile', "office_mobile VARCHAR(15) DEFAULT NULL AFTER office_email");
    ensureEmployeeColumn($conn, 'emergency_contact_name', "emergency_contact_name VARCHAR(150) DEFAULT NULL AFTER emergency_mobile");
    ensureEmployeeColumn($conn, 'emergency_contact_relation', "emergency_contact_relation VARCHAR(100) DEFAULT NULL AFTER emergency_contact_name");
    ensureEmployeeColumn($conn, 'desk_no', "desk_no VARCHAR(50) DEFAULT NULL AFTER office_mobile");
    ensureEmployeeColumn($conn, 'canteen_use', "canteen_use ENUM('Yes','No') NOT NULL DEFAULT 'No' AFTER desk_no");
    ensureEmployeeColumn($conn, 'gender', "gender VARCHAR(20) DEFAULT NULL AFTER desk_no");
    ensureEmployeeColumn($conn, 'blood_group', "blood_group VARCHAR(10) DEFAULT NULL AFTER gender");
    ensureEmployeeColumn($conn, 'marital_status', "marital_status VARCHAR(20) DEFAULT NULL AFTER date_of_birth");
    ensureEmployeeColumn($conn, 'marital_remark', "marital_remark VARCHAR(255) DEFAULT NULL AFTER marital_status");
    ensureEmployeeColumn($conn, 'photo_file', "photo_file VARCHAR(255) DEFAULT NULL AFTER pan_file");
    ensureEmployeeColumn($conn, 'pf_start_date', "pf_start_date DATE DEFAULT NULL AFTER pf_deduction");
    ensureEmployeeColumn($conn, 'pf_employee_contribution', "pf_employee_contribution DECIMAL(12,2) DEFAULT NULL AFTER pf_start_date");
    ensureEmployeeColumn($conn, 'pf_employer_contribution', "pf_employer_contribution DECIMAL(12,2) DEFAULT NULL AFTER pf_employee_contribution");
    ensureEmployeeColumn($conn, 'assigned_state_id', "assigned_state_id INT DEFAULT NULL AFTER sub_department_id");
    ensureEmployeeColumn($conn, 'assigned_location_id', "assigned_location_id INT DEFAULT NULL AFTER assigned_state_id");
    ensureEmployeeColumn($conn, 'appointment_letter_no', "appointment_letter_no VARCHAR(40) DEFAULT NULL AFTER date_of_joining");
    ensureEmployeeColumn($conn, 'appointment_letter_date', "appointment_letter_date DATE DEFAULT NULL AFTER appointment_letter_no");
    ensureEmployeeColumn($conn, 'appointment_generated_at', "appointment_generated_at DATETIME DEFAULT NULL AFTER appointment_letter_date");
    ensureEmployeeColumn($conn, 'company_id', 'company_id INT NULL DEFAULT NULL AFTER department_id');
    ensureEmployeeColumn($conn, 'unit_branch_id', 'unit_branch_id INT NULL DEFAULT NULL AFTER company_id');
    ensureEmployeeColumn($conn, 'category_id', 'category_id INT NULL DEFAULT NULL AFTER unit_branch_id');
    ensureEmployeeColumn($conn, 'decided_salary', 'decided_salary DECIMAL(12,2) DEFAULT NULL AFTER ifsc_code');
    ensureEmployeeSalaryHistoryTable($conn);

    // Auto-sync: Exit date reached (today or past) → Deactive. Future exit date keeps Active.
    $conn->query(
        "UPDATE employees SET status = 0
         WHERE status = 1
           AND date_of_exit IS NOT NULL
           AND date_of_exit != ''
           AND date_of_exit != '0000-00-00'
           AND date_of_exit <= CURDATE()"
    );

    ensureEmployeeFamilyTable($conn);
    ensureEmployeeSalaryHistoryTable($conn);
    ensureEmployeeLocationHistoryTable($conn);
    ensureEmployeeWeekOffHistoryTable($conn);

    $ready = true;
    if ($closeAfter) {
        $conn->close();
    }
}

function ensureEmployeeFamilyTable($conn)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;
    $conn->query(
        "CREATE TABLE IF NOT EXISTS employee_family_members (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            member_name VARCHAR(150) NOT NULL DEFAULT '',
            relation_name VARCHAR(100) NOT NULL DEFAULT '',
            occupation VARCHAR(150) NOT NULL DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_emp_family_employee (employee_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/**
 * Salary revision history (vadharo / ghatado) with effective date.
 */
function ensureEmployeeSalaryHistoryTable($conn)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;
    $conn->query(
        "CREATE TABLE IF NOT EXISTS employee_salary_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            old_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            change_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            new_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
            effective_date DATE NOT NULL,
            remarks VARCHAR(255) DEFAULT NULL,
            created_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_sal_hist_emp (employee_id),
            INDEX idx_sal_hist_eff (employee_id, effective_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/**
 * Assigned State / Location change history (Sales On Field).
 */
function ensureEmployeeLocationHistoryTable($conn)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;
    $conn->query(
        "CREATE TABLE IF NOT EXISTS employee_location_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            old_state_id INT DEFAULT NULL,
            old_location_id INT DEFAULT NULL,
            new_state_id INT DEFAULT NULL,
            new_location_id INT DEFAULT NULL,
            old_state_name VARCHAR(120) DEFAULT NULL,
            old_location_name VARCHAR(150) DEFAULT NULL,
            new_state_name VARCHAR(120) DEFAULT NULL,
            new_location_name VARCHAR(150) DEFAULT NULL,
            created_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_loc_hist_emp (employee_id),
            INDEX idx_loc_hist_created (employee_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/**
 * Week-off day change history — applies from effective_from forward (not back-dated).
 */
function ensureEmployeeWeekOffHistoryTable($conn)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;
    $conn->query(
        "CREATE TABLE IF NOT EXISTS employee_week_off_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            week_off_day VARCHAR(30) NOT NULL,
            effective_from DATE NOT NULL,
            created_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_emp_weekoff_from (employee_id, effective_from),
            INDEX idx_emp_weekoff_emp (employee_id),
            INDEX idx_emp_weekoff_eff (employee_id, effective_from)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/**
 * Load week-off history rows ASC by effective_from (for date lookup).
 *
 * @return array<int, array{week_off_day:string,effective_from:string}>
 */
function employeeWeekOffHistoryRows($employeeId, $conn = null)
{
    $employeeId = (int) $employeeId;
    if ($employeeId <= 0) {
        return [];
    }
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }
    ensureEmployeeWeekOffHistoryTable($conn);
    $rows = [];
    $st = $conn->prepare(unitScopeSql(
        'SELECT week_off_day, effective_from
         FROM employee_week_off_history
         WHERE employee_id = ?
         ORDER BY effective_from ASC, id ASC'
    ));
    $st->bind_param('i', $employeeId);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_assoc()) {
        $day = trim((string) ($r['week_off_day'] ?? ''));
        $from = substr((string) ($r['effective_from'] ?? ''), 0, 10);
        if ($day === '' || $from === '' || $from === '0000-00-00') {
            continue;
        }
        $rows[] = ['week_off_day' => $day, 'effective_from' => $from];
    }
    $st->close();
    if ($closeAfter) {
        $conn->close();
    }
    return $rows;
}

/**
 * Resolve week-off day name for a calendar date from history rows.
 *
 * @param array<int, array{week_off_day:string,effective_from:string}> $history
 */
function employeeWeekOffDayFromHistory(array $history, $ymd, $fallback = 'Sunday')
{
    $ymd = substr(trim((string) $ymd), 0, 10);
    $fallback = trim((string) $fallback);
    if ($fallback === '') {
        $fallback = 'Sunday';
    }
    if ($ymd === '' || $history === []) {
        return $fallback;
    }
    $chosen = $fallback;
    foreach ($history as $row) {
        $from = (string) ($row['effective_from'] ?? '');
        $day = trim((string) ($row['week_off_day'] ?? ''));
        if ($from !== '' && $day !== '' && $from <= $ymd) {
            $chosen = $day;
        }
    }
    return $chosen;
}

/**
 * Week-off day applicable on a specific date (history-aware).
 * Falls back to employees.week_off_day when no history exists.
 */
function employeeWeekOffDayOnDate($employeeId, $ymd, $conn = null, $fallback = null)
{
    $employeeId = (int) $employeeId;
    $ymd = substr(trim((string) $ymd), 0, 10);
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }
    if ($fallback === null) {
        $fallback = 'Sunday';
        if ($employeeId > 0) {
            $st = $conn->prepare(unitScopeSql('SELECT week_off_day FROM employees WHERE id = ? LIMIT 1'));
            $st->bind_param('i', $employeeId);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();
            $st->close();
            $fb = trim((string) ($row['week_off_day'] ?? ''));
            if ($fb !== '') {
                $fallback = $fb;
            }
        }
    }
    $history = employeeWeekOffHistoryRows($employeeId, $conn);
    $day = employeeWeekOffDayFromHistory($history, $ymd, $fallback);
    if ($closeAfter) {
        $conn->close();
    }
    return $day;
}

/**
 * Record week-off change effective from $effectiveFrom (default: today).
 * Past dates keep previous week-off; new day applies from effective date forward.
 */
function employeeRecordWeekOffChange($conn, $employeeId, $oldWeekOff, $newWeekOff, $effectiveFrom = null, $createdBy = null)
{
    $employeeId = (int) $employeeId;
    $oldWeekOff = trim((string) $oldWeekOff);
    $newWeekOff = trim((string) $newWeekOff);
    if ($employeeId <= 0 || $newWeekOff === '') {
        return false;
    }
    if (strcasecmp($oldWeekOff, $newWeekOff) === 0) {
        return false;
    }
    ensureEmployeeWeekOffHistoryTable($conn);

    if ($effectiveFrom === null || trim((string) $effectiveFrom) === '') {
        $effectiveFrom = date('Y-m-d');
    } else {
        $effectiveFrom = substr(trim((string) $effectiveFrom), 0, 10);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveFrom)) {
        $effectiveFrom = date('Y-m-d');
    }
    $createdBy = $createdBy !== null ? (int) $createdBy : null;

    // First change: preserve old week-off for all dates before effective_from
    $cntSt = $conn->prepare(unitScopeSql('SELECT COUNT(*) AS c FROM employee_week_off_history WHERE employee_id = ?'));
    $cntSt->bind_param('i', $employeeId);
    $cntSt->execute();
    $cnt = (int) ($cntSt->get_result()->fetch_assoc()['c'] ?? 0);
    $cntSt->close();

    if ($cnt === 0) {
        $seedFrom = '2000-01-01';
        $stJ = $conn->prepare(unitScopeSql('SELECT date_of_joining FROM employees WHERE id = ? LIMIT 1'));
        $stJ->bind_param('i', $employeeId);
        $stJ->execute();
        $jr = $stJ->get_result()->fetch_assoc();
        $stJ->close();
        $doj = substr((string) ($jr['date_of_joining'] ?? ''), 0, 10);
        if ($doj !== '' && $doj !== '0000-00-00' && $doj < $effectiveFrom) {
            $seedFrom = $doj;
        }
        $seedDay = $oldWeekOff !== '' ? $oldWeekOff : $newWeekOff;
        $insSeed = $conn->prepare(
            'INSERT INTO employee_week_off_history (employee_id, week_off_day, effective_from, created_by)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE week_off_day = VALUES(week_off_day)'
        );
        $insSeed->bind_param('issi', $employeeId, $seedDay, $seedFrom, $createdBy);
        $insSeed->execute();
        $insSeed->close();
    }

    $ins = $conn->prepare(
        'INSERT INTO employee_week_off_history (employee_id, week_off_day, effective_from, created_by)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE week_off_day = VALUES(week_off_day), created_by = VALUES(created_by), created_at = CURRENT_TIMESTAMP'
    );
    $ins->bind_param('issi', $employeeId, $newWeekOff, $effectiveFrom, $createdBy);
    $ok = $ins->execute();
    $ins->close();
    return (bool) $ok;
}

/**
 * Seed history for new employee (current week-off from joining / today).
 */
function employeeSeedWeekOffHistory($conn, $employeeId, $weekOffDay, $effectiveFrom = null, $createdBy = null)
{
    $employeeId = (int) $employeeId;
    $weekOffDay = trim((string) $weekOffDay);
    if ($employeeId <= 0 || $weekOffDay === '') {
        return false;
    }
    ensureEmployeeWeekOffHistoryTable($conn);
    if ($effectiveFrom === null || trim((string) $effectiveFrom) === '') {
        $effectiveFrom = date('Y-m-d');
    } else {
        $effectiveFrom = substr(trim((string) $effectiveFrom), 0, 10);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveFrom)) {
        $effectiveFrom = date('Y-m-d');
    }
    $createdBy = $createdBy !== null ? (int) $createdBy : null;
    $ins = $conn->prepare(
        'INSERT INTO employee_week_off_history (employee_id, week_off_day, effective_from, created_by)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE week_off_day = VALUES(week_off_day)'
    );
    $ins->bind_param('issi', $employeeId, $weekOffDay, $effectiveFrom, $createdBy);
    $ok = $ins->execute();
    $ins->close();
    return (bool) $ok;
}

/**
 * @return array<int, array>
 */
function getEmployeeLocationHistory($employeeId, $conn = null)
{
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }
    ensureEmployeeLocationHistoryTable($conn);
    $employeeId = (int) $employeeId;
    $rows = [];
    if ($employeeId > 0) {
        $stmt = $conn->prepare(unitScopeSql(
            'SELECT h.*,
                    u.username AS changed_by_login,
                    u.full_name AS changed_by_name
             FROM employee_location_history h
             LEFT JOIN users u ON u.id = h.created_by
             WHERE h.employee_id = ?
             ORDER BY h.created_at DESC, h.id DESC'
        ));
        $stmt->bind_param('i', $employeeId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $login = trim((string) ($row['changed_by_login'] ?? ''));
            $name = trim((string) ($row['changed_by_name'] ?? ''));
            if ($login !== '' && $name !== '') {
                $row['changed_by_label'] = $name . ' (@' . $login . ')';
            } elseif ($login !== '') {
                $row['changed_by_label'] = '@' . $login;
            } elseif ($name !== '') {
                $row['changed_by_label'] = $name;
            } else {
                $row['changed_by_label'] = ((int) ($row['created_by'] ?? 0) > 0) ? ('User #' . (int) $row['created_by']) : '—';
            }
            $rows[] = $row;
        }
        $stmt->close();
    }
    if ($closeAfter) {
        $conn->close();
    }
    return $rows;
}

function employeeResolveStateLocationNames($conn, $stateId, $locationId)
{
    $stateId = (int) $stateId;
    $locationId = (int) $locationId;
    $stateName = '';
    $locName = '';
    if ($stateId > 0) {
        $st = $conn->prepare('SELECT name FROM assigned_states WHERE id = ? LIMIT 1');
        $st->bind_param('i', $stateId);
        $st->execute();
        $r = $st->get_result()->fetch_assoc();
        $st->close();
        $stateName = (string) ($r['name'] ?? '');
    }
    if ($locationId > 0) {
        $st = $conn->prepare('SELECT name FROM assigned_locations WHERE id = ? LIMIT 1');
        $st->bind_param('i', $locationId);
        $st->execute();
        $r = $st->get_result()->fetch_assoc();
        $st->close();
        $locName = (string) ($r['name'] ?? '');
    }
    return [$stateName, $locName];
}

/**
 * Record location assignment change if state/location actually changed.
 */
function employeeRecordLocationChange($conn, $employeeId, $oldStateId, $oldLocationId, $newStateId, $newLocationId, $createdBy = null)
{
    $employeeId = (int) $employeeId;
    $oldStateId = (int) $oldStateId;
    $oldLocationId = (int) $oldLocationId;
    $newStateId = (int) $newStateId;
    $newLocationId = (int) $newLocationId;
    if ($employeeId <= 0) {
        return false;
    }
    if ($oldStateId === $newStateId && $oldLocationId === $newLocationId) {
        return false;
    }
    // Ignore empty → empty
    if ($oldStateId <= 0 && $oldLocationId <= 0 && $newStateId <= 0 && $newLocationId <= 0) {
        return false;
    }
    ensureEmployeeLocationHistoryTable($conn);
    if (function_exists('ensureMasterTables')) {
        require_once __DIR__ . '/master_helper.php';
        ensureMasterTables($conn);
    }
    list($oldStateName, $oldLocName) = employeeResolveStateLocationNames($conn, $oldStateId, $oldLocationId);
    list($newStateName, $newLocName) = employeeResolveStateLocationNames($conn, $newStateId, $newLocationId);
    $by = $createdBy !== null ? (int) $createdBy : null;
    $os = $oldStateId > 0 ? $oldStateId : null;
    $ol = $oldLocationId > 0 ? $oldLocationId : null;
    $ns = $newStateId > 0 ? $newStateId : null;
    $nl = $newLocationId > 0 ? $newLocationId : null;
    // bind_param needs variables; use 0 for null IDs and store names always
    $osI = $os ?: 0;
    $olI = $ol ?: 0;
    $nsI = $ns ?: 0;
    $nlI = $nl ?: 0;
    $stmt = $conn->prepare(
        'INSERT INTO employee_location_history
            (employee_id, old_state_id, old_location_id, new_state_id, new_location_id,
             old_state_name, old_location_name, new_state_name, new_location_name, created_by)
         VALUES (?, NULLIF(?,0), NULLIF(?,0), NULLIF(?,0), NULLIF(?,0), ?, ?, ?, ?, NULLIF(?,0))'
    );
    $byI = $by ?: 0;
    $stmt->bind_param(
        'iiiiissssi',
        $employeeId,
        $osI,
        $olI,
        $nsI,
        $nlI,
        $oldStateName,
        $oldLocName,
        $newStateName,
        $newLocName,
        $byI
    );
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/**
 * @return array<int, array>
 */
function getEmployeeSalaryHistory($employeeId, $conn = null)
{
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }
    ensureEmployeeSalaryHistoryTable($conn);
    $employeeId = (int) $employeeId;
    $rows = [];
    if ($employeeId > 0) {
        $stmt = $conn->prepare(unitScopeSql(
            'SELECT h.id, h.employee_id, h.old_salary, h.change_amount, h.new_salary, h.effective_date,
                    h.remarks, h.created_by, h.created_at,
                    u.username AS changed_by_login,
                    u.full_name AS changed_by_name
             FROM employee_salary_history h
             LEFT JOIN users u ON u.id = h.created_by
             WHERE h.employee_id = ?
             ORDER BY h.effective_date DESC, h.id DESC'
        ));
        $stmt->bind_param('i', $employeeId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $login = trim((string) ($row['changed_by_login'] ?? ''));
            $name = trim((string) ($row['changed_by_name'] ?? ''));
            if ($login !== '' && $name !== '') {
                $row['changed_by_label'] = $name . ' (@' . $login . ')';
            } elseif ($login !== '') {
                $row['changed_by_label'] = '@' . $login;
            } elseif ($name !== '') {
                $row['changed_by_label'] = $name;
            } else {
                $row['changed_by_label'] = ((int) ($row['created_by'] ?? 0) > 0) ? ('User #' . (int) $row['created_by']) : '—';
            }
            $rows[] = $row;
        }
        $stmt->close();
    }
    if ($closeAfter) {
        $conn->close();
    }
    return $rows;
}

/**
 * Decided salary applicable on a given date (from history, else employees.decided_salary).
 */
function employeeDecidedSalaryAsOf($employeeId, $asOfDate, $conn = null, $fallback = null)
{
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }
    ensureEmployeeSalaryHistoryTable($conn);
    $employeeId = (int) $employeeId;
    $asOfDate = substr((string) $asOfDate, 0, 10);
    $salary = null;

    if ($employeeId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOfDate)) {
        $stmt = $conn->prepare(unitScopeSql(
            'SELECT new_salary FROM employee_salary_history
             WHERE employee_id = ? AND effective_date <= ?
             ORDER BY effective_date DESC, id DESC
             LIMIT 1'
        ));
        if ($stmt) {
            $stmt->bind_param('is', $employeeId, $asOfDate);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($row) {
                $salary = (float) $row['new_salary'];
            }
        }
    }

    if ($salary === null) {
        if ($fallback !== null) {
            $salary = (float) $fallback;
        } else {
            $salary = 0.0;
            $col = $conn->query("SHOW COLUMNS FROM employees LIKE 'decided_salary'");
            if ($col && $col->num_rows > 0) {
                $st = $conn->prepare(unitScopeSql('SELECT decided_salary FROM employees WHERE id = ? LIMIT 1'));
                if ($st) {
                    $st->bind_param('i', $employeeId);
                    $st->execute();
                    $er = $st->get_result()->fetch_assoc();
                    $st->close();
                    $salary = (float) ($er['decided_salary'] ?? 0);
                }
            }
        }
    }

    if ($closeAfter) {
        $conn->close();
    }
    return round((float) $salary, 2);
}

/**
 * Apply salary as of today onto employees.decided_salary (pending future revisions stay in history).
 */
function employeeSyncDecidedSalaryFromHistory($conn, $employeeId)
{
    $employeeId = (int) $employeeId;
    if ($employeeId <= 0) {
        return;
    }
    ensureEmployeeSalaryHistoryTable($conn);
    $col = $conn->query("SHOW COLUMNS FROM employees LIKE 'decided_salary'");
    if (!$col || $col->num_rows === 0) {
        return;
    }
    $today = date('Y-m-d');
    $current = employeeDecidedSalaryAsOf($employeeId, $today, $conn);
    $stmt = $conn->prepare('UPDATE employees SET decided_salary = ? WHERE id = ?');
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('di', $current, $employeeId);
    $stmt->execute();
    $stmt->close();
}

/**
 * Seed baseline history row if none exist (joining / first salary).
 */
function employeeSeedSalaryHistoryIfEmpty($conn, $employeeId, $salary, $effectiveDate = null, $createdBy = null)
{
    $employeeId = (int) $employeeId;
    $salary = round((float) $salary, 2);
    if ($employeeId <= 0 || $salary <= 0) {
        return;
    }
    ensureEmployeeSalaryHistoryTable($conn);
    $chk = $conn->prepare(unitScopeSql('SELECT id FROM employee_salary_history WHERE employee_id = ? LIMIT 1'));
    $chk->bind_param('i', $employeeId);
    $chk->execute();
    $exists = (bool) $chk->get_result()->fetch_assoc();
    $chk->close();
    if ($exists) {
        return;
    }
    $eff = $effectiveDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $effectiveDate)
        ? $effectiveDate
        : date('Y-m-d');
    $zero = 0.0;
    $remark = 'Initial salary';
    $by = $createdBy !== null ? (int) $createdBy : null;
    $stmt = $conn->prepare(
        'INSERT INTO employee_salary_history
            (employee_id, old_salary, change_amount, new_salary, effective_date, remarks, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('idddssi', $employeeId, $zero, $salary, $salary, $eff, $remark, $by);
    $stmt->execute();
    $stmt->close();
}

/**
 * Direct edit of Decided Salary = correction of the salary in effect today (no new history row).
 * The next future revision keeps its fixed new salary; only its old salary / change are re-based.
 */
function employeeCorrectCurrentSalary($conn, $employeeId, $salary)
{
    $employeeId = (int) $employeeId;
    $salary = round((float) $salary, 2);
    if ($employeeId <= 0 || $salary <= 0) {
        return;
    }
    ensureEmployeeSalaryHistoryTable($conn);
    $today = date('Y-m-d');

    $st = $conn->prepare(unitScopeSql(
        'SELECT id, old_salary, new_salary FROM employee_salary_history
         WHERE employee_id = ? AND effective_date <= ?
         ORDER BY effective_date DESC, id DESC LIMIT 1'
    ));
    $st->bind_param('is', $employeeId, $today);
    $st->execute();
    $cur = $st->get_result()->fetch_assoc();
    $st->close();

    if ($cur && abs((float) $cur['new_salary'] - $salary) >= 0.005) {
        $curId = (int) $cur['id'];
        $chg = round($salary - (float) $cur['old_salary'], 2);
        $up = $conn->prepare('UPDATE employee_salary_history SET new_salary = ?, change_amount = ? WHERE id = ?');
        $up->bind_param('ddi', $salary, $chg, $curId);
        $up->execute();
        $up->close();

        $nx = $conn->prepare(unitScopeSql(
            'SELECT id, new_salary FROM employee_salary_history
             WHERE employee_id = ? AND effective_date > ?
             ORDER BY effective_date ASC, id ASC LIMIT 1'
        ));
        $nx->bind_param('is', $employeeId, $today);
        $nx->execute();
        $next = $nx->get_result()->fetch_assoc();
        $nx->close();
        if ($next) {
            $nextId = (int) $next['id'];
            $nextChg = round((float) $next['new_salary'] - $salary, 2);
            $up2 = $conn->prepare('UPDATE employee_salary_history SET old_salary = ?, change_amount = ? WHERE id = ?');
            $up2->bind_param('ddi', $salary, $nextChg, $nextId);
            $up2->execute();
            $up2->close();
        }
    }

    if (!$cur) {
        $up3 = $conn->prepare('UPDATE employees SET decided_salary = ? WHERE id = ?');
        $up3->bind_param('di', $salary, $employeeId);
        $up3->execute();
        $up3->close();
        return;
    }
    employeeSyncDecidedSalaryFromHistory($conn, $employeeId);
}

/**
 * Record salary revision (increase / decrease) and sync current decided_salary.
 *
 * @return array{old_salary:float,change_amount:float,new_salary:float,effective_date:string,history:array}
 */
function employeeReviseSalary($conn, $employeeId, $changeAmount, $effectiveDate, $createdBy = null, $remarks = '')
{
    ensureEmployeeSalaryHistoryTable($conn);
    $employeeId = (int) $employeeId;
    if ($employeeId <= 0) {
        throw new RuntimeException('Invalid employee.');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $effectiveDate)) {
        throw new RuntimeException('Valid effective date is required.');
    }
    $changeAmount = round((float) $changeAmount, 2);
    if (abs($changeAmount) < 0.001) {
        throw new RuntimeException('Enter increase / decrease amount (not zero).');
    }

    $st = $conn->prepare(unitScopeSql('SELECT decided_salary, date_of_joining FROM employees WHERE id = ? LIMIT 1'));
    $st->bind_param('i', $employeeId);
    $st->execute();
    $emp = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$emp) {
        throw new RuntimeException('Employee not found.');
    }

    $current = (float) ($emp['decided_salary'] ?? 0);
    employeeSeedSalaryHistoryIfEmpty(
        $conn,
        $employeeId,
        $current > 0 ? $current : max(0, $current + $changeAmount),
        !empty($emp['date_of_joining']) && $emp['date_of_joining'] !== '0000-00-00'
            ? substr((string) $emp['date_of_joining'], 0, 10)
            : date('Y-m-d'),
        $createdBy
    );

    // Old salary = rate just before this effective date
    $dayBefore = date('Y-m-d', strtotime($effectiveDate . ' -1 day'));
    $oldSalary = employeeDecidedSalaryAsOf($employeeId, $dayBefore, $conn, $current);
    $newSalary = round($oldSalary + $changeAmount, 2);
    if ($newSalary < 0) {
        throw new RuntimeException('New salary cannot be negative.');
    }

    $remark = trim((string) $remarks);
    if ($remark === '') {
        $remark = $changeAmount >= 0 ? 'Salary increase' : 'Salary decrease';
    }
    $by = $createdBy !== null ? (int) $createdBy : null;
    $stmt = $conn->prepare(
        'INSERT INTO employee_salary_history
            (employee_id, old_salary, change_amount, new_salary, effective_date, remarks, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('idddssi', $employeeId, $oldSalary, $changeAmount, $newSalary, $effectiveDate, $remark, $by);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        throw new RuntimeException('Could not save salary history: ' . $err);
    }
    $stmt->close();

    employeeSyncDecidedSalaryFromHistory($conn, $employeeId);

    $st2 = $conn->prepare(unitScopeSql('SELECT decided_salary FROM employees WHERE id = ? LIMIT 1'));
    $st2->bind_param('i', $employeeId);
    $st2->execute();
    $synced = (float) ($st2->get_result()->fetch_assoc()['decided_salary'] ?? $newSalary);
    $st2->close();

    return [
        'old_salary' => $oldSalary,
        'change_amount' => $changeAmount,
        'new_salary' => $newSalary,
        'current_salary' => $synced,
        'effective_date' => $effectiveDate,
        'history' => getEmployeeSalaryHistory($employeeId, $conn),
    ];
}

/**
 * @return array<int, array{id?:int, member_name:string, relation_name:string, occupation:string}>
 */
function getEmployeeFamilyMembers($employeeId, $conn = null)
{
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
        ensureEmployeesTable($conn);
    }
    $employeeId = (int) $employeeId;
    $rows = [];
    if ($employeeId > 0) {
        $stmt = $conn->prepare(unitScopeSql(
            'SELECT id, member_name, relation_name, occupation, sort_order
             FROM employee_family_members
             WHERE employee_id = ?
             ORDER BY sort_order ASC, id ASC'
        ));
        $stmt->bind_param('i', $employeeId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
    }
    if ($closeAfter) {
        $conn->close();
    }
    return $rows;
}

/**
 * Replace family members for an employee from POST-style arrays.
 *
 * @param array $names
 * @param array $relations
 * @param array $occupations
 */
function saveEmployeeFamilyMembers($conn, $employeeId, array $names, array $relations, array $occupations)
{
    $employeeId = (int) $employeeId;
    if ($employeeId <= 0) {
        return;
    }
    ensureEmployeeFamilyTable($conn);

    $del = $conn->prepare('DELETE FROM employee_family_members WHERE employee_id = ?');
    $del->bind_param('i', $employeeId);
    $del->execute();
    $del->close();

    $ins = $conn->prepare(
        'INSERT INTO employee_family_members (employee_id, member_name, relation_name, occupation, sort_order)
         VALUES (?, ?, ?, ?, ?)'
    );
    $count = max(count($names), count($relations), count($occupations));
    $sort = 0;
    for ($i = 0; $i < $count; $i++) {
        $name = formatPersonName($names[$i] ?? '');
        $relation = forceDetailUpper($relations[$i] ?? '');
        $occupation = forceDetailUpper($occupations[$i] ?? '');
        if ($name === '' && $relation === '' && $occupation === '') {
            continue;
        }
        $sort++;
        $ins->bind_param('isssi', $employeeId, $name, $relation, $occupation, $sort);
        $ins->execute();
    }
    $ins->close();
}

function ensureEmployeeColumn($conn, $column, $definition)
{
    $column = preg_replace('/[^a-z0-9_]/', '', $column);
    if ($column === '' || $definition === '') {
        return;
    }
    $res = $conn->query("SHOW COLUMNS FROM employees LIKE '" . $conn->real_escape_string($column) . "'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE employees ADD COLUMN " . $definition);
    }
}

function ensureEmployeePayTypeEnum($conn)
{
    $res = $conn->query("SHOW COLUMNS FROM employees LIKE 'pay_type'");
    $col = $res ? $res->fetch_assoc() : null;
    $type = strtolower((string) ($col['Type'] ?? ''));
    if ($type !== '' && strpos($type, 'contractormain') === false) {
        $conn->query("ALTER TABLE employees MODIFY pay_type ENUM('Salary','Jobwork','ContractorMain') NOT NULL DEFAULT 'Salary'");
    }
}

function normalizePayType($value)
{
    $value = (string) $value;
    if ($value === 'Jobwork') {
        return 'Jobwork';
    }
    if ($value === 'ContractorMain') {
        return 'ContractorMain';
    }
    return 'Salary';
}

/**
 * Standard blood group options for employee forms.
 *
 * @return string[]
 */
function employeeBloodGroupOptions()
{
    return ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
}

/**
 * Normalize / validate blood group input.
 */
function normalizeBloodGroup($value)
{
    $value = strtoupper(trim((string) $value));
    $value = preg_replace('/\s+/', '', $value);
    $value = str_replace(['POSITIVE', 'NEGATIVE'], ['+', '-'], $value);
    return in_array($value, employeeBloodGroupOptions(), true) ? $value : '';
}

function payTypeLabel($value)
{
    $type = normalizePayType($value);
    if ($type === 'Jobwork') {
        return 'Jobwork';
    }
    if ($type === 'ContractorMain') {
        return 'Contractor Main';
    }
    return 'Salary';
}

function payTypeCssClass($value)
{
    $type = normalizePayType($value);
    if ($type === 'Jobwork') {
        return 'is-jobwork';
    }
    if ($type === 'ContractorMain') {
        return 'is-contractor-main';
    }
    return 'is-salary';
}

function getEmployeesByPayType($payType, $excludeId = 0)
{
    $conn = getDBConnection();
    ensureEmployeesTable($conn);
    $payType = normalizePayType($payType);
    $excludeId = (int) $excludeId;
    $rows = [];
    $stmt = $conn->prepare(unitScopeSql(
        "SELECT id, employee_code, employee_name, department_id
         FROM employees
         WHERE status = 1 AND pay_type = ? AND id <> ?
         ORDER BY employee_name ASC"
    ));
    $stmt->bind_param('si', $payType, $excludeId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    $conn->close();
    return $rows;
}

/**
 * Get one department by ID
 */
function getDepartmentById($departmentId)
{
    $conn = getDBConnection();
    ensureCompaniesSchema($conn);
    $cid = getCurrentCompanyId();
    if (!seesAllCompanies() && $cid > 0) {
        $stmt = $conn->prepare(
            "SELECT id, department_name, icon_class, icon_color
             FROM departments
             WHERE id = ? AND status = 1 AND company_id = ?
             LIMIT 1"
        );
        $stmt->bind_param('ii', $departmentId, $cid);
    } else {
        $stmt = $conn->prepare(
            "SELECT id, department_name, icon_class, icon_color
             FROM departments
             WHERE id = ? AND status = 1
             LIMIT 1"
        );
        $stmt->bind_param('i', $departmentId);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $row;
}

/**
 * Prefix used when auto-generating employee codes.
 */
function employeeCodePrefix($payType = 'Salary')
{
    $payType = normalizePayType($payType);
    if ($payType === 'Jobwork') {
        return 'JW';
    }
    if ($payType === 'ContractorMain') {
        return 'CM';
    }
    return 'AS';
}

/**
 * Generate next unique employee code: AS76007 / JW0001 / CM0001
 */
function generateEmployeeCode($conn, $payType = 'Salary')
{
    $payType = normalizePayType($payType);
    $prefix = employeeCodePrefix($payType);
    $max = 0;
    $pad = 4;
    $like = $conn->real_escape_string($prefix) . '%';
    $result = $conn->query("SELECT employee_code FROM employees WHERE UPPER(employee_code) LIKE '{$like}'");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $code = strtoupper(trim((string) $row['employee_code']));
            if (preg_match('/^' . preg_quote(strtoupper($prefix), '/') . '(\d+)$/', $code, $m)) {
                $max = max($max, (int) $m[1]);
                $pad = max($pad, strlen($m[1]));
            }
        }
        $result->free();
    }

    for ($attempt = 0; $attempt < 1000; $attempt++) {
        $code = $prefix . str_pad((string) ($max + 1 + $attempt), $pad, '0', STR_PAD_LEFT);
        if (isEmployeeCodeUnique($conn, $code, 0)) {
            return $code;
        }
    }

    return $prefix . str_pad((string) ($max + 1), $pad, '0', STR_PAD_LEFT) . 'X';
}

function isEmployeeCodeUnique($conn, $code, $excludeId = 0)
{
    $code = strtoupper(trim((string) $code));
    $excludeId = (int) $excludeId;
    $stmt = $conn->prepare(
        "SELECT id FROM employees
         WHERE UPPER(TRIM(employee_code)) = ? AND id <> ?
         LIMIT 1"
    );
    $stmt->bind_param('si', $code, $excludeId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return empty($row);
}

/**
 * Find employee by code (active or inactive). Used for duplicate checks.
 */
function findEmployeeByCode($conn, $code, $excludeId = 0)
{
    $code = strtoupper(trim((string) $code));
    $excludeId = (int) $excludeId;
    if ($code === '') {
        return null;
    }
    $stmt = $conn->prepare(
        "SELECT id, employee_code, employee_name, status, department_id
         FROM employees
         WHERE UPPER(TRIM(employee_code)) = ? AND id <> ?
         LIMIT 1"
    );
    $stmt->bind_param('si', $code, $excludeId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row && !unitScopeAllowsEmployee((int) $row['id'])) {
        $row['employee_name'] = '';
    }
    return $row ?: null;
}

/**
 * Get one employee by ID
 */
function getEmployeeById($employeeId)
{
    $conn = getDBConnection();
    ensureEmployeesTable($conn);
    if (function_exists('ensureMasterTables')) {
        require_once __DIR__ . '/master_helper.php';
        ensureMasterTables($conn);
    }

    $stmt = $conn->prepare(unitScopeSql(
        "SELECT e.*, d.department_name,
                ast.name AS assigned_state_name,
                aloc.name AS assigned_location_name,
                ub.name AS unit_branch_name,
                ec.name AS category_name
         FROM employees e
         LEFT JOIN departments d ON d.id = e.department_id
         LEFT JOIN assigned_states ast ON ast.id = e.assigned_state_id
         LEFT JOIN assigned_locations aloc ON aloc.id = e.assigned_location_id
         LEFT JOIN unit_branches ub ON ub.id = e.unit_branch_id
         LEFT JOIN employee_categories ec ON ec.id = e.category_id
         WHERE e.id = ?
         LIMIT 1"
    ));
    $stmt->bind_param('i', $employeeId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $row;
}

/**
 * Field sales department check (SALES & MARKETING - DOMESTIC / ON FIELD).
 */
function isSalesOnFieldDepartment($department)
{
    if (is_array($department)) {
        $name = (string) ($department['department_name'] ?? '');
    } else {
        $name = (string) $department;
    }
    $n = strtoupper(trim(preg_replace('/[^A-Z0-9]+/', ' ', $name)));
    $n = trim(preg_replace('/\s+/', ' ', $n));
    if ($n === '') {
        return false;
    }
    return $n === 'SALES MARKETING ON FIELD'
        || $n === 'SALES MARKETING DOMESTIC'
        || (strpos($n, 'SALES') !== false && strpos($n, 'ON FIELD') !== false);
}

function isSalesOnFieldDepartmentId($departmentId, $conn = null)
{
    $departmentId = (int) $departmentId;
    if ($departmentId <= 0) {
        return false;
    }
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }
    $stmt = $conn->prepare('SELECT department_name FROM departments WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $departmentId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($closeAfter) {
        $conn->close();
    }
    return isSalesOnFieldDepartment($row ?: []);
}

/**
 * Determine if employee is Deactive / Exited
 */
function isEmployeeDeactive($emp)
{
    if (!$emp) {
        return false;
    }
    if (isset($emp['status']) && (int) $emp['status'] === 0) {
        return true;
    }
    $exit = (string) ($emp['date_of_exit'] ?? '');
    if ($exit !== '' && $exit !== '0000-00-00') {
        $exitYmd = substr($exit, 0, 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $exitYmd) && $exitYmd <= date('Y-m-d')) {
            return true;
        }
    }
    return false;
}

/**
 * Count active employees in a department (or across all departments if deptId <= 0)
 */
function countActiveEmployeesByDepartment($departmentId = 0)
{
    $conn = getDBConnection();
    ensureEmployeesTable($conn);
    $departmentId = (int) $departmentId;
    $cid = getCurrentCompanyId();
    $seeAll = seesAllCompanies();
    if (!$seeAll && $cid <= 0) {
        $conn->close();
        return 0;
    }

    if ($departmentId > 0) {
        if ($seeAll) {
            $stmt = $conn->prepare(unitScopeSql(
                "SELECT COUNT(*) AS total FROM employees
                 WHERE department_id = ? AND status = 1
                   AND (date_of_exit IS NULL OR date_of_exit = '' OR date_of_exit = '0000-00-00' OR date_of_exit > CURDATE())"
            ));
            $stmt->bind_param('i', $departmentId);
        } else {
            $stmt = $conn->prepare(unitScopeSql(
                "SELECT COUNT(*) AS total FROM employees
                 WHERE department_id = ? AND company_id = ? AND status = 1
                   AND (date_of_exit IS NULL OR date_of_exit = '' OR date_of_exit = '0000-00-00' OR date_of_exit > CURDATE())"
            ));
            $stmt->bind_param('ii', $departmentId, $cid);
        }
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } elseif ($seeAll) {
        $res = $conn->query(unitScopeSql(
            "SELECT COUNT(*) AS total FROM employees
             WHERE status = 1
               AND (date_of_exit IS NULL OR date_of_exit = '' OR date_of_exit = '0000-00-00' OR date_of_exit > CURDATE())"
        ));
        $row = $res ? $res->fetch_assoc() : null;
    } else {
        $stmt = $conn->prepare(unitScopeSql(
            "SELECT COUNT(*) AS total FROM employees
             WHERE company_id = ? AND status = 1
               AND (date_of_exit IS NULL OR date_of_exit = '' OR date_of_exit = '0000-00-00' OR date_of_exit > CURDATE())"
        ));
        $stmt->bind_param('i', $cid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
    $conn->close();

    return (int) ($row['total'] ?? 0);
}

/**
 * Count exit / deactive employees in a department (or across all departments if deptId <= 0)
 */
function countExitEmployeesByDepartment($departmentId = 0)
{
    $conn = getDBConnection();
    ensureEmployeesTable($conn);
    $departmentId = (int) $departmentId;
    $cid = getCurrentCompanyId();
    $seeAll = seesAllCompanies();
    if (!$seeAll && $cid <= 0) {
        $conn->close();
        return 0;
    }

    if ($departmentId > 0) {
        if ($seeAll) {
            $stmt = $conn->prepare(unitScopeSql(
                "SELECT COUNT(*) AS total FROM employees
                 WHERE department_id = ? AND (
                    status = 0
                    OR (
                        date_of_exit IS NOT NULL AND date_of_exit != '' AND date_of_exit != '0000-00-00'
                        AND date_of_exit <= CURDATE()
                    )
                 )"
            ));
            $stmt->bind_param('i', $departmentId);
        } else {
            $stmt = $conn->prepare(unitScopeSql(
                "SELECT COUNT(*) AS total FROM employees
                 WHERE department_id = ? AND company_id = ? AND (
                    status = 0
                    OR (
                        date_of_exit IS NOT NULL AND date_of_exit != '' AND date_of_exit != '0000-00-00'
                        AND date_of_exit <= CURDATE()
                    )
                 )"
            ));
            $stmt->bind_param('ii', $departmentId, $cid);
        }
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } elseif ($seeAll) {
        $res = $conn->query(unitScopeSql(
            "SELECT COUNT(*) AS total FROM employees
             WHERE status = 0
                OR (
                    date_of_exit IS NOT NULL AND date_of_exit != '' AND date_of_exit != '0000-00-00'
                    AND date_of_exit <= CURDATE()
                )"
        ));
        $row = $res ? $res->fetch_assoc() : null;
    } else {
        $stmt = $conn->prepare(unitScopeSql(
            "SELECT COUNT(*) AS total FROM employees
             WHERE company_id = ? AND (
                status = 0
                OR (
                    date_of_exit IS NOT NULL AND date_of_exit != '' AND date_of_exit != '0000-00-00'
                    AND date_of_exit <= CURDATE()
                )
             )"
        ));
        $stmt->bind_param('i', $cid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
    $conn->close();

    return (int) ($row['total'] ?? 0);
}

/**
 * Count active employees in a department (kept for backward compatibility)
 */
function countEmployeesByDepartment($departmentId)
{
    return countActiveEmployeesByDepartment($departmentId);
}

/**
 * Format date for display d-m-Y
 * @deprecated Use formatDateDisplay from includes/date_helper.php (loaded via app.php)
 */
if (!function_exists('formatDateDisplay')) {
    function formatDateDisplay($date)
    {
        if (empty($date) || $date === '0000-00-00') {
            return '';
        }
        return formatDateDisplay($date);
    }
}

function formatMasterTime($time)
{
    if (empty($time) || $time === '00:00:00') {
        return '';
    }
    return date('h:i A', strtotime($time));
}

function formatShiftTimeRange(array $shift)
{
    $start = formatMasterTime($shift['start_time'] ?? '');
    $end = formatMasterTime($shift['end_time'] ?? '');
    if ($start !== '' && $end !== '') {
        return $start . ' - ' . $end;
    }
    return $start !== '' ? $start : $end;
}

function formatShiftOptionLabel(array $shift)
{
    $name = trim((string) ($shift['name'] ?? ''));
    $type = trim((string) ($shift['shift_type'] ?? ''));
    $range = formatShiftTimeRange($shift);
    $label = $name;
    if ($range !== '') {
        $label .= ' (' . $range . ')';
    }
    if ($type !== '') {
        $label .= ' · ' . $type;
    }
    return $label;
}

/**
 * Employees for Reporting Person dropdown (code + name)
 */
function getReportingEmployees($excludeId = 0)
{
    $conn = getDBConnection();
    ensureEmployeesTable($conn);
    $excludeId = (int) $excludeId;

    $sql = "SELECT e.id, e.employee_code, e.employee_name, d.department_name
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            WHERE e.status = 1";
    if ($excludeId > 0) {
        $sql .= " AND e.id <> " . $excludeId;
    }
    $sql .= " ORDER BY e.employee_code ASC, e.employee_name ASC";

    $rows = [];
    $res = $conn->query(unitScopeSql($sql));
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    $conn->close();
    return $rows;
}

function reportingPersonLabel(array $emp)
{
    $code = trim((string) ($emp['employee_code'] ?? ''));
    $name = trim((string) ($emp['employee_name'] ?? ''));
    $dept = trim((string) ($emp['department_name'] ?? ''));
    $label = trim($code . ' — ' . $name, " —");
    if ($dept !== '') {
        $label .= ' (' . $dept . ')';
    }
    return $label;
}

function findMatchingShiftId($shifts, $shiftType, $shiftTime)
{
    $shiftType = trim((string) $shiftType);
    $shiftTime = trim((string) $shiftTime);
    foreach ($shifts as $shift) {
        $range = formatShiftTimeRange($shift);
        if ($shiftTime !== '' && ($shiftTime === $range || $shiftTime === ($shift['name'] ?? ''))) {
            return (int) $shift['id'];
        }
    }
    if ($shiftType !== '' && $shiftTime !== '') {
        foreach ($shifts as $shift) {
            $range = formatShiftTimeRange($shift);
            if (($shift['shift_type'] ?? '') === $shiftType && $range === $shiftTime) {
                return (int) $shift['id'];
            }
        }
    }
    return 0;
}

/**
 * Employee shift labels for profile / dashboard chips.
 * Prefer employees.shift_time; if empty, fall back to matching active shift master.
 *
 * @return array{type:string,time:string,display:string}
 */
function resolveEmployeeShiftLabels($employee, array $shifts = [])
{
    $type = '';
    $time = '';
    if (is_array($employee)) {
        $type = trim((string) ($employee['shift_type'] ?? ''));
        $time = trim((string) ($employee['shift_time'] ?? ''));
    }

    if ($time === '') {
        if ($shifts === []) {
            if (!function_exists('getActiveMasterRows')) {
                require_once __DIR__ . '/master_helper.php';
            }
            if (function_exists('getActiveMasterRows')) {
                $shifts = getActiveMasterRows('shifts', 'name ASC');
            }
        }
        $matchId = findMatchingShiftId($shifts, $type !== '' ? $type : 'Day', '');
        $picked = null;
        if ($matchId > 0) {
            foreach ($shifts as $shift) {
                if ((int) ($shift['id'] ?? 0) === $matchId) {
                    $picked = $shift;
                    break;
                }
            }
        }
        if ($picked === null && $type !== '') {
            $typeMatches = [];
            foreach ($shifts as $shift) {
                if (($shift['shift_type'] ?? '') === $type) {
                    $typeMatches[] = $shift;
                }
            }
            foreach ($typeMatches as $shift) {
                $name = strtolower(trim((string) ($shift['name'] ?? '')));
                if (strpos($name, 'general') !== false) {
                    $picked = $shift;
                    break;
                }
            }
            if ($picked === null && $typeMatches !== []) {
                usort($typeMatches, static function ($a, $b) {
                    return strcmp((string) ($a['start_time'] ?? ''), (string) ($b['start_time'] ?? ''));
                });
                // Prefer classic office window ~09:00 if present
                foreach ($typeMatches as $shift) {
                    $st = (string) ($shift['start_time'] ?? '');
                    if (strpos($st, '09:') === 0 || strpos($st, '9:') === 0) {
                        $picked = $shift;
                        break;
                    }
                }
                if ($picked === null) {
                    $picked = $typeMatches[0];
                }
            }
        }
        if ($picked === null && $shifts !== []) {
            $picked = $shifts[0];
        }
        if ($picked !== null) {
            if ($type === '') {
                $type = trim((string) ($picked['shift_type'] ?? ''));
            }
            $time = formatShiftTimeRange($picked);
        }
    }

    $display = $time !== ''
        ? (($type !== '' ? $type . ' · ' : '') . $time)
        : ($type !== '' ? $type : 'Not set');

    return [
        'type' => $type,
        'time' => $time,
        'display' => $display,
    ];
}

/**
 * Resolve shift dropdown + type/time fields for add/edit form.
 */
function resolveShiftSelection(array $shifts, $employee)
{
    $shiftType = '';
    $shiftTime = '';
    $selectedId = 0;

    if ($employee) {
        $shiftType = trim((string) ($employee['shift_type'] ?? ''));
        $shiftTime = trim((string) ($employee['shift_time'] ?? ''));
        $selectedId = findMatchingShiftId(
            $shifts,
            $shiftType !== '' ? $shiftType : 'Day',
            $shiftTime
        );
    }

    if ($selectedId > 0) {
        foreach ($shifts as $shift) {
            if ((int) ($shift['id'] ?? 0) === $selectedId) {
                $shiftType = (string) ($shift['shift_type'] ?? 'Day');
                $shiftTime = formatShiftTimeRange($shift);
                break;
            }
        }
    } else {
        $shiftType = '';
        $shiftTime = '';
    }

    return [
        'shift_id' => $selectedId,
        'shift_type' => $shiftType,
        'shift_time' => $shiftTime,
    ];
}

function findReportingEmployeeId($employees, $reportingHead)
{
    $reportingHead = trim((string) $reportingHead);
    if ($reportingHead === '') {
        return 0;
    }
    foreach ($employees as $emp) {
        $label = reportingPersonLabel($emp);
        $codeName = trim(($emp['employee_code'] ?? '') . ' — ' . ($emp['employee_name'] ?? ''));
        if (strcasecmp($reportingHead, $label) === 0 || strcasecmp($reportingHead, $codeName) === 0
            || strcasecmp($reportingHead, (string) ($emp['employee_name'] ?? '')) === 0) {
            return (int) $emp['id'];
        }
        if ($emp['employee_code'] !== '' && strpos($reportingHead, $emp['employee_code']) === 0) {
            return (int) $emp['id'];
        }
    }
    return 0;
}

function getWeekOffDaysFromMaster($holidays)
{
    // Always allow all 7 days so Join Employee can set employee-wise week-off.
    $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    foreach ($holidays as $row) {
        if (($row['holiday_type'] ?? '') !== 'Week-Off') {
            continue;
        }
        $day = trim((string) ($row['week_day'] ?? ''));
        if ($day !== '' && !in_array($day, $days, true)) {
            $days[] = $day;
        }
    }
    return $days;
}

function employeeDocumentPublicUrl($relativePath)
{
    $relativePath = str_replace('\\', '/', trim((string) $relativePath));
    if ($relativePath === '' || strpos($relativePath, '..') !== false) {
        return '';
    }
    if (strpos($relativePath, 'assets/uploads/docs/') !== 0) {
        return '';
    }
    return function_exists('app_url') ? app_url($relativePath) : ('/' . ltrim($relativePath, '/'));
}

function employeeDocumentViewHtml($relativePath, $label = 'View')
{
    $url = employeeDocumentPublicUrl($relativePath);
    if ($url === '') {
        return '';
    }
    return '<a class="doc-view-link" href="' . htmlspecialchars($url) . '" target="_blank" rel="noopener">'
        . '<i class="fa-solid fa-eye"></i> ' . htmlspecialchars($label)
        . '</a>';
}

function deleteEmployeeDocument($relativePath)
{
    $relativePath = str_replace('\\', '/', trim((string) $relativePath));
    if ($relativePath === '' || strpos($relativePath, 'assets/uploads/docs/') !== 0 || strpos($relativePath, '..') !== false) {
        return;
    }
    $full = dirname(__DIR__) . '/' . $relativePath;
    if (is_file($full)) {
        @unlink($full);
    }
}

function saveEmployeeDocument(array $file, $employeeId, $kind)
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE || empty($file['tmp_name'])) {
        return '';
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Aadhar/PAN attachment could not be uploaded. Please try again.');
    }
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $kind = preg_replace('/[^a-z]/', '', strtolower((string) $kind));
    $allowed = ($kind === 'photo')
        ? ['jpg', 'jpeg', 'png', 'webp']
        : ['jpg', 'jpeg', 'png', 'pdf', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException(
            $kind === 'photo'
                ? 'Photo must be JPG, PNG, or WEBP.'
                : 'Aadhar/PAN file must be JPG, PNG, PDF, or WEBP.'
        );
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException(
            $kind === 'photo'
                ? 'Photo must be 5MB or smaller.'
                : 'Aadhar/PAN file must be 5MB or smaller.'
        );
    }
    $dir = dirname(__DIR__) . '/assets/uploads/docs';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create document upload folder.');
    }
    $name = 'emp_' . (int) $employeeId . '_' . ($kind !== '' ? $kind : 'doc') . '_' . time() . '.' . $ext;
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Could not save Aadhar/PAN attachment.');
    }
    return 'assets/uploads/docs/' . $name;
}

function applyEmployeeDocumentUpload($fileKey, $employeeId, $kind, $currentPath)
{
    $currentPath = (string) $currentPath;
    if (!isset($_FILES[$fileKey])) {
        return $currentPath;
    }
    $newPath = saveEmployeeDocument($_FILES[$fileKey], $employeeId, $kind);
    if ($newPath === '') {
        return $currentPath;
    }
    if ($currentPath !== '' && $currentPath !== $newPath) {
        deleteEmployeeDocument($currentPath);
    }
    return $newPath;
}

/**
 * Column headers for employee Excel import / sample template
 * @param bool $omitDepartment when importing inside a fixed department page
 */
function employeeImportMandatoryKeys($omitDepartment = false)
{
    $keys = ['employee_code', 'employee_name', 'pay_type', 'week_off_day'];
    if (!$omitDepartment) {
        $keys[] = 'department';
    }
    return $keys;
}

/**
 * Employee import columns = Add Employee form fields (images / attachments excluded).
 */
function employeeImportHeaders($omitDepartment = false)
{
    $headers = [
        'employee_code',
        'employee_name',
        'father_husband_name',
        'date_of_birth',
        'gender',
        'blood_group',
        'marital_status',
        'marital_remark',
        'permanent_address',
        'present_address',
        'mobile_number',
        'emergency_mobile',
        'emergency_contact_name',
        'emergency_contact_relation',
        'office_email',
        'office_mobile',
        'aadhar_number',
        'pan_number',
        'pay_type',
        'main_contractor_code',
        'biometric_user_id',
        'department',
        'sub_department',
        'designation',
        'desk_no',
        'canteen_use',
        'assigned_state',
        'assigned_location',
        'date_of_joining',
        'date_of_exit',
        'status',
        'shift',
        'shift_type',
        'shift_time',
        'pf_deduction',
        'pf_start_date',
        'pf_employee_contribution',
        'uan_number',
        'decided_salary',
        'reporting_head',
        'family_name_1',
        'family_relation_1',
        'family_occupation_1',
        'family_name_2',
        'family_relation_2',
        'family_occupation_2',
        'bank_name',
        'bank_account_number',
        'bank_account_number_confirm',
        'ifsc_code',
        'bank_branch_address',
        'week_off_day',
        'week_off_benefits',
        'holiday_benefits',
        'overtime_benefits',
        'extra_note',
    ];
    if ($omitDepartment) {
        $headers = array_values(array_filter($headers, static function ($h) {
            return $h !== 'department';
        }));
    }
    return $headers;
}

function employeeImportYesNo($value, $default = 'No')
{
    $v = strtolower(trim((string) $value));
    if ($v === '' || $v === '-') {
        return $default;
    }
    if (in_array($v, ['yes', 'y', '1', 'true'], true)) {
        return 'Yes';
    }
    if (in_array($v, ['no', 'n', '0', 'false'], true)) {
        return 'No';
    }
    return $default;
}

function employeeImportGet(array $row, $keys)
{
    foreach ((array) $keys as $key) {
        $key = strtolower(str_replace([' ', '-'], '_', (string) $key));
        if (array_key_exists($key, $row) && trim((string) $row[$key]) !== '') {
            return trim((string) $row[$key]);
        }
    }
    return '';
}

/**
 * Normalise one imported row:
 *  - header keys cleaned (punctuation/newlines removed) and common aliases mapped
 *    (e.g. "Name As Per Aadhar" → employee_name, "DOJ (PF)" → date_of_joining, "Gross" → decided_salary …)
 *  - "-" / "NULL" placeholders → blank (fill manually later)
 *  - Excel date serials → dd-mm-yyyy, Wed → Wednesday, MALE → Male, MARRIED → Married
 *  - leftover sheet columns (Unit, Category, Member ID, ESIC, …) collected into extra_note
 */
function employeeImportCanonRow(array $row)
{
    $out = [];
    foreach ($row as $k => $v) {
        $ck = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower((string) $k)), '_');
        if ($ck === '') {
            continue;
        }
        $val = trim((string) $v);
        if ($val === '-' || strcasecmp($val, 'null') === 0) {
            $val = '';
        }
        if (!array_key_exists($ck, $out) || $out[$ck] === '') {
            $out[$ck] = $val;
        }
    }

    $alias = [
        'name_as_per_aadhar' => 'employee_name',
        'name_as_per_aadhaar' => 'employee_name',
        'dob' => 'date_of_birth',
        'doj_pf' => 'date_of_joining',
        'doj' => 'date_of_joining',
        'married_status' => 'marital_status',
        'father_husbund_namename' => 'father_husband_name',
        'father_husbund_name' => 'father_husband_name',
        'father_husband_namename' => 'father_husband_name',
        'uan' => 'uan_number',
        'gross' => 'decided_salary',
        'account_no' => 'bank_account_number',
        'account_number' => 'bank_account_number',
        'ifsc' => 'ifsc_code',
        'week_off' => 'week_off_day',
        'mobile' => 'mobile_number',
        'aadhar' => 'aadhar_number',
        'aadhaar_number' => 'aadhar_number',
    ];
    foreach ($alias as $from => $to) {
        if (isset($out[$from]) && $out[$from] !== '' && (!isset($out[$to]) || $out[$to] === '')) {
            $out[$to] = $out[$from];
        }
    }

    // Excel serial dates
    foreach (['date_of_birth', 'date_of_joining', 'date_of_exit', 'pf_start_date'] as $dk) {
        if (!empty($out[$dk]) && is_numeric($out[$dk]) && (float) $out[$dk] > 1000 && (float) $out[$dk] < 100000) {
            $out[$dk] = gmdate('d-m-Y', (int) round(((float) $out[$dk] - 25569) * 86400));
        }
    }

    // Gender / marital / week-off clean-up
    if (!empty($out['gender'])) {
        $g = strtolower($out['gender']);
        $out['gender'] = ($g === 'male' || $g === 'm') ? 'Male' : (($g === 'female' || $g === 'f') ? 'Female' : '');
    }
    if (!empty($out['marital_status'])) {
        $m = strtolower(str_replace([' ', '-', '_'], '', $out['marital_status']));
        if ($m === 'married') {
            $out['marital_status'] = 'Married';
        } elseif ($m === 'unmarried' || $m === 'single') {
            $out['marital_status'] = 'Unmarried';
        } elseif ($m === 'other') {
            $out['marital_status'] = 'Other';
        } else {
            $out['marital_status'] = '';
        }
    }
    if (!empty($out['week_off_day'])) {
        $days = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday',
            'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];
        $d3 = strtolower(substr($out['week_off_day'], 0, 3));
        if (isset($days[$d3])) {
            $out['week_off_day'] = $days[$d3];
        }
    }

    // PF defaults when UAN present
    if (!empty($out['uan_number'])) {
        if (empty($out['pf_deduction'])) {
            $out['pf_deduction'] = 'Yes';
        }
        if (empty($out['pf_start_date']) && !empty($out['date_of_joining'])) {
            $out['pf_start_date'] = $out['date_of_joining'];
        }
    }

    // Columns without an employee field → extra_note
    if (empty($out['extra_note'])) {
        $noteMap = [
            'sheet' => 'Sheet',
            'member_id' => 'PF Member ID', 'esic_ip' => 'ESIC IP', 'tata_ghi_number' => 'TATA GHI',
            'basic_da' => 'Basic & DA',
        ];
        $parts = [];
        foreach ($noteMap as $nk => $label) {
            if (!empty($out[$nk])) {
                $parts[] = $label . ': ' . $out[$nk];
            }
        }
        if (!empty($out['gross'])) {
            $parts[] = 'Gross: ' . $out['gross'];
        }
        if ($parts) {
            $out['extra_note'] = implode(' | ', $parts);
        }
    }

    return $out;
}

function employeeImportFindDepartmentId($conn, $departmentName, $fallbackDeptId = 0)
{
    $fallbackDeptId = (int) $fallbackDeptId;
    $name = trim((string) $departmentName);
    if ($name !== '') {
        $sqlDept = "SELECT id FROM departments
             WHERE status = 1 AND UPPER(TRIM(department_name)) = UPPER(TRIM(?))";
        $deptCid = 0;
        if (function_exists('seesAllCompanies') && !seesAllCompanies() && function_exists('getCurrentCompanyId')) {
            $deptCid = (int) getCurrentCompanyId();
            if ($deptCid > 0) {
                $sqlDept .= ' AND company_id = ?';
            }
        }
        $sqlDept .= ' LIMIT 1';
        $stmt = $conn->prepare($sqlDept);
        if ($deptCid > 0) {
            $stmt->bind_param('si', $name, $deptCid);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($row) {
                return (int) $row['id'];
            }
            return $fallbackDeptId > 0 ? $fallbackDeptId : 0;
        }
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            return (int) $row['id'];
        }
    }
    return $fallbackDeptId > 0 ? $fallbackDeptId : 0;
}

function employeeImportFindSubDepartmentId($conn, $departmentId, $subName)
{
    $departmentId = (int) $departmentId;
    $subName = trim((string) $subName);
    if ($departmentId <= 0 || $subName === '') {
        return 0;
    }
    $stmt = $conn->prepare(
        'SELECT id FROM sub_departments
         WHERE department_id = ? AND status = 1 AND UPPER(TRIM(name)) = UPPER(TRIM(?))
         LIMIT 1'
    );
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param('is', $departmentId, $subName);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? (int) $row['id'] : 0;
}

function employeeImportFindShift($conn, $shiftLabel, $companyId = 0)
{
    $shiftLabel = trim((string) $shiftLabel);
    if ($shiftLabel === '') {
        return null;
    }
    $sql = 'SELECT id, name, shift_type, start_time, end_time FROM shifts WHERE status = 1
            AND (UPPER(TRIM(name)) = UPPER(TRIM(?))
                 OR CONCAT(TIME_FORMAT(start_time, \'%H:%i\'), \'-\', TIME_FORMAT(end_time, \'%H:%i\')) = ?
                 OR CONCAT(TIME_FORMAT(start_time, \'%H:%i\'), \' - \', TIME_FORMAT(end_time, \'%H:%i\')) = ?)';
    $types = 'sss';
    $params = [$shiftLabel, $shiftLabel, $shiftLabel];
    if ($companyId > 0) {
        $sql .= ' AND (company_id = ? OR company_id IS NULL)';
        $types .= 'i';
        $params[] = $companyId;
    }
    $sql .= ' LIMIT 1';
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function employeeImportFindNamedId($conn, $table, $nameCol, $name, $extraWhere = '', $extraTypes = '', array $extraParams = [])
{
    $table = preg_replace('/[^a-z0-9_]/', '', $table);
    $nameCol = preg_replace('/[^a-z0-9_]/', '', $nameCol);
    $name = trim((string) $name);
    if ($name === '' || $table === '' || $nameCol === '') {
        return 0;
    }
    $sql = "SELECT id FROM `{$table}` WHERE status = 1 AND UPPER(TRIM(`{$nameCol}`)) = UPPER(TRIM(?)) {$extraWhere} LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return 0;
    }
    $types = 's' . $extraTypes;
    $params = array_merge([$name], $extraParams);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? (int) $row['id'] : 0;
}

function employeeImportDepartmentCompanyId($conn, $departmentId)
{
    $departmentId = (int) $departmentId;
    if ($departmentId <= 0) {
        return 0;
    }
    $stmt = $conn->prepare('SELECT company_id FROM departments WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param('i', $departmentId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int) ($row['company_id'] ?? 0);
}

function employeeImportApplyExtras($conn, $employeeId, array $row, $departmentId, $companyId)
{
    $employeeId = (int) $employeeId;
    $departmentId = (int) $departmentId;
    $companyId = (int) $companyId;
    if ($employeeId <= 0) {
        return;
    }

    $gender = employeeImportGet($row, ['gender']);
    if (!in_array($gender, ['Male', 'Female'], true)) {
        $gender = '';
    }
    $blood = function_exists('normalizeBloodGroup')
        ? normalizeBloodGroup(employeeImportGet($row, ['blood_group', 'bloodgroup', 'blood']))
        : employeeImportGet($row, ['blood_group']);
    $marital = employeeImportGet($row, ['marital_status']);
    if (!in_array($marital, ['Married', 'Unmarried', 'Other'], true)) {
        $marital = '';
    }
    $maritalRemark = ($marital === 'Other') ? employeeImportGet($row, ['marital_remark']) : '';
    $officeEmail = employeeImportGet($row, ['office_email', 'office_mail']);
    $officeMobile = employeeImportGet($row, ['office_mobile']);
    $deskNo = employeeImportGet($row, ['desk_no', 'emp_desk_no']);
    $canteen = employeeImportYesNo(employeeImportGet($row, ['canteen_use']), 'No');
    $emgName = formatPersonName(employeeImportGet($row, ['emergency_contact_name', 'emergency_name']));
    $emgRel = employeeImportGet($row, ['emergency_contact_relation', 'emergency_relation']);
    $pfStart = parseDateInput(employeeImportGet($row, ['pf_start_date'])) ?: '';
    $pfContrib = employeeImportGet($row, ['pf_employee_contribution']);
    $pfContrib = ($pfContrib === '' || !is_numeric(str_replace(',', '', $pfContrib)))
        ? ''
        : (string) (float) str_replace(',', '', $pfContrib);

    $subName = employeeImportGet($row, ['sub_department', 'sub_department_name']);
    $subId = employeeImportFindSubDepartmentId($conn, $departmentId, $subName);

    $stateName = employeeImportGet($row, ['assigned_state', 'state']);
    $locName = employeeImportGet($row, ['assigned_location', 'location']);
    $stateId = employeeImportFindNamedId($conn, 'assigned_states', 'name', $stateName);
    $locId = 0;
    if ($stateId > 0 && $locName !== '') {
        $locId = employeeImportFindNamedId(
            $conn,
            'assigned_locations',
            'name',
            $locName,
            'AND state_id = ?',
            'i',
            [$stateId]
        );
    }

    $statusRaw = strtolower(employeeImportGet($row, ['status', 'employee_status']));
    $status = 1;
    if (in_array($statusRaw, ['0', 'deactive', 'inactive', 'exit'], true)) {
        $status = 0;
    }

    $unitScope = unitScopeCurrent();
    if ($unitScope !== null) {
        $unitBranchId = (int) $unitScope['unit_id'];
        if ($unitScope['company_id'] > 0) {
            $companyId = (int) $unitScope['company_id'];
        }
    } else {
        $unitBranchId = employeeImportEnsureCompanyMaster(
            $conn,
            'unit_branches',
            employeeImportGet($row, ['unit_branchies', 'unit_branch', 'unit', 'branch']),
            $companyId
        );
    }
    $categoryId = employeeImportEnsureCompanyMaster(
        $conn,
        'employee_categories',
        employeeImportGet($row, ['category', 'employee_category']),
        $companyId
    );

    $contractorCode = strtoupper(employeeImportGet($row, ['main_contractor_code', 'contractor_main']));
    $mainContractorId = 0;
    if ($contractorCode !== '') {
        $cst = $conn->prepare(unitScopeSql("SELECT id FROM employees WHERE status = 1 AND UPPER(TRIM(employee_code)) = ? LIMIT 1"));
        if ($cst) {
            $cst->bind_param('s', $contractorCode);
            $cst->execute();
            $crow = $cst->get_result()->fetch_assoc();
            $cst->close();
            $mainContractorId = $crow ? (int) $crow['id'] : 0;
        }
    }

    $sql = 'UPDATE employees SET
        company_id = NULLIF(?, 0),
        gender = IF(? = \'\', gender, ?),
        blood_group = IF(? = \'\', blood_group, ?),
        marital_status = IF(? = \'\', marital_status, ?),
        marital_remark = ?,
        office_email = ?,
        office_mobile = ?,
        desk_no = ?,
        canteen_use = ?,
        emergency_contact_name = IF(? = \'\', emergency_contact_name, ?),
        emergency_contact_relation = IF(? = \'\', emergency_contact_relation, ?),
        pf_start_date = NULLIF(?, \'\'),
        pf_employee_contribution = NULLIF(?, \'\'),
        sub_department_id = NULLIF(?, 0),
        assigned_state_id = NULLIF(?, 0),
        assigned_location_id = NULLIF(?, 0),
        status = ?,
        main_contractor_id = IF(? > 0, ?, main_contractor_id),
        unit_branch_id = NULLIF(?, 0),
        category_id = NULLIF(?, 0)
        WHERE id = ?';
    $up = $conn->prepare($sql);
    if ($up) {
        $up->bind_param(
            'isssssssssssssssssiiiiiiiii',
            $companyId,
            $gender, $gender,
            $blood, $blood,
            $marital, $marital,
            $maritalRemark,
            $officeEmail,
            $officeMobile,
            $deskNo,
            $canteen,
            $emgName, $emgName,
            $emgRel, $emgRel,
            $pfStart,
            $pfContrib,
            $subId,
            $stateId,
            $locId,
            $status,
            $mainContractorId,
            $mainContractorId,
            $unitBranchId,
            $categoryId,
            $employeeId
        );
        $up->execute();
        $up->close();
    }

    $famNames = [];
    $famRels = [];
    $famOccs = [];
    for ($i = 1; $i <= 5; $i++) {
        $fn = employeeImportGet($row, ['family_name_' . $i]);
        $fr = employeeImportGet($row, ['family_relation_' . $i]);
        $fo = employeeImportGet($row, ['family_occupation_' . $i]);
        if ($fn === '' && $fr === '' && $fo === '') {
            continue;
        }
        $famNames[] = $fn;
        $famRels[] = $fr;
        $famOccs[] = $fo;
    }
    if ($famNames && function_exists('saveEmployeeFamilyMembers')) {
        saveEmployeeFamilyMembers($conn, $employeeId, $famNames, $famRels, $famOccs);
    }
}

/**
 * Compact key for unit / category name matching (Unit-1, UNIT - 1, rCB).
 */
function employeeMasterKey($name)
{
    return strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $name));
}

/**
 * Match an Excel / note label to an existing unit branch or category.
 * Does not create a master row.
 */
function employeeMatchCompanyMasterId($conn, $table, $name, $companyId)
{
    $allowed = ['unit_branches' => true, 'employee_categories' => true];
    $name = trim((string) $name);
    $companyId = (int) $companyId;
    if ($name === '' || $companyId <= 0 || empty($allowed[$table]) || !$conn) {
        return 0;
    }

    $key = employeeMasterKey($name);
    if ($key === '') {
        return 0;
    }
    $aliases = [];
    if ($table === 'unit_branches') {
        $aliases = [
            'unit1' => 'unit1',
            'unit01' => 'unit1',
            'unit3' => 'unit3',
            'unit03' => 'unit3',
            'rcb' => 'rcb',
        ];
    } else {
        $aliases = [
            'adminstaff' => 'administrationstaff',
            'administrationstaff' => 'administrationstaff',
            'officestaff' => 'officestaff',
        ];
    }
    $want = $aliases[$key] ?? $key;

    $stmt = $conn->prepare(
        "SELECT id, name FROM `{$table}` WHERE company_id = ? AND status = 1 ORDER BY id ASC"
    );
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param('i', $companyId);
    $stmt->execute();
    $res = $stmt->get_result();
    $exact = 0;
    $prefix = 0;
    while ($res && ($row = $res->fetch_assoc())) {
        $nk = employeeMasterKey($row['name'] ?? '');
        if ($nk === $key || $nk === $want) {
            $exact = (int) $row['id'];
            break;
        }
        if ($prefix <= 0 && $want !== '' && strpos($nk, $want) === 0) {
            $prefix = (int) $row['id'];
        }
        if ($prefix <= 0 && $table === 'unit_branches' && $want === 'rcb' && strpos($nk, 'rcb') !== false) {
            $prefix = (int) $row['id'];
        }
    }
    $stmt->close();
    return $exact > 0 ? $exact : $prefix;
}

/**
 * Read Unit / Category labels stored in extra_note during Excel import.
 * @return array{unit:string,category:string}
 */
function employeeParseUnitCategoryNote($note)
{
    $note = (string) $note;
    $unit = '';
    $category = '';
    if (preg_match('/(?:^|\|)\s*Unit\s*:\s*([^|]+)/i', $note, $m)) {
        $unit = trim($m[1]);
    }
    if (preg_match('/(?:^|\|)\s*Category\s*:\s*([^|]+)/i', $note, $m)) {
        $category = trim($m[1]);
    }
    return ['unit' => $unit, 'category' => $category];
}

/**
 * Drop Unit / Category pieces from extra_note after they are saved on the employee.
 */
function employeeStripUnitCategoryNote($note, $stripUnit, $stripCategory)
{
    $parts = preg_split('/\s*\|\s*/', (string) $note);
    $keep = [];
    foreach ($parts as $part) {
        $part = trim((string) $part);
        if ($part === '') {
            continue;
        }
        if ($stripUnit && preg_match('/^Unit\s*:/i', $part)) {
            continue;
        }
        if ($stripCategory && preg_match('/^Category\s*:/i', $part)) {
            continue;
        }
        $keep[] = $part;
    }
    return implode(' | ', $keep);
}

/**
 * Fill empty unit_branch_id / category_id from extra_note for every employee.
 * Safe to re-run: already filled fields are left as they are.
 * @return array{unit:int,category:int,notes:int,unmatched:int}
 */
function employeeBackfillUnitCategoryFromNotes($conn)
{
    ensureEmployeesTable($conn);
    $out = ['unit' => 0, 'category' => 0, 'notes' => 0, 'unmatched' => 0];
    $res = $conn->query(
        "SELECT id, company_id, extra_note, unit_branch_id, category_id
         FROM employees
         WHERE extra_note IS NOT NULL AND TRIM(extra_note) <> ''
           AND (extra_note LIKE '%Unit:%' OR extra_note LIKE '%Category:%')"
    );
    if (!$res) {
        return $out;
    }
    $up = $conn->prepare(
        'UPDATE employees SET unit_branch_id = NULLIF(?, 0), category_id = NULLIF(?, 0), extra_note = ? WHERE id = ?'
    );
    if (!$up) {
        return $out;
    }
    while ($row = $res->fetch_assoc()) {
        $companyId = (int) ($row['company_id'] ?? 0);
        $parsed = employeeParseUnitCategoryNote($row['extra_note'] ?? '');
        $unitId = (int) ($row['unit_branch_id'] ?? 0);
        $catId = (int) ($row['category_id'] ?? 0);
        $stripUnit = false;
        $stripCat = false;

        if ($unitId <= 0 && $parsed['unit'] !== '') {
            $unitId = employeeMatchCompanyMasterId($conn, 'unit_branches', $parsed['unit'], $companyId);
            if ($unitId > 0) {
                $out['unit']++;
                $stripUnit = true;
            } else {
                $out['unmatched']++;
            }
        } elseif ($unitId > 0 && $parsed['unit'] !== '') {
            $stripUnit = true;
        }

        if ($catId <= 0 && $parsed['category'] !== '') {
            $catId = employeeMatchCompanyMasterId($conn, 'employee_categories', $parsed['category'], $companyId);
            if ($catId > 0) {
                $out['category']++;
                $stripCat = true;
            } else {
                $out['unmatched']++;
            }
        } elseif ($catId > 0 && $parsed['category'] !== '') {
            $stripCat = true;
        }

        if (!$stripUnit && !$stripCat) {
            continue;
        }
        $note = employeeStripUnitCategoryNote($row['extra_note'] ?? '', $stripUnit, $stripCat);
        $id = (int) $row['id'];
        $up->bind_param('iisi', $unitId, $catId, $note, $id);
        if ($up->execute()) {
            $out['notes']++;
        }
    }
    $up->close();
    return $out;
}

/**
 * Find or create a company-scoped master row (unit branch / category) by name.
 */
function employeeImportEnsureCompanyMaster($conn, $table, $name, $companyId)
{
    $allowed = ['unit_branches' => true, 'employee_categories' => true];
    $name = trim((string) $name);
    $companyId = (int) $companyId;
    if ($name === '' || $companyId <= 0 || empty($allowed[$table])) {
        return 0;
    }
    $matched = employeeMatchCompanyMasterId($conn, $table, $name, $companyId);
    if ($matched > 0) {
        return $matched;
    }
    if ($table === 'unit_branches') {
        $ins = $conn->prepare(
            'INSERT INTO unit_branches (company_id, name, address, sort_order, status) VALUES (?, ?, NULL, 0, 1)'
        );
    } else {
        $ins = $conn->prepare(
            'INSERT INTO employee_categories (company_id, name, sort_order, status) VALUES (?, ?, 0, 1)'
        );
    }
    if (!$ins) {
        return 0;
    }
    $ins->bind_param('is', $companyId, $name);
    $ok = $ins->execute();
    $id = $ok ? (int) $conn->insert_id : 0;
    $ins->close();
    return $id;
}

/**
 * Import helper: create the department master if it does not exist yet. Returns department id (0 on failure).
 */
function employeeImportEnsureDepartment($conn, $name, $companyId)
{
    $name = trim((string) $name);
    $companyId = (int) $companyId;
    if ($name === '') {
        return 0;
    }
    $icon = 'fa-building';
    $color = '#0c54a0';
    $stmt = $conn->prepare(
        'INSERT INTO departments (department_name, icon_class, icon_color, sort_order, status, company_id)
         VALUES (?, ?, ?, 0, 1, NULLIF(?, 0))'
    );
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param('sssi', $name, $icon, $color, $companyId);
    $ok = $stmt->execute();
    $id = $ok ? (int) $conn->insert_id : 0;
    $stmt->close();
    return $id;
}

/**
 * Import helper: create the designation master if missing (matched case-insensitively per company).
 * @return bool true when a new master row was created
 */
function employeeImportEnsureDesignation($conn, $name, $companyId)
{
    static $seen = [];
    $name = trim((string) $name);
    $companyId = (int) $companyId;
    if ($name === '') {
        return false;
    }
    $key = $companyId . '|' . mb_strtolower($name);
    if (isset($seen[$key])) {
        return false;
    }
    $seen[$key] = true;

    $chk = $conn->prepare(
        'SELECT id FROM designations
         WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) AND (company_id = ? OR company_id IS NULL OR ? = 0) LIMIT 1'
    );
    if (!$chk) {
        return false;
    }
    $chk->bind_param('sii', $name, $companyId, $companyId);
    $chk->execute();
    $exists = $chk->get_result()->fetch_assoc();
    $chk->close();
    if ($exists) {
        return false;
    }
    $ins = $conn->prepare(
        "INSERT INTO designations (code, name, description, sort_order, status, company_id)
         VALUES ('', ?, '', 0, 1, NULLIF(?, 0))"
    );
    if (!$ins) {
        return false;
    }
    $ins->bind_param('si', $name, $companyId);
    $ok = $ins->execute();
    $ins->close();
    return (bool) $ok;
}

/**
 * Allow employees.department_id = NULL (import with missing department; fix later manually).
 */
function employeeEnsureDepartmentNullable($conn)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $res = $conn->query("SHOW COLUMNS FROM employees LIKE 'department_id'");
    $col = $res ? $res->fetch_assoc() : null;
    if ($col && strtoupper((string) ($col['Null'] ?? '')) === 'NO') {
        $conn->query('ALTER TABLE employees MODIFY department_id INT NULL');
    }
}

/**
 * Import employees from CSV / XLS / XLSX.
 * Required fields left blank (or "-") are saved as NULL/blank so they can be filled manually later.
 * @return array{success:int,skipped:int,errors:int,error_log:string[]}
 */
function employeeImportFile($conn, $filePath, $originalName, $defaultDeptId = 0, $createdBy = 0)
{
    require_once __DIR__ . '/attendance_helper.php';
    require_once __DIR__ . '/date_helper.php';

    ensureEmployeesTable($conn);
    if (unitScopeActive() && unitScopeUnitId() <= 0) {
        throw new RuntimeException('No unit is assigned to your employee record. Contact Admin.');
    }
    if (!function_exists('ensureMasterTables')) {
        require_once __DIR__ . '/master_helper.php';
    }
    if (function_exists('ensureMasterTables')) {
        ensureMasterTables($conn);
    }
    // New employees continue from the last existing id (after deletes AUTO_INCREMENT may be far ahead)
    $maxRes = $conn->query('SELECT COALESCE(MAX(id), 0) AS m FROM employees');
    $nextId = $maxRes ? ((int) ($maxRes->fetch_assoc()['m'] ?? 0)) + 1 : 0;
    if ($nextId > 0) {
        $conn->query('ALTER TABLE employees AUTO_INCREMENT = ' . $nextId);
    }
    $ext = strtolower(pathinfo((string) $originalName, PATHINFO_EXTENSION));
    $rows = attendanceReadSpreadsheet($filePath, $ext);

    $success = 0;
    $skipped = 0;
    $errors = 0;
    $errorLog = [];
    $createdDepartments = [];
    $createdDesignations = [];
    $lineNo = 1; // header = 1, first data = 2

    $insertSql = "INSERT INTO employees (
        employee_code, biometric_user_id, pay_type, department_id, company_id, sub_department_id, employee_name, father_husband_name,
        permanent_address, present_address, mobile_number, emergency_mobile,
        aadhar_number, pan_number, date_of_birth, designation, date_of_joining, date_of_exit,
        shift_type, shift_time, pf_deduction, uan_number,
        bank_name, bank_account_number, ifsc_code, bank_branch_address,
        decided_salary, reporting_head, extra_note, week_off_day,
        week_off_benefits, holiday_benefits, overtime_benefits, main_contractor_id, created_by, status
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)";

    $stmt = $conn->prepare($insertSql);
    if (!$stmt) {
        throw new RuntimeException('Could not prepare employee insert: ' . $conn->error);
    }

    foreach ($rows as $row) {
        $lineNo++;
        $row = employeeImportCanonRow($row);
        $name = formatPersonName(employeeImportGet($row, ['employee_name', 'name']));
        if ($name === '') {
            // empty row
            if (count(array_filter($row, static function ($v) {
                return trim((string) $v) !== '';
            })) === 0) {
                continue;
            }
            // relaxed: keep row, name left blank (fill manually)
            $errorLog[] = "Row {$lineNo}: Employee Name blank — saved empty (fill later).";
        }

        $deptName = employeeImportGet($row, ['department', 'department_name']);
        // Department Join Employee import → always lock to that department
        if ($defaultDeptId > 0) {
            $departmentId = (int) $defaultDeptId;
        } else {
            $departmentId = employeeImportFindDepartmentId($conn, $deptName, 0);
        }
        if ($departmentId <= 0 && $deptName !== '' && (int) $defaultDeptId <= 0) {
            // Department master missing (e.g. fresh live DB) → create it automatically
            $wcid = function_exists('getWriteCompanyId') ? (int) getWriteCompanyId() : 0;
            $newDeptId = employeeImportEnsureDepartment($conn, $deptName, $wcid);
            if ($newDeptId > 0) {
                $departmentId = $newDeptId;
                $createdDepartments[mb_strtolower($deptName)] = $deptName;
            }
        }
        if ($departmentId <= 0) {
            $departmentId = null; // relaxed: NULL, fill manually
            $errorLog[] = "Row {$lineNo}: Department \"{$deptName}\" blank/invalid for \"{$name}\" — saved without department.";
        }

        $payType = normalizePayType(employeeImportGet($row, ['pay_type', 'type', 'punch_type']) ?: 'Salary');
        $empCode = strtoupper(employeeImportGet($row, ['employee_code', 'emp_code', 'code']));
        if ($empCode === '') {
            $empCode = generateEmployeeCode($conn, $payType);
        } elseif (!isEmployeeCodeUnique($conn, $empCode, 0)) {
            $skipped++;
            $errorLog[] = "Row {$lineNo}: Code {$empCode} already exists — skipped.";
            continue;
        }
        if (!preg_match('/^[A-Z0-9][A-Z0-9\-_\/]{0,29}$/i', $empCode)) {
            $errors++;
            $errorLog[] = "Row {$lineNo}: Invalid employee code \"{$empCode}\".";
            continue;
        }

        $biometricId = employeeImportGet($row, ['biometric_user_id', 'biometric_id', 'bio_id']);
        if ($biometricId === '') {
            $biometricId = $empCode;
        }

        $dob = parseDateInput(employeeImportGet($row, ['date_of_birth', 'dob', 'birth_date']));
        $doj = parseDateInput(employeeImportGet($row, ['date_of_joining', 'doj', 'joining_date']));
        $doe = parseDateInput(employeeImportGet($row, ['date_of_exit', 'exit_date', 'doe']));

        $companyId = employeeImportDepartmentCompanyId($conn, $departmentId);
        if ($companyId <= 0 && function_exists('getWriteCompanyId')) {
            $companyId = (int) getWriteCompanyId();
        }

        $shiftLabel = employeeImportGet($row, ['shift', 'shift_name']);
        $shiftRow = $shiftLabel !== '' ? employeeImportFindShift($conn, $shiftLabel, $companyId) : null;
        $shiftTypeRaw = employeeImportGet($row, ['shift_type']);
        if ($shiftRow) {
            $shiftType = (($shiftRow['shift_type'] ?? '') === 'Night') ? 'Night' : 'Day';
            $shiftTime = function_exists('formatShiftTimeRange') ? formatShiftTimeRange($shiftRow) : '';
            if ($shiftTime === '') {
                $shiftTime = (string) ($shiftRow['name'] ?? '');
            }
        } else {
            if ($shiftTypeRaw === '') {
                $shiftTypeRaw = $shiftLabel;
            }
            $shiftType = (stripos($shiftTypeRaw, 'night') !== false) ? 'Night' : 'Day';
            $shiftTime = employeeImportGet($row, ['shift_time']);
        }
        $pf = employeeImportYesNo(employeeImportGet($row, ['pf_deduction', 'pf']), 'No');
        $weekOffBen = employeeImportYesNo(employeeImportGet($row, ['week_off_benefits']), 'No');
        $holidayBen = employeeImportYesNo(employeeImportGet($row, ['holiday_benefits']), 'No');
        $overtimeBen = employeeImportYesNo(employeeImportGet($row, ['overtime_benefits']), 'No');

        $salaryRaw = employeeImportGet($row, ['decided_salary', 'salary']);
        $salary = ($salaryRaw === '' || !is_numeric(str_replace(',', '', $salaryRaw)))
            ? null
            : (string) (float) str_replace(',', '', $salaryRaw);

        $father = formatPersonName(employeeImportGet($row, ['father_husband_name', 'father_name', 'husband_name']));
        $designation = employeeImportGet($row, ['designation']);
        if ($designation !== '' && employeeImportEnsureDesignation($conn, $designation, (int) $companyId)) {
            $createdDesignations[mb_strtolower($designation)] = $designation;
        }
        $mobile = employeeImportGet($row, ['mobile_number', 'mobile']);
        $emergency = employeeImportGet($row, ['emergency_mobile', 'emergency']);
        $aadhar = employeeImportGet($row, ['aadhar_number', 'aadhar']);
        $pan = employeeImportGet($row, ['pan_number', 'pan']);
        $permAddr = employeeImportGet($row, ['permanent_address']);
        $presAddr = employeeImportGet($row, ['present_address']);
        $uan = employeeImportGet($row, ['uan_number', 'uan']);
        $bankName = employeeImportGet($row, ['bank_name']);
        $bankAccount = employeeImportGet($row, ['bank_account_number', 'account_number']);
        $bankConfirm = employeeImportGet($row, ['bank_account_number_confirm', 'confirm_account_number']);
        if ($bankConfirm !== '' && $bankAccount !== '' && strtoupper($bankConfirm) !== strtoupper($bankAccount)) {
            $errors++;
            $errorLog[] = "Row {$lineNo}: Bank account and confirm account do not match for \"{$name}\".";
            continue;
        }
        if ($bankAccount === '' && $bankConfirm !== '') {
            $bankAccount = $bankConfirm;
        }
        $ifsc = employeeImportGet($row, ['ifsc_code', 'ifsc']);
        $bankBranch = employeeImportGet($row, ['bank_branch_address', 'bank_branch']);
        $reporting = formatReportingHead(employeeImportGet($row, ['reporting_head', 'reporting_person']));
        $weekOffDay = employeeImportGet($row, ['week_off_day']);
        if ($weekOffDay === '') {
            $weekOffDay = null;
        }
        $extraNote = employeeImportGet($row, ['extra_note', 'remarks', 'remark']);
        $subDeptId = employeeImportFindSubDepartmentId(
            $conn,
            $departmentId,
            employeeImportGet($row, ['sub_department', 'sub_department_name'])
        );
        $mainContractorId = 0;
        $createdByInt = (int) $createdBy;

        $stmt->bind_param(
            'sssiiisssssssssssssssssssssssssssii',
            $empCode,
            $biometricId,
            $payType,
            $departmentId,
            $companyId,
            $subDeptId,
            $name,
            $father,
            $permAddr,
            $presAddr,
            $mobile,
            $emergency,
            $aadhar,
            $pan,
            $dob,
            $designation,
            $doj,
            $doe,
            $shiftType,
            $shiftTime,
            $pf,
            $uan,
            $bankName,
            $bankAccount,
            $ifsc,
            $bankBranch,
            $salary,
            $reporting,
            $extraNote,
            $weekOffDay,
            $weekOffBen,
            $holidayBen,
            $overtimeBen,
            $mainContractorId,
            $createdByInt
        );

        if ($stmt->execute()) {
            $newId = (int) $conn->insert_id;
            if ($newId > 0) {
                $conn->query("UPDATE employees SET import_source = 'excel' WHERE id = " . $newId);
                if (unitScopeUnitId() > 0) {
                    $conn->query('UPDATE employees SET unit_branch_id = ' . unitScopeUnitId() . ' WHERE id = ' . $newId);
                }
                employeeImportApplyExtras($conn, $newId, $row, $departmentId, $companyId);
            }
            $success++;
        } else {
            $errors++;
            $errorLog[] = "Row {$lineNo}: DB error for \"{$name}\" — " . $stmt->error;
        }
    }

    $stmt->close();

    return [
        'success' => $success,
        'skipped' => $skipped,
        'errors' => $errors,
        'error_log' => $errorLog,
        'created_departments' => array_values($createdDepartments),
        'created_designations' => array_values($createdDesignations),
    ];
}

/**
 * Issue / reuse Appointment Letter no for an employee.
 * Series: ASIPL/HR/APPOINT/{FY}/####
 * @return array{ok:bool,appointment_letter_no?:string,error?:string}
 */
function employeeIssueAppointmentLetter($employeeId, $conn = null)
{
    $close = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $close = true;
    }
    ensureEmployeesTable($conn);
    $employeeId = (int) $employeeId;
    if ($employeeId <= 0) {
        if ($close) {
            $conn->close();
        }
        return ['ok' => false, 'error' => 'Invalid employee'];
    }

    $st = $conn->prepare(unitScopeSql(
        'SELECT id, employee_name, appointment_letter_no, appointment_letter_date
         FROM employees WHERE id = ? LIMIT 1'
    ));
    $st->bind_param('i', $employeeId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$row) {
        if ($close) {
            $conn->close();
        }
        return ['ok' => false, 'error' => 'Employee not found'];
    }

    if (!function_exists('recruitmentNextDocNo')) {
        require_once __DIR__ . '/recruitment_helper.php';
    }

    $no = trim((string) ($row['appointment_letter_no'] ?? ''));
    if ($no !== '' && function_exists('recruitmentNormalizeAppointmentLetterNo')) {
        $normalized = recruitmentNormalizeAppointmentLetterNo($no, $row['appointment_letter_date'] ?? null);
        if ($normalized !== '' && $normalized !== $no) {
            $no = $normalized;
            $up = $conn->prepare(
                'UPDATE employees SET appointment_letter_no = ? WHERE id = ?'
            );
            $up->bind_param('si', $no, $employeeId);
            $up->execute();
            $up->close();
        }
    }

    if ($no === '') {
        $no = recruitmentNextDocNo('appointment', $conn);
        $up = $conn->prepare(
            'UPDATE employees SET
                appointment_letter_no = ?,
                appointment_letter_date = CURDATE(),
                appointment_generated_at = NOW()
             WHERE id = ?'
        );
        $up->bind_param('si', $no, $employeeId);
        $up->execute();
        $up->close();
    }

    if ($close) {
        $conn->close();
    }
    return ['ok' => true, 'appointment_letter_no' => $no];
}

