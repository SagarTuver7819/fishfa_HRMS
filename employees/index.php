<?php
/**
 * employees/index.php
 * Employee Listing (Department-wise OR All Departments Report)
 * Uses server-side DataTable → light page load even with many rows
 *
 * Usage:
 *   employees/index.php?department_id=1   → one department
 *   employees/index.php                   → ALL employees report
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/unit_scope.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/employee_helper.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';

$deptId = isset($_GET['department_id']) ? (int) $_GET['department_id'] : 0;
requireAccess('employees', 'view', $deptId);
$view   = isset($_GET['view']) && $_GET['view'] === 'exit' ? 'exit' : 'active';
$isExit = ($view === 'exit');
$department = null;
$isAllReport = ($deptId <= 0);

if (!$isAllReport) {
    $department = getDepartmentById($deptId);
    if (!$department) {
        header('Location: ' . app_url('dashboard.php'));
        exit;
    }
}
$isOnFieldDept = (!$isAllReport && $department) ? isSalesOnFieldDepartment($department) : false;

if ($isExit) {
    $pageTitle = $isAllReport ? 'Exit Employee List (All Departments)' : ('Exit Employee List — ' . $department['department_name']);
} else {
    $pageTitle = $isAllReport ? 'All Employees Report' : 'Join Employee';
}

$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];

// Sidebar layout for grid pages
$useSidebar = true;
$sidebarMode = $isAllReport ? 'employees' : 'department';
$sidebarDeptId = $deptId;
$sidebarActive = $isExit ? 'exit_employee' : ($isAllReport ? 'all_employees' : 'join_employee');

require_once __DIR__ . '/../includes/header.php';

$toastMsg = '';
$toastType = 'success';
if (isset($_GET['msg'])) {
    $map = [
        'added'   => 'Employee added successfully.',
        'updated' => 'Employee updated successfully.',
        'deleted' => 'Employee deleted successfully.',
        'saved'   => 'Employee saved successfully.',
    ];
    $toastMsg = $map[$_GET['msg']] ?? '';
}

$activeCount = countActiveEmployeesByDepartment($deptId);
$exitCount   = countExitEmployeesByDepartment($deptId);

$activeListUrl = app_url('employees/index.php' . ($deptId > 0 ? '?department_id=' . $deptId : ''));
$exitListUrl   = app_url('employees/exit_list.php' . ($deptId > 0 ? '?department_id=' . $deptId : ''));

$ajaxUrl = app_url('employees/ajax_list.php?view=' . $view . ($deptId > 0 ? ('&department_id=' . $deptId) : ''));
$navBack = navResolveBack([
    'department_id' => $deptId,
    'fallback' => $isAllReport ? 'dashboard' : 'modules',
    'prefer_dept' => !$isAllReport,
]);
$backUrl = $navBack['url'];
$backLabel = $navBack['label'];
$addUrl = app_url('employees/add.php' . ($deptId > 0 ? ('?department_id=' . $deptId) : ''));
$excelUrl = app_url('employees/export_excel.php?view=' . $view . ($deptId > 0 ? ('&department_id=' . $deptId) : ''));

// Filter dropdown options (company scoped)
require_once __DIR__ . '/../includes/company_helper.php';
$filterConn = getDBConnection();
$filterScope = '';
if (function_exists('seesAllCompanies') && !seesAllCompanies() && getCurrentCompanyId() > 0) {
    $filterScope = ' AND company_id = ' . (int) getCurrentCompanyId();
}
$canFilterAllCompanies = (function_exists('isSystemAdminUser') && isSystemAdminUser())
    || (function_exists('seesAllCompanies') && seesAllCompanies());
$filterCompanies = getActiveCompanies($filterConn);
$showCompanyFilter = true;
if (!$canFilterAllCompanies && getCurrentCompanyId() > 0) {
    $cidNow = (int) getCurrentCompanyId();
    $filterCompanies = array_values(array_filter($filterCompanies, static function ($c) use ($cidNow) {
        return (int) ($c['id'] ?? 0) === $cidNow;
    }));
}
if ($canFilterAllCompanies) {
    $filterScope = '';
}
$filterDepts = [];
if ($isAllReport) {
    $allowedFilterDepts = allowedDepartmentsFor('employees', 'view');
    $fq = $filterConn->query("SELECT id, department_name, company_id FROM departments WHERE status = 1{$filterScope} ORDER BY department_name");
    while ($fq && ($fr = $fq->fetch_assoc())) {
        if (is_array($allowedFilterDepts) && !in_array((int) $fr['id'], array_map('intval', $allowedFilterDepts), true)) {
            continue;
        }
        $filterDepts[] = $fr;
    }
}
$filterDesigs = [];
$fdWhere = "designation IS NOT NULL AND TRIM(designation) <> ''{$filterScope}" . ($deptId > 0 ? ' AND department_id = ' . (int) $deptId : '');
$fq = $filterConn->query(unitScopeSql("SELECT DISTINCT TRIM(designation) AS d FROM employees WHERE {$fdWhere} ORDER BY d"));
while ($fq && ($fr = $fq->fetch_assoc())) {
    $filterDesigs[] = $fr['d'];
}
?>

<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo htmlspecialchars($backUrl); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <?php echo htmlspecialchars($backLabel); ?>
        </a>
        <div class="toolbar-actions">
            <?php if (!$isAllReport): ?>
                <a href="<?php echo app_url('employees/index.php' . ($isExit ? '?view=exit' : '')); ?>" class="btn-secondary">
                    <i class="fa-solid fa-users"></i> All Employees
                </a>
            <?php endif; ?>
            <a href="<?php echo htmlspecialchars($excelUrl); ?>" class="btn-secondary">
                <i class="fa-solid fa-file-excel"></i> Excel
            </a>
            <?php if (!$isExit && canAccess('employees', 'add', $deptId)): ?>
            <a href="<?php echo htmlspecialchars(app_url('employees/import.php') . ($deptId > 0 ? ('?department_id=' . $deptId) : '')); ?>"
               class="btn-secondary"
               title="<?php echo $deptId > 0 ? ('Import into ' . htmlspecialchars($department['department_name'])) : 'Import employees (all departments)'; ?>">
                <i class="fa-solid fa-file-import"></i>
                <?php echo $deptId > 0 ? 'Import Employee' : 'Import Employee'; ?>
                <?php if ($deptId > 0): ?>
                    <span class="btn-dept-tag"><?php echo htmlspecialchars($department['department_name']); ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
            <?php if ($isAllReport && function_exists('isAdmin') && isAdmin() && !$isExit): ?>
                <a href="<?php echo app_url('roles/bulk_employee_logins.php'); ?>" class="btn-secondary">
                    <i class="fa-solid fa-key"></i> Employee Logins
                </a>
                <?php /*
                <a href="<?php echo app_url('employees/sync_reference.php'); ?>" class="btn-secondary">
                    <i class="fa-solid fa-cloud-arrow-down"></i> Sync from Reference
                </a>
                */ ?>
            <?php endif; ?>
            <button type="button" id="empFilterToggle" class="btn-secondary emp-filter-toggle" aria-expanded="false" aria-controls="empFilterForm">
                <i class="fa-solid fa-filter"></i> Filter
                <span class="emp-filter-count" id="empFilterCount" hidden></span>
            </button>
            <?php if (!$isExit && canAccess('employees', 'add', $deptId)): ?>
                <a href="<?php echo htmlspecialchars($addUrl); ?>" class="btn-primary">
                    <i class="fa-solid fa-plus"></i> Add Employee
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="list-header">
        <div>
            <h1><?php echo $isExit ? 'Exit Employee List' : ($isAllReport ? 'All Employees Report' : 'Join Employee'); ?></h1>
            <p>
                <?php if ($isExit): ?>
                    <?php echo $isAllReport ? 'All departments · Deactive & Exited employees' : (htmlspecialchars($department['department_name']) . ' · Deactive & Exited employees'); ?>
                <?php elseif ($isAllReport): ?>
                    All departments
                <?php else: ?>
                    <?php echo htmlspecialchars($department['department_name']); ?> · Employee Listing
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Active vs Exit Employee Tabs -->
    <div class="emp-nav-tabs">
        <a href="<?php echo htmlspecialchars($activeListUrl); ?>" class="emp-nav-tab <?php echo !$isExit ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-check"></i>
            <span>Active Employees</span>
            <span class="emp-tab-badge"><?php echo (int) $activeCount; ?></span>
        </a>
        <a href="<?php echo htmlspecialchars($exitListUrl); ?>" class="emp-nav-tab is-exit <?php echo $isExit ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-xmark"></i>
            <span>Exit Employee List</span>
            <span class="emp-tab-badge"><?php echo (int) $exitCount; ?></span>
        </a>
    </div>

    <div class="data-card data-card-pad">
        <form class="emp-filter-bar" id="empFilterForm" autocomplete="off" hidden>
            <div class="emp-filter-item emp-filter-search">
                <label for="empFilterSearch">Search</label>
                <div class="emp-filter-search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="empFilterSearch" class="form-control" placeholder="Name, code or mobile">
                </div>
            </div>
            <?php if ($showCompanyFilter): ?>
            <div class="emp-filter-item">
                <label for="empFilterCompany">Company</label>
                <select id="empFilterCompany" class="form-control" data-placeholder="All Companies">
                    <option value="">All Companies</option>
                    <?php foreach ($filterCompanies as $fc): ?>
                        <option value="<?php echo (int) $fc['id']; ?>"><?php echo htmlspecialchars($fc['company_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <?php if ($isAllReport): ?>
            <div class="emp-filter-item">
                <label for="empFilterDept">Department</label>
                <select id="empFilterDept" class="form-control" data-placeholder="All Departments">
                    <option value="">All Departments</option>
                    <option value="-1">— No department —</option>
                    <?php foreach ($filterDepts as $fd): ?>
                        <option value="<?php echo (int) $fd['id']; ?>" data-company-id="<?php echo (int) ($fd['company_id'] ?? 0); ?>"><?php echo htmlspecialchars($fd['department_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="emp-filter-item">
                <label for="empFilterDesig">Designation</label>
                <select id="empFilterDesig" class="form-control" data-placeholder="All Designations">
                    <option value="">All Designations</option>
                    <?php foreach ($filterDesigs as $fg): ?>
                        <option value="<?php echo htmlspecialchars($fg); ?>"><?php echo htmlspecialchars($fg); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="emp-filter-actions">
                <button type="submit" id="empFilterApply" class="btn-primary">
                    <i class="fa-solid fa-magnifying-glass"></i> Search
                </button>
                <button type="button" id="empFilterClear" class="btn-secondary">
                    <i class="fa-solid fa-rotate-left"></i> Clear
                </button>
            </div>
        </form>
        <div class="table-wrap">
            <table id="employeesTable" class="display data-table nowrap" style="width:100%">
                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Emp. Code</th>
                        <th>Employee Name</th>
                        <?php if ($isAllReport): ?>
                            <th>Department</th>
                        <?php endif; ?>
                        <th>Type</th>
                        <th>Designation</th>
                        <?php if (!empty($isOnFieldDept)): ?>
                            <th>Assigned State</th>
                            <th>Location</th>
                        <?php endif; ?>
                        <th>Mobile</th>
                        <th>Joining Date</th>
                        <?php if ($isExit): ?>
                            <th>Exit Date</th>
                        <?php endif; ?>
                        <th>Shift</th>
                        <?php if ($isExit): ?>
                            <th>Status</th>
                        <?php endif; ?>
                        <th>PDF</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</main>

<script>
    window.EMP_TOAST_MSG   = <?php echo json_encode($toastMsg); ?>;
    window.EMP_TOAST_TYPE  = <?php echo json_encode($toastType); ?>;
    window.EMP_AJAX_URL    = <?php echo json_encode($ajaxUrl . ($isOnFieldDept ? '&on_field=1' : '')); ?>;
    window.EMP_IS_ALL      = <?php echo $isAllReport ? 'true' : 'false'; ?>;
    window.EMP_IS_EXIT     = <?php echo $isExit ? 'true' : 'false'; ?>;
    window.EMP_IS_ON_FIELD = <?php echo $isOnFieldDept ? 'true' : 'false'; ?>;
    <?php
    // Action col indexes: PDF + Action at end
    // Base active dept: Sr,Code,Name,Type,Desig,Mobile,Join,Shift,PDF,Action => PDF=8 Action=9
    // On-field adds State+Location after Designation => PDF=10 Action=11
    if ($isExit) {
        if ($isAllReport) {
            $pdfCol = 11; $actCol = 12;
        } elseif ($isOnFieldDept) {
            $pdfCol = 12; $actCol = 13;
        } else {
            $pdfCol = 10; $actCol = 11;
        }
    } else {
        if ($isAllReport) {
            $pdfCol = 9; $actCol = 10;
        } elseif ($isOnFieldDept) {
            $pdfCol = 10; $actCol = 11;
        } else {
            $pdfCol = 8; $actCol = 9;
        }
    }
    ?>
    window.EMP_ACTION_COLS = <?php echo json_encode([$pdfCol, $actCol]); ?>;
    window.EMP_APP_BASE    = <?php echo json_encode(APP_BASE); ?>;
    window.EMP_DEPT_ID     = <?php echo (int) $deptId; ?>;
</script>

<?php
$extraJs = [
    'https://code.jquery.com/jquery-3.7.1.min.js',
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/employees_list.js?v=' . (string) @filemtime(__DIR__ . '/../assets/js/employees_list.js'),
];
require_once __DIR__ . '/../includes/footer.php';
?>
