<?php
/**
 * Multi-company helper — schema, session scope, company lists
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Ensure companies + related schema and migrate legacy single-tenant data.
 */
function ensureCompaniesSchema($conn = null, $force = false)
{
    static $ready = false;
    if ($ready && !$force) {
        return;
    }
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }

    $conn->query(
        "CREATE TABLE IF NOT EXISTS companies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_name VARCHAR(150) NOT NULL,
            address TEXT DEFAULT NULL,
            login_logo VARCHAR(255) DEFAULT NULL,
            dashboard_logo VARCHAR(255) DEFAULT NULL,
            company_logo VARCHAR(255) DEFAULT NULL,
            header_details TEXT DEFAULT NULL,
            footer_details TEXT DEFAULT NULL,
            status TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_companies_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $conn->query(
        "CREATE TABLE IF NOT EXISTS unit_branches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            name VARCHAR(150) NOT NULL,
            address TEXT DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            status TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_unit_branches_company (company_id),
            INDEX idx_unit_branches_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $conn->query(
        "CREATE TABLE IF NOT EXISTS employee_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            name VARCHAR(150) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            status TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_emp_categories_company (company_id),
            INDEX idx_emp_categories_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // Schema only — companies / unit branches / categories / dept / designation / shift
    // data is managed via Masters (no auto INSERT on db_sync)

    $defaultCompanyId = 0;
    $fr = $conn->query(
        "SELECT id FROM companies
         WHERE status = 1 AND company_name LIKE 'Fishfa%'
         ORDER BY id ASC LIMIT 1"
    );
    if ($fr && ($r = $fr->fetch_assoc())) {
        $defaultCompanyId = (int) $r['id'];
    }
    if ($defaultCompanyId <= 0) {
        $fr = $conn->query('SELECT id FROM companies WHERE status = 1 ORDER BY id ASC LIMIT 1');
        if ($fr && ($r = $fr->fetch_assoc())) {
            $defaultCompanyId = (int) $r['id'];
        }
    }

    $scopedTables = [
        'users',
        'employees',
        'departments',
        'designations',
        'shifts',
        'salary_components',
    ];
    foreach ($scopedTables as $table) {
        companyEnsureColumn($conn, $table, 'company_id', 'INT NULL DEFAULT NULL');
    }
    companyEnsureColumn($conn, 'users', 'see_all_companies', 'TINYINT(1) NOT NULL DEFAULT 0');

    if ($defaultCompanyId > 0) {
        foreach ($scopedTables as $table) {
            if (!companyTableExists($conn, $table)) {
                continue;
            }
            $conn->query(
                "UPDATE `{$table}` SET company_id = {$defaultCompanyId}
                 WHERE company_id IS NULL" . ($table === 'users' ? " AND role <> 'admin'" : '')
            );
        }

        $adminCheck = $conn->query(
            "SELECT id FROM users WHERE role = 'admin' AND status = 1 AND company_id IS NULL LIMIT 1"
        );
        if (!$adminCheck || $adminCheck->num_rows === 0) {
            $aid = $conn->query("SELECT id FROM users WHERE role = 'admin' AND status = 1 ORDER BY id ASC LIMIT 1");
            if ($aid && ($ar = $aid->fetch_assoc())) {
                $id = (int) $ar['id'];
                $conn->query("UPDATE users SET company_id = NULL WHERE id = {$id}");
            }
        }
    }

    $ready = true;
    if ($closeAfter) {
        $conn->close();
    }
}

/**
 * Seed Fishfa unit / branches from master sheet (safe re-run by name + company_id)
 */
function companySeedFishfaUnitBranches($conn, $companyId)
{
    $companyId = (int) $companyId;
    if ($companyId <= 0) {
        return 0;
    }
    $branches = [
        [
            'name' => 'Unit - 1 Plant & Corporate Office',
            'address' => 'Plote Number G-1357/58/59/60, Lodhika GIDC, Metoda, Rajkot, Gujarat, 360021',
            'sort' => 1,
        ],
        [
            'name' => 'Unit - 3 Crumb Division - Chhapra',
            'address' => 'Revenue Survey No 42- Old Rs No 181P 14, Plot No 1 To 20, Taluka-Lodhika, Chhapra, Rajkot, Gujarat, 360021',
            'sort' => 2,
        ],
        [
            'name' => 'rCB - Balsar',
            'address' => 'RS No. 238 (Old RS No. 73 P12), Lodhika, Balsar, Rajkot, Gujarat, 360021',
            'sort' => 3,
        ],
    ];

    $added = 0;
    $chk = $conn->prepare(
        'SELECT id FROM unit_branches WHERE company_id = ? AND name = ? LIMIT 1'
    );
    $ins = $conn->prepare(
        'INSERT INTO unit_branches (company_id, name, address, sort_order, status) VALUES (?, ?, ?, ?, 1)'
    );
    $up = $conn->prepare(
        'UPDATE unit_branches SET address = ?, sort_order = ?, status = 1 WHERE id = ?'
    );

    foreach ($branches as $b) {
        $name = $b['name'];
        $addr = $b['address'];
        $sort = (int) $b['sort'];
        $chk->bind_param('is', $companyId, $name);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        if ($row) {
            $id = (int) $row['id'];
            $up->bind_param('sii', $addr, $sort, $id);
            $up->execute();
        } else {
            $ins->bind_param('issi', $companyId, $name, $addr, $sort);
            $ins->execute();
            $added++;
        }
    }
    $chk->close();
    $ins->close();
    $up->close();
    return $added;
}

/**
 * Seed Fishfa employee categories from master sheet (company_id scoped)
 */
function companySeedFishfaCategories($conn, $companyId)
{
    $companyId = (int) $companyId;
    if ($companyId <= 0) {
        return 0;
    }
    // Excel Category master (keep spellings as provided)
    $categories = [
        'Director',
        'Administration Staff',
        'Office Staff',
        'Worker',
        'Appretise',
        'Packing Worker Unit - 1',
        'Sorting Worker Unit - 3',
    ];

    $added = 0;
    $chk = $conn->prepare(
        'SELECT id FROM employee_categories WHERE company_id = ? AND name = ? LIMIT 1'
    );
    $ins = $conn->prepare(
        'INSERT INTO employee_categories (company_id, name, sort_order, status) VALUES (?, ?, ?, 1)'
    );
    $up = $conn->prepare(
        'UPDATE employee_categories SET sort_order = ?, status = 1 WHERE id = ?'
    );

    $keepNames = [];
    foreach ($categories as $i => $name) {
        $sort = $i + 1;
        $keepNames[] = $name;
        $chk->bind_param('is', $companyId, $name);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        if ($row) {
            $id = (int) $row['id'];
            $up->bind_param('ii', $sort, $id);
            $up->execute();
        } else {
            $ins->bind_param('isi', $companyId, $name, $sort);
            $ins->execute();
            $added++;
        }
    }
    $chk->close();
    $ins->close();
    $up->close();

    // Soft-remove old generic Fishfa categories not in Excel list
    if ($keepNames) {
        $placeholders = implode(',', array_fill(0, count($keepNames), '?'));
        $types = 'i' . str_repeat('s', count($keepNames));
        $params = array_merge([$companyId], $keepNames);
        $sql = "UPDATE employee_categories SET status = 0
                WHERE company_id = ? AND status = 1 AND name NOT IN ({$placeholders})";
        $st = $conn->prepare($sql);
        if ($st) {
            $st->bind_param($types, ...$params);
            $st->execute();
            $st->close();
        }
    }

    return $added;
}

/**
 * Seed Fishfa departments from master sheet (company_id scoped)
 */
function companySeedFishfaDepartments($conn, $companyId)
{
    $companyId = (int) $companyId;
    if ($companyId <= 0) {
        return 0;
    }
    // Excel Department master (keep spellings as provided)
    $departments = [
        'Admin',
        'Account & Finance',
        'HR & Admin',
        'Marketing',
        'Export',
        'Purchase',
        'Store',
        'Maintenance',
        'Packing',
        'Q.C. & Q.A.',
        'Production',
        'rCB',
        'Security',
        'Company Secretory',
        'EDP & IT',
        'Bulding, Constrction and Other Construction Work',
    ];

    $added = 0;
    $chk = $conn->prepare(
        'SELECT id FROM departments WHERE company_id = ? AND department_name = ? LIMIT 1'
    );
    $ins = $conn->prepare(
        'INSERT INTO departments (company_id, department_name, icon_class, icon_color, sort_order, status)
         VALUES (?, ?, \'fa-building\', \'#0c54a0\', ?, 1)'
    );
    $up = $conn->prepare(
        'UPDATE departments SET sort_order = ?, status = 1 WHERE id = ?'
    );

    foreach ($departments as $i => $name) {
        $sort = $i + 1;
        $chk->bind_param('is', $companyId, $name);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        if ($row) {
            $id = (int) $row['id'];
            $up->bind_param('ii', $sort, $id);
            $up->execute();
        } else {
            $ins->bind_param('isi', $companyId, $name, $sort);
            $ins->execute();
            $added++;
        }
    }
    $chk->close();
    $ins->close();
    $up->close();

    return $added;
}

/**
 * Seed Fishfa designations from master sheet (company_id scoped)
 */
function companySeedFishfaDesignations($conn, $companyId)
{
    $companyId = (int) $companyId;
    if ($companyId <= 0) {
        return 0;
    }
    // Excel Designation master (keep spellings as provided)
    $designations = [
        ['Assistant to Director - AOD', 'AOD'],
        ['Chife Executive Officer - CEO', 'CEO'],
        ['Assitant General Manager - AGM', 'AGM'],
        ['Head of the Department - HOD', 'HOD'],
        ['General Manager - GM', 'GM'],
        ['Incharge', ''],
        ['Manager', ''],
        ['Assistant Manager', ''],
        ['Assistant', ''],
        ['Executive', ''],
        ['Supervisor', ''],
        ['Helper', ''],
        ['Guard', ''],
        ['Gardner', ''],
        ['Engineer', ''],
        ['Juneer Engineer', ''],
        ['Trainee Engineer', ''],
        ['Management Representative - MR', 'MR'],
    ];

    $added = 0;
    $chk = $conn->prepare(
        'SELECT id FROM designations WHERE company_id = ? AND name = ? LIMIT 1'
    );
    $ins = $conn->prepare(
        'INSERT INTO designations (company_id, code, name, sort_order, status) VALUES (?, ?, ?, ?, 1)'
    );
    $up = $conn->prepare(
        'UPDATE designations SET code = ?, sort_order = ?, status = 1 WHERE id = ?'
    );

    foreach ($designations as $i => $row) {
        $name = $row[0];
        $code = $row[1] !== '' ? $row[1] : null;
        $sort = $i + 1;
        $chk->bind_param('is', $companyId, $name);
        $chk->execute();
        $existing = $chk->get_result()->fetch_assoc();
        if ($existing) {
            $id = (int) $existing['id'];
            $up->bind_param('sii', $code, $sort, $id);
            $up->execute();
        } else {
            $ins->bind_param('issi', $companyId, $code, $name, $sort);
            $ins->execute();
            $added++;
        }
    }
    $chk->close();
    $ins->close();
    $up->close();

    return $added;
}

/**
 * Seed Fishfa shifts from master sheet (company_id scoped)
 */
function companySeedFishfaShifts($conn, $companyId)
{
    $companyId = (int) $companyId;
    if ($companyId <= 0) {
        return 0;
    }
    // Excel Shift master: label, hours (keep time labels as provided)
    $shifts = [
        ['07:00-19:00', '07:00', '19:00', '12'],
        ['19:00-07:00', '19:00', '07:00', '12'],
        ['08:00-18:00', '08:00', '18:00', '10'],
        ['08:30-18:00', '08:30', '18:00', '9.5'],
        ['08:30-20:00', '08:30', '20:00', '11.5'],
        ['08:00-20:00', '08:00', '20:00', '12'],
        ['20:00-08:00', '20:00', '08:00', '12'],
        ['09:30-20:00', '09:30', '20:00', '10.5'],
        ['08:30-19:00', '08:30', '19:00', '10.5'],
        ['09:30 to 18:00', '09:30', '18:00', '8.5'],
        ['06:00 to 18:00', '06:00', '18:00', '12'],
        ['09:00-19:00', '09:00', '19:00', '10'],
        ['09:30-15:30', '09:30', '15:30', '7'],
        ['07:00-18:00', '07:00', '18:00', '11'],
        ['07:00-16:00', '07:00', '16:00', '9'],
        ['09:00-18:00', '09:00', '18:00', '9'],
    ];

    $added = 0;
    $chk = $conn->prepare(
        'SELECT id FROM shifts WHERE company_id = ? AND name = ? LIMIT 1'
    );
    $ins = $conn->prepare(
        'INSERT INTO shifts (company_id, name, shift_type, start_time, end_time, remarks, status)
         VALUES (?, ?, ?, ?, ?, ?, 1)'
    );
    $up = $conn->prepare(
        'UPDATE shifts SET shift_type = ?, start_time = ?, end_time = ?, remarks = ?, status = 1 WHERE id = ?'
    );

    foreach ($shifts as $row) {
        $name = $row[0];
        $start = $row[1] . ':00';
        $end = $row[2] . ':00';
        $hours = (string) $row[3];
        $type = ($row[2] < $row[1]) ? 'Night' : 'Day';
        $remarks = $hours . ' hrs';

        $chk->bind_param('is', $companyId, $name);
        $chk->execute();
        $existing = $chk->get_result()->fetch_assoc();
        if ($existing) {
            $id = (int) $existing['id'];
            $up->bind_param('ssssi', $type, $start, $end, $remarks, $id);
            $up->execute();
        } else {
            $ins->bind_param('isssss', $companyId, $name, $type, $start, $end, $remarks);
            $ins->execute();
            $added++;
        }
    }
    $chk->close();
    $ins->close();
    $up->close();

    return $added;
}

/**
 * Insert company by name if missing (db_sync safe)
 */
function companyEnsureNamedCompany($conn, $name, $address, $loginLogo = null, $dashLogo = null, $header = '', $footer = '')
{
    $name = trim((string) $name);
    if ($name === '') {
        return 0;
    }
    $stmt = $conn->prepare(
        'SELECT id FROM companies WHERE company_name = ? LIMIT 1'
    );
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        $id = (int) $row['id'];
        $conn->query("UPDATE companies SET status = 1 WHERE id = {$id}");
        return $id;
    }
    $legacy = $dashLogo;
    $stmt = $conn->prepare(
        "INSERT INTO companies
         (company_name, address, login_logo, dashboard_logo, company_logo, header_details, footer_details, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1)"
    );
    $stmt->bind_param('sssssss', $name, $address, $loginLogo, $dashLogo, $legacy, $header, $footer);
    $stmt->execute();
    $id = (int) $conn->insert_id;
    $stmt->close();
    return $id;
}

function companyTableExists($conn, $table)
{
    $table = preg_replace('/[^a-z0-9_]/', '', $table);
    $res = $conn->query("SHOW TABLES LIKE '{$table}'");
    return $res && $res->num_rows > 0;
}

function companyEnsureColumn($conn, $table, $column, $definition)
{
    if (!companyTableExists($conn, $table)) {
        return;
    }
    $table = preg_replace('/[^a-z0-9_]/', '', $table);
    $column = preg_replace('/[^a-z0-9_]/', '', $column);
    $res = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    if ($res && $res->num_rows > 0) {
        return;
    }
    $conn->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    $conn->query("ALTER TABLE `{$table}` ADD INDEX idx_{$table}_{$column} (`{$column}`)");
}

function companyTableHasCompanyId($conn, $table)
{
    static $cache = [];
    $table = preg_replace('/[^a-z0-9_]/', '', $table);
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    if (!companyTableExists($conn, $table)) {
        return $cache[$table] = false;
    }
    $res = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE 'company_id'");
    return $cache[$table] = ($res && $res->num_rows > 0);
}

/**
 * @return array<int,array>
 */
function getActiveCompanies($conn = null)
{
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }
    ensureCompaniesSchema($conn);
    $rows = [];
    $res = $conn->query(
        "SELECT id, company_name, address, login_logo, dashboard_logo, company_logo
         FROM companies WHERE status = 1 ORDER BY company_name ASC"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    if ($closeAfter) {
        $conn->close();
    }
    return $rows;
}

/**
 * Active unit / branches. $companyId 0 = all companies.
 * @return array<int,array>
 */
function getActiveUnitBranches($companyId = 0, $conn = null)
{
    return companyActiveNamedRows('unit_branches', (int) $companyId, $conn);
}

/**
 * Active employee categories. $companyId 0 = all companies.
 * @return array<int,array>
 */
function getActiveEmployeeCategories($companyId = 0, $conn = null)
{
    return companyActiveNamedRows('employee_categories', (int) $companyId, $conn);
}

/**
 * @return array<int,array>
 */
function companyActiveNamedRows($table, $companyId, $conn = null)
{
    $allowed = ['unit_branches' => true, 'employee_categories' => true];
    if (empty($allowed[$table])) {
        return [];
    }
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }
    ensureCompaniesSchema($conn);
    $companyId = (int) $companyId;
    $rows = [];
    if ($companyId > 0) {
        $stmt = $conn->prepare(
            "SELECT id, company_id, name FROM `{$table}`
             WHERE status = 1 AND company_id = ?
             ORDER BY sort_order ASC, name ASC"
        );
        if ($stmt) {
            $stmt->bind_param('i', $companyId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($res && ($row = $res->fetch_assoc())) {
                $rows[] = $row;
            }
            $stmt->close();
        }
    } else {
        $res = $conn->query(
            "SELECT id, company_id, name FROM `{$table}`
             WHERE status = 1
             ORDER BY company_id ASC, sort_order ASC, name ASC"
        );
        while ($res && ($row = $res->fetch_assoc())) {
            $rows[] = $row;
        }
    }
    if ($closeAfter) {
        $conn->close();
    }
    return $rows;
}

/**
 * Return master id only when it belongs to the company and is active.
 */
function companyScopedMasterId($conn, $table, $id, $companyId)
{
    $allowed = ['unit_branches' => true, 'employee_categories' => true];
    $id = (int) $id;
    $companyId = (int) $companyId;
    if ($id <= 0 || $companyId <= 0 || empty($allowed[$table]) || !$conn) {
        return 0;
    }
    $stmt = $conn->prepare(
        "SELECT id FROM `{$table}` WHERE id = ? AND company_id = ? AND status = 1 LIMIT 1"
    );
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param('ii', $id, $companyId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? (int) $row['id'] : 0;
}

function getCompanyById($id, $conn = null)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    $closeAfter = false;
    if ($conn === null) {
        $conn = getDBConnection();
        $closeAfter = true;
    }
    ensureCompaniesSchema($conn);
    $stmt = $conn->prepare('SELECT * FROM companies WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($closeAfter) {
        $conn->close();
    }
    return $row ?: null;
}

function getCurrentCompanyId()
{
    return (int) ($_SESSION['company_id'] ?? 0);
}

function isSystemAdminUser()
{
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    if (!empty($_SESSION['is_system_admin'])) {
        return true;
    }
    return false;
}

/**
 * System admin logged in without a single company → see Fishfa + SJ together
 */
function seesAllCompanies()
{
    if (getCurrentCompanyId() > 0) {
        return false;
    }
    if (isSystemAdminUser()) {
        return true;
    }
    return !empty($_SESSION['see_all_companies']);
}

/**
 * Payroll / named login that must see Fishfa + SJ together.
 */
function companyEnableNamedAllCompanyLogin($conn)
{
    if (!$conn || !companyTableExists($conn, 'users')) {
        return;
    }
    $hasCol = $conn->query("SHOW COLUMNS FROM users LIKE 'see_all_companies'");
    if (!$hasCol || $hasCol->num_rows === 0) {
        return;
    }
    $conn->query(
        "UPDATE users u
         LEFT JOIN employees e ON e.id = u.employee_id
         SET u.see_all_companies = 1
         WHERE u.status = 1
           AND (
                UPPER(TRIM(u.username)) = 'FRL002'
                OR UPPER(TRIM(e.employee_name)) = 'TEJAS JAYENDRABHAI BHATT'
           )"
    );
}

/**
 * Company id for INSERT/UPDATE when admin is in "all companies" mode
 */
function getWriteCompanyId()
{
    $cid = getCurrentCompanyId();
    if ($cid > 0) {
        return $cid;
    }
    if (!seesAllCompanies()) {
        return 0;
    }
    $fromPost = (int) ($_POST['company_id'] ?? 0);
    if ($fromPost > 0) {
        return $fromPost;
    }
    $list = getActiveCompanies();
    return !empty($list[0]['id']) ? (int) $list[0]['id'] : 0;
}

function canManageCompanies()
{
    return function_exists('isAdmin') && isAdmin() && isSystemAdminUser();
}

function isCompanyScopedMaster(array $config)
{
    if (array_key_exists('company_scoped', $config)) {
        return (bool) $config['company_scoped'];
    }
    $table = (string) ($config['table'] ?? '');
    return in_array($table, [
        'departments',
        'designations',
        'shifts',
        'salary_components',
        'unit_branches',
        'employee_categories',
    ], true);
}

/**
 * @return array{0:string,1:string,2:array}
 */
function companyScopeSql($alias = '')
{
    $col = $alias !== '' ? "{$alias}.company_id" : 'company_id';
    if (seesAllCompanies()) {
        return ['', '', []];
    }
    $cid = getCurrentCompanyId();
    if ($cid <= 0) {
        return [' AND 1=0', '', []];
    }
    return [" AND {$col} = ?", 'i', [$cid]];
}