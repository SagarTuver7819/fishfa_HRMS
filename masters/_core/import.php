<?php
/**
 * Shared Master Import (Excel / CSV)
 * Requires $masterKey set before include.
 */

require_once __DIR__ . '/bootstrap.php';
requireAccess('masters', 'add');

$pageTitle = 'Import ' . $master['singular'];
$useSidebar = true;
$sidebarMode = 'masters';
$sidebarActive = $master['key'];

$result = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_FILES['import_file']['tmp_name'])) {
        $error = 'Please choose an Excel / CSV file.';
    } else {
        $name = (string) ($_FILES['import_file']['name'] ?? 'upload.csv');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx', 'xls', 'txt'], true)) {
            $error = 'Only .xlsx, .xls or .csv files are allowed.';
        } else {
            try {
                $result = masterImportFile(
                    $master,
                    $_FILES['import_file']['tmp_name'],
                    $name
                );
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }
    }
}

$headers = masterImportHeaders($master);
$requiredLabels = [];
foreach ($master['fields'] as $field) {
    if (!empty($field['required'])) {
        $requiredLabels[] = masterImportHeaderName($field);
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo htmlspecialchars($masterListUrl); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to <?php echo htmlspecialchars($master['title']); ?>
        </a>
        <div class="toolbar-actions">
            <a href="<?php echo htmlspecialchars($masterImportSampleUrl); ?>" class="btn-secondary">
                <i class="fa-solid fa-download"></i> Example Excel Template
            </a>
            <a href="<?php echo htmlspecialchars($masterAddUrl); ?>" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Add <?php echo htmlspecialchars($master['singular']); ?>
            </a>
        </div>
    </div>

    <div class="form-page-card">
        <div class="form-page-header">
            <h1>Import <?php echo htmlspecialchars($master['singular']); ?> — Excel Upload</h1>
            <p>
                Upload .xlsx / .xls / .csv · Duplicate
                <code><?php echo htmlspecialchars($master['name_field']); ?></code>
                rows are skipped
            </p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" style="margin-bottom:14px;"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($result): ?>
            <div class="alert alert-success" style="margin-bottom:14px;">
                Import complete.
                Added: <strong><?php echo (int) $result['success']; ?></strong>,
                Skipped: <strong><?php echo (int) $result['skipped']; ?></strong>,
                Errors: <strong><?php echo (int) $result['errors']; ?></strong>
            </div>
            <?php if (!empty($result['error_log'])): ?>
                <div class="form-section">
                    <h3>Skipped / Errors</h3>
                    <ul style="margin:0;padding-left:18px;line-height:1.7;">
                        <?php foreach (array_slice($result['error_log'], 0, 50) as $line): ?>
                            <li><?php echo htmlspecialchars($line); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <div class="toolbar-actions" style="margin-bottom:16px;">
                <a href="<?php echo htmlspecialchars($masterListUrl); ?>" class="btn-primary">
                    <i class="fa-solid fa-list"></i> View <?php echo htmlspecialchars($master['title']); ?>
                </a>
            </div>
        <?php endif; ?>

        <div class="form-section">
            <h3><i class="fa-solid fa-circle-info"></i> How to Import</h3>
            <ol style="line-height:1.7;margin:0;padding-left:18px;">
                <li>Download the <strong>Example Excel Template</strong></li>
                <li>Keep the header row as-is (do not rename columns)</li>
                <li>Fill data rows — required columns:
                    <?php if ($requiredLabels): ?>
                        <?php
                        $reqHtml = [];
                        foreach ($requiredLabels as $rh) {
                            $reqHtml[] = '<code>' . htmlspecialchars($rh) . '</code>';
                        }
                        echo implode(', ', $reqHtml);
                        ?>
                    <?php else: ?>
                        see template
                    <?php endif; ?>
                </li>
                <?php if (!empty($master['fill_department_options'])): ?>
                    <li>Use <code>department</code> with exact Department Master name
                        <?php if (($master['key'] ?? '') === 'holidays'): ?>
                            (or <code>All Departments</code>)
                        <?php endif; ?>
                    </li>
                <?php endif; ?>
                <?php if (!empty($master['fill_state_options'])): ?>
                    <li>Use <code>state</code> with exact Assigned State Master name</li>
                <?php endif; ?>
                <li>Dates must be <strong>DD-MM-YYYY</strong></li>
                <li>Upload .xlsx / .xls / .csv and submit</li>
            </ol>
        </div>

        <form method="POST" enctype="multipart/form-data" class="employee-form">
            <div class="form-section">
                <h3><i class="fa-solid fa-file-arrow-up"></i> Upload File</h3>
                <div class="form-grid form-grid-2">
                    <div class="form-group">
                        <label>Import File <span class="req">*</span></label>
                        <input type="file" name="import_file" class="form-control" accept=".xlsx,.xls,.csv,text/csv" required>
                        <small>Supported: Excel (.xls, .xlsx) and CSV</small>
                    </div>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-section">
                    <h3>Template Columns</h3>
                    <ul style="margin:0;padding-left:18px;line-height:1.7;">
                        <?php foreach ($headers as $h): ?>
                            <li><code><?php echo htmlspecialchars($h); ?></code></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="form-section">
                    <h3>Rules</h3>
                    <ul style="margin:0;padding-left:18px;line-height:1.7;">
                        <li>Duplicate name → skipped</li>
                        <li>Invalid / blank required field → error for that row</li>
                        <li>Other rows continue importing</li>
                        <li>Select values must match master options (e.g. Day / Night)</li>
                    </ul>
                </div>
            </div>

            <div class="form-actions sticky-actions">
                <button type="submit" class="btn-primary">
                    <i class="fa-solid fa-file-import"></i> Submit Import
                </button>
                <a href="<?php echo htmlspecialchars($masterListUrl); ?>" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
