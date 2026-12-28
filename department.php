<?php
/**
 * Department Modules Page
 * After clicking a department box on dashboard.
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/employee_helper.php';
require_once __DIR__ . '/includes/master_helper.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permission_helper.php';

$deptId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
requireAccess('departments', 'view', $deptId);
$department = $deptId > 0 ? getDepartmentById($deptId) : null;

$pageTitle = $department ? $department['department_name'] : 'Department';

$useSidebar = true;
$sidebarMode = 'department';
$sidebarDeptId = $deptId;
$sidebarActive = 'modules';

require_once __DIR__ . '/includes/header.php';

if (function_exists('navRemember') && $department) {
    navRemember('modules', ['department_id' => (int) $department['id']]);
}

$empCount = $department ? countEmployeesByDepartment($department['id']) : 0;
$exitEmpCount = $department ? countExitEmployeesByDepartment($department['id']) : 0;
$holidayCount = 0;
if ($department) {
    ensureMasterTables();
    $conn = getDBConnection();
    $did = (int) $department['id'];
    $st = $conn->prepare(
        "SELECT COUNT(*) AS c FROM holidays
         WHERE status = 1 AND holiday_type = 'Holiday'
           AND (department_id IS NULL OR department_id = 0 OR department_id = ?)"
    );
    $st->bind_param('i', $did);
    $st->execute();
    $holidayCount = (int) ($st->get_result()->fetch_assoc()['c'] ?? 0);
    $st->close();
    $conn->close();
}
?>

<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('dashboard.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="toolbar-actions">
            <a href="<?php echo app_url('employees/index.php'); ?>" class="btn-secondary">
                <i class="fa-solid fa-users"></i> All Employees
            </a>
            <a href="<?php echo app_url('employees/exit_list.php' . ($department ? '?department_id=' . (int)$department['id'] : '')); ?>" class="btn-secondary">
                <i class="fa-solid fa-user-xmark"></i> Exit Employees
            </a>
        </div>
    </div>

    <?php if (!$department): ?>
        <div class="detail-card">
            <p class="empty-msg">Department not found.</p>
        </div>
    <?php else: ?>
        <div class="dashboard-title-block">
            <div class="dept-title-icon" style="background: <?php echo htmlspecialchars($department['icon_color']); ?>;">
                <i class="fa-solid <?php echo htmlspecialchars($department['icon_class']); ?>"></i>
            </div>
            <h1><?php echo htmlspecialchars($department['department_name']); ?></h1>
            <p>DEPARTMENT WORKSPACE · WORKERS &amp; STAFF</p>
        </div>

        <section class="module-section">
            <div class="section-heading">
                <i class="fa-solid fa-puzzle-piece"></i>
                <span>AVAILABLE MODULES</span>
            </div>

            <div class="module-grid module-grid-sm">
                <!-- Primary manufacturing action -->
                <a href="<?php echo app_url('employees/index.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card masters-entry-card">
                    <div class="module-icon" style="background-color: #0c54a0;">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <div class="module-label">Join Employee</div>
                    <div class="module-meta"><?php echo (int) $empCount; ?> Employees · Open List</div>
                </a>

                <a href="<?php echo app_url('employees/exit_list.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #EF4444;">
                        <i class="fa-solid fa-user-xmark"></i>
                    </div>
                    <div class="module-label">Exit Employee List</div>
                    <div class="module-meta"><?php echo (int) $exitEmpCount; ?> Exited · Open List</div>
                </a>

                <a href="<?php echo app_url('leave/index.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #2ECC71;">
                        <i class="fa-solid fa-file-invoice"></i>
                    </div>
                    <div class="module-label">Leave Request</div>
                    <div class="module-meta">Apply · Approve · Balance</div>
                </a>
                <a href="<?php echo app_url('employees/index.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #9B59B6;">
                        <i class="fa-solid fa-chart-simple"></i>
                    </div>
                    <div class="module-label">Dept. Employees Report</div>
                    <div class="module-meta">List + Excel download</div>
                </a>
                <?php if (unitScopeCanWrite('attendance', 'edit')): ?>
                <a href="<?php echo app_url('attendance/manual.php?department_id=' . (int) $department['id'] . '&show=1&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #0EA5E9;">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </div>
                    <div class="module-label">Manual Attendance</div>
                    <div class="module-meta">Department wise In / Out · Shift time</div>
                </a>
                <?php endif; ?>
                <a href="<?php echo app_url('attendance/report.php?show=1&department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #0F766E;">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                    <div class="module-label">Attendance Report</div>
                    <div class="module-meta">Imported punches · Present / WO / Absent</div>
                </a>
                <a href="<?php echo app_url('payroll/diary.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #3498DB;">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                    <div class="module-label">Salary Structure</div>
                    <div class="module-meta">Set employee salary · PF / PT norms</div>
                </a>
                <?php if (unitScopeCanWrite('payroll', 'edit')): ?>
                <a href="<?php echo app_url('payroll/jobwork.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #E67E22;">
                        <i class="fa-solid fa-gears"></i>
                    </div>
                    <div class="module-label">Jobwork Entry</div>
                    <div class="module-meta">Manual + Ops Rate List · Qty × Rate</div>
                </a>
                <?php endif; ?>
                <?php if (unitScopeCanWrite('payroll', 'add')): ?>
                <a href="<?php echo app_url('payroll/generate.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #16A085;">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>
                    <div class="module-label">Generate Salary</div>
                    <div class="module-meta">Diary / Jobwork + days split</div>
                </a>
                <?php endif; ?>
                <a href="<?php echo app_url('payroll/register.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #1e3a5f;">
                        <i class="fa-solid fa-table"></i>
                    </div>
                    <div class="module-label">Salary Register</div>
                    <div class="module-meta">Salary · Jobwork Govt / Actual · Lock → NEFT</div>
                </a>
                <a href="<?php echo app_url('payroll/joining_exit.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #7C3AED;">
                        <i class="fa-solid fa-right-left"></i>
                    </div>
                    <div class="module-label">Joining / Exit Report</div>
                    <div class="module-meta">Monthly · Prorated salary days</div>
                </a>
                <a href="<?php echo app_url('payroll/cost_summary.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #0F766E;">
                        <i class="fa-solid fa-chart-pie"></i>
                    </div>
                    <div class="module-label">Dept Cost Summary</div>
                    <div class="module-meta">Monthly cost · Final summary</div>
                </a>
                <a href="<?php echo app_url('masters/holidays/index.php?department_id=' . (int) $department['id'] . '&from=modules'); ?>" class="module-card">
                    <div class="module-icon" style="background-color: #0C54A0;">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>
                    <div class="module-label">Holiday Master</div>
                    <div class="module-meta"><?php echo (int) $holidayCount; ?> Holidays · Department wise</div>
                </a>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
