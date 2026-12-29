<?php
/**
 * Unit-scoped data access.
 * A login whose role has own_unit_only = 1 sees only employees of the unit
 * assigned on that login's own employee record (employees.unit_branch_id).
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Employee-linked tables filtered by the unit scope (table => employee column).
 */
function unitScopeTables()
{
    return [
        'employees' => 'id',
        'attendance_day_status' => 'employee_id',
        'attendance_punches' => 'employee_id',
        'biometric_employee_map' => 'employee_id',
        'canteen_guest_orders' => 'host_employee_id',
        'canteen_meal_orders' => 'employee_id',
        'coff_credits' => 'employee_id',
        'coff_usage' => 'employee_id',
        'contractor_employment' => 'employee_id',
        'contractor_operation_sheets' => 'employee_id',
        'contractor_salary' => 'employee_id',
        'department_heads' => 'employee_id',
        'employee_document_notifications' => 'employee_id',
        'employee_family_members' => 'employee_id',
        'employee_leave_balances' => 'employee_id',
        'employee_location_history' => 'employee_id',
        'employee_related_documents' => 'employee_id',
        'employee_salary_details' => 'employee_id',
        'employee_salary_history' => 'employee_id',
        'employee_training_status' => 'employee_id',
        'employee_week_off_history' => 'employee_id',
        'ev_notifications' => 'employee_id',
        'ev_ticket' => 'employee_id',
        'jobwork_entries' => 'employee_id',
        'kpi_sheets' => 'employee_id',
        'leave_notifications' => 'employee_id',
        'leave_requests' => 'employee_id',
        'machine_attendance_logs' => 'employee_id',
        'salary_diary' => 'employee_id',
        'salary_payslips' => 'employee_id',
    ];
}

function unitScopeScript()
{
    $root = str_replace('\\', '/', dirname(__DIR__));
    $file = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if ($file !== '' && stripos($file, $root . '/') === 0) {
        return strtolower(substr($file, strlen($root) + 1));
    }
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $base = defined('APP_BASE') ? (string) APP_BASE : '';
    if ($base !== '' && stripos($script, $base . '/') === 0) {
        $script = substr($script, strlen($base));
    }
    return strtolower(ltrim($script, '/'));
}

/**
 * @return array{unit_id:int,unit_name:string,employee_id:int,company_id:int}|null
 */
function unitScopeCurrent()
{
    static $cacheKey = null;
    static $cache = null;

    $script = unitScopeScript();
    if (in_array($script, ['canteen/order.php', 'canteen/employees_json.php', 'recruitment/apply.php', 'recruitment/apply_save.php', 'recruitment/thankyou.php'], true)) {
        return null;
    }
    if (session_status() === PHP_SESSION_NONE && !isset($_SESSION) && isset($_COOKIE[session_name()]) && !headers_sent()) {
        @session_start();
    }
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    $roleId = (int) ($_SESSION['custom_role_id'] ?? 0);
    $role = (string) ($_SESSION['role'] ?? '');
    if ($userId <= 0 || $roleId <= 0 || $role === 'admin') {
        return null;
    }
    $employeeId = (int) ($_SESSION['employee_id'] ?? 0);
    $key = $userId . ':' . $roleId . ':' . $employeeId;
    if ($cacheKey === $key) {
        return $cache;
    }

    $conn = getDBConnection();
    $scope = null;
    try {
        $col = $conn->query("SHOW COLUMNS FROM roles LIKE 'own_unit_only'");
        if ($col && $col->num_rows > 0) {
            $res = $conn->query('SELECT own_unit_only FROM roles WHERE id = ' . $roleId . ' AND status = 1 LIMIT 1');
            $row = $res ? $res->fetch_assoc() : null;
            if ($row && (int) $row['own_unit_only'] === 1) {
                $er = $conn->query(
                    'SELECT e.unit_branch_id, e.company_id, ub.name AS unit_name
                     FROM employees e LEFT JOIN unit_branches ub ON ub.id = e.unit_branch_id
                     WHERE e.id = ' . $employeeId . ' LIMIT 1'
                );
                $emp = $er ? $er->fetch_assoc() : null;
                $scope = [
                    'unit_id' => (int) ($emp['unit_branch_id'] ?? 0),
                    'unit_name' => (string) ($emp['unit_name'] ?? ''),
                    'employee_id' => $employeeId,
                    'company_id' => (int) ($emp['company_id'] ?? 0),
                ];
            }
        }
    } catch (Throwable $e) {
        $scope = null;
    }
    $conn->close();
    $cacheKey = $key;
    $cache = $scope;
    return $scope;
}

function unitScopeActive()
{
    return unitScopeCurrent() !== null;
}

function unitScopeUnitId()
{
    $scope = unitScopeCurrent();
    return $scope ? (int) $scope['unit_id'] : 0;
}

function unitScopeEmployeeWhere(array $scope)
{
    if ($scope['unit_id'] > 0) {
        return 'unit_branch_id = ' . (int) $scope['unit_id'];
    }
    // No unit on the login's employee record → only that employee's own data.
    return 'id = ' . (int) $scope['employee_id'];
}

/**
 * Run global maintenance work (machine sync) without the unit filter.
 */
function unitScopeBypass(callable $fn)
{
    $GLOBALS['unit_scope_bypass'] = (int) ($GLOBALS['unit_scope_bypass'] ?? 0) + 1;
    try {
        return $fn();
    } finally {
        $GLOBALS['unit_scope_bypass']--;
    }
}

/**
 * Limit a SELECT query to the logged-in user's unit. Other logins get the query unchanged.
 */
function unitScopeSql($sql)
{
    if (!empty($GLOBALS['unit_scope_bypass'])) {
        return $sql;
    }
    $scope = unitScopeCurrent();
    if ($scope === null || !is_string($sql) || !preg_match('/^[\s(]*SELECT\b/i', $sql)) {
        return $sql;
    }
    static $pattern = null;
    $tables = unitScopeTables();
    if ($pattern === null) {
        $names = implode('|', array_map('preg_quote', array_keys($tables)));
        $pattern = '/\b(FROM|JOIN)\s+`?(' . $names . ')`?(?![\w`.])/i';
    }
    if (!preg_match_all($pattern, $sql, $matches, PREG_OFFSET_CAPTURE)) {
        return $sql;
    }

    $literals = [];
    if (preg_match_all("/'(?:[^'\\\\]|\\\\.|'')*'|\"(?:[^\"\\\\]|\\\\.|\"\")*\"/", $sql, $lit, PREG_OFFSET_CAPTURE)) {
        foreach ($lit[0] as $l) {
            $literals[] = [$l[1], $l[1] + strlen($l[0])];
        }
    }

    $reserved = array_flip([
        'WHERE', 'ON', 'USING', 'JOIN', 'INNER', 'LEFT', 'RIGHT', 'CROSS', 'STRAIGHT_JOIN', 'NATURAL',
        'GROUP', 'ORDER', 'LIMIT', 'HAVING', 'UNION', 'FOR', 'LOCK', 'WINDOW', 'USE', 'FORCE', 'IGNORE',
        'PARTITION', 'OUTER', 'PROCEDURE', 'INTO', 'EXCEPT', 'INTERSECT',
    ]);
    $empWhere = unitScopeEmployeeWhere($scope);
    $out = '';
    $pos = 0;
    foreach ($matches[0] as $i => $m) {
        $start = $m[1];
        foreach ($literals as $range) {
            if ($start >= $range[0] && $start < $range[1]) {
                continue 2;
            }
        }
        $keyword = $matches[1][$i][0];
        $table = strtolower($matches[2][$i][0]);
        $end = $start + strlen($m[0]);
        $alias = $table;
        $rest = substr($sql, $end);
        if (preg_match('/^\s+(?:AS\s+)?(`?)([A-Za-z_][A-Za-z0-9_]*)\1/i', $rest, $a)) {
            if ($a[1] === '`' || !isset($reserved[strtoupper($a[2])])) {
                $alias = $a[2];
                $end += strlen($a[0]);
            }
        }
        $col = $tables[$table];
        $where = $table === 'employees'
            ? $empWhere
            : "`{$col}` IN (SELECT id FROM employees WHERE {$empWhere})";
        $out .= substr($sql, $pos, $start - $pos)
            . $keyword . " (SELECT * FROM `{$table}` WHERE {$where}) AS `{$alias}`";
        $pos = $end;
    }
    return $out . substr($sql, $pos);
}

/**
 * @return array<int,bool>
 */
function unitScopeEmployeeIdSet()
{
    static $set = null;
    if ($set !== null) {
        return $set;
    }
    $set = [];
    $scope = unitScopeCurrent();
    if ($scope === null) {
        return $set;
    }
    $conn = getDBConnection();
    $res = $conn->query('SELECT id FROM employees WHERE ' . unitScopeEmployeeWhere($scope));
    while ($res && ($row = $res->fetch_assoc())) {
        $set[(int) $row['id']] = true;
    }
    $conn->close();
    return $set;
}

function unitScopeAllowsEmployee($employeeId)
{
    $employeeId = (int) $employeeId;
    if (!unitScopeActive() || $employeeId <= 0) {
        return true;
    }
    $set = unitScopeEmployeeIdSet();
    return isset($set[$employeeId]);
}

/**
 * Whether a write action is allowed for a unit-scoped login.
 * Logins without a unit scope keep their existing behaviour.
 */
function unitScopeCanWrite($module, $action = 'edit')
{
    if (!unitScopeActive()) {
        return true;
    }
    require_once __DIR__ . '/permission_helper.php';
    return canAccess($module, $action);
}

/**
 * Write endpoints that do not check role permissions themselves (script => [module, action]).
 */
function unitScopeWritePages()
{
    return [
        'employees/import.php' => ['employees', 'add'],
        'employees/salary_save.php' => ['employees', 'edit'],
        'employees/salary_revise.php' => ['employees', 'edit'],
        'attendance/manual_save.php' => ['attendance', 'edit'],
        'leave/allocate.php' => ['leave', 'edit'],
        'leave/balance_save.php' => ['leave', 'edit'],
        'payroll/structure_edit.php' => ['payroll', 'edit'],
        'payroll/structure_save.php' => ['payroll', 'edit'],
        'payroll/diary_save.php' => ['payroll', 'edit'],
        'payroll/generate_save.php' => ['payroll', 'add'],
        'payroll/jobwork_save.php' => ['payroll', 'edit'],
        'payroll/jobwork_delete.php' => ['payroll', 'edit'],
        'payroll/register_lock.php' => ['payroll', 'edit'],
        'payroll/approval_action.php' => ['payroll', 'edit'],
    ];
}

/**
 * Block direct access to another unit's employee records through request parameters.
 */
function unitScopeGuardRequest()
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    if (!unitScopeActive()) {
        return;
    }

    $script = unitScopeScript();
    $ids = [];
    foreach ([$_GET, $_POST] as $src) {
        foreach (['employee_id', 'emp_id'] as $key) {
            if (!isset($src[$key])) {
                continue;
            }
            foreach ((array) $src[$key] as $v) {
                if (is_scalar($v) && (int) $v > 0) {
                    $ids[(int) $v] = true;
                }
            }
        }
    }

    $rawId = $_POST['id'] ?? $_GET['id'] ?? 0;
    $rowId = is_scalar($rawId) ? (int) $rawId : 0;
    $denied = false;
    $writePages = unitScopeWritePages();
    if (isset($writePages[$script])) {
        [$module, $action] = $writePages[$script];
        $denied = !unitScopeCanWrite($module, $action);
    } elseif ($script === 'canteen/index.php' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $denied = !unitScopeCanWrite('employees', 'edit');
    }
    if ($rowId > 0) {
        $employeePages = [
            'employees/view.php', 'employees/save.php', 'employees/edit.php', 'employees/delete.php',
            'employees/induction.php', 'employees/experience_letter.php', 'employees/pdf.php',
            'employees/appointment_letter.php', 'employees/salary.php',
            'hr/employee_lookup.php', 'contractor/employees/edit.php',
        ];
        if (in_array($script, $employeePages, true)) {
            $ids[$rowId] = true;
        }
        $rowTables = [
            'contractor/employment/delete.php' => 'contractor_employment',
            'contractor/employment/save.php' => 'contractor_employment',
            'contractor/employment/edit.php' => 'contractor_employment',
            'contractor/operations/delete.php' => 'contractor_operation_sheets',
            'contractor/operations/save.php' => 'contractor_operation_sheets',
            'contractor/operations/edit.php' => 'contractor_operation_sheets',
            'contractor/operations/generate.php' => 'contractor_operation_sheets',
            'contractor/operations/print_sheet.php' => 'contractor_operation_sheets',
            'payroll/jobwork_delete.php' => 'jobwork_entries',
            'leave/action.php' => 'leave_requests',
            'employee_voice/view.php' => 'ev_ticket',
        ];
        if (isset($rowTables[$script])) {
            $conn = getDBConnection();
            try {
                $res = $conn->query("SELECT employee_id FROM `{$rowTables[$script]}` WHERE id = {$rowId} LIMIT 1");
                if ($res && ($row = $res->fetch_assoc())) {
                    $eid = (int) $row['employee_id'];
                    if ($eid <= 0) {
                        $denied = true;
                    }
                    $ids[$eid] = true;
                }
            } catch (Throwable $e) {
                // Table may not exist yet.
            }
            $conn->close();
        }
    }

    foreach (array_keys($ids) as $eid) {
        if (!unitScopeAllowsEmployee($eid)) {
            $denied = true;
            break;
        }
    }

    if ($denied) {
        require_once __DIR__ . '/../config/app.php';
        if (!headers_sent()) {
            redirectWithToast(app_url('hr/dashboard.php'), 'Access denied.', 'error');
        }
        exit;
    }
}
