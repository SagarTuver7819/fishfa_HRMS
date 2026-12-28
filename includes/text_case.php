<?php
/**
 * Text case helpers — person names in Title Case, other details UPPERCASE, emails lowercase.
 */

if (!function_exists('formatPersonName')) {
    /**
     * "MAKVANA JAYDEEPKUMAR TEJABHAI" → "Makvana Jaydeepkumar Tejabhai"
     */
    function formatPersonName($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $out = preg_replace_callback('/[^\s,]+/u', static function ($m) {
            $word = $m[0];
            if (preg_match('/\d/', $word)) {
                return $word;
            }
            if (in_array(strtoupper($word), ['HR', 'CEO', 'HOD', 'GM'], true)) {
                return strtoupper($word);
            }
            $lower = mb_strtolower($word, 'UTF-8');
            return preg_replace_callback('/(^|[.\-(\/])(\p{L})/u', static function ($p) {
                return $p[1] . mb_strtoupper($p[2], 'UTF-8');
            }, $lower) ?? $lower;
        }, $value);
        return $out ?? $value;
    }
}

if (!function_exists('formatReportingHead')) {
    /**
     * Keeps the employee code in "FRL001 — NAME" and title-cases the name.
     */
    function formatReportingHead($value)
    {
        $value = trim((string) $value);
        if (preg_match('/^(.+?\s[—–-]\s)(.+)$/u', $value, $m)) {
            return $m[1] . formatPersonName($m[2]);
        }
        return formatPersonName($value);
    }
}

if (!function_exists('normalizeStoredPersonNames')) {
    /**
     * Convert stored person names to Title Case. Runs once unless $force is true.
     */
    function normalizeStoredPersonNames($conn, $force = false)
    {
        $conn->query(
            "CREATE TABLE IF NOT EXISTS app_data_migrations (
                migration_key VARCHAR(60) NOT NULL PRIMARY KEY,
                applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $key = 'person_names_title_case_v1';
        if (!$force) {
            $done = $conn->query("SELECT 1 FROM app_data_migrations WHERE migration_key = '{$key}'");
            if ($done && $done->num_rows > 0) {
                return 0;
            }
        }

        $targets = [
            'employees' => ['employee_name', 'father_husband_name', 'emergency_contact_name', 'reporting_head'],
            'employee_family_members' => ['member_name'],
            'users' => ['full_name'],
            'recruitment_applications' => ['full_name'],
            'contractor_employees' => ['full_name', 'first_name', 'surname', 'father_name'],
            'machine_attendance_logs' => ['employee_name'],
            'canteen_guest_orders' => ['person_names'],
            'kpi_sheets' => ['prepared_by_name'],
        ];

        $changed = 0;
        foreach ($targets as $table => $columns) {
            $exists = $conn->query("SHOW TABLES LIKE '{$table}'");
            if (!$exists || $exists->num_rows === 0) {
                continue;
            }
            $have = [];
            $cols = $conn->query("SHOW COLUMNS FROM `{$table}`");
            while ($cols && ($col = $cols->fetch_assoc())) {
                $have[$col['Field']] = true;
            }
            if (!isset($have['id'])) {
                continue;
            }
            foreach ($columns as $column) {
                if (!isset($have[$column])) {
                    continue;
                }
                $res = $conn->query("SELECT id, `{$column}` AS v FROM `{$table}` WHERE `{$column}` IS NOT NULL AND `{$column}` <> ''");
                if (!$res) {
                    continue;
                }
                $keepStamp = isset($have['updated_at']) ? ', updated_at = updated_at' : '';
                $up = $conn->prepare("UPDATE `{$table}` SET `{$column}` = ?{$keepStamp} WHERE id = ?");
                if (!$up) {
                    continue;
                }
                while ($row = $res->fetch_assoc()) {
                    $old = (string) $row['v'];
                    $new = $column === 'reporting_head' ? formatReportingHead($old) : formatPersonName($old);
                    if ($new === $old) {
                        continue;
                    }
                    $id = (int) $row['id'];
                    $up->bind_param('si', $new, $id);
                    $up->execute();
                    $changed++;
                }
                $up->close();
            }
        }
        $conn->query("INSERT IGNORE INTO app_data_migrations (migration_key) VALUES ('{$key}')");
        return $changed;
    }
}

if (!function_exists('forceDetailUpper')) {
    function forceDetailUpper($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (function_exists('mb_strtoupper')) {
            return mb_strtoupper($value, 'UTF-8');
        }
        return strtoupper($value);
    }
}

if (!function_exists('forceEmailLower')) {
    function forceEmailLower($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (function_exists('mb_strtolower')) {
            return mb_strtolower($value, 'UTF-8');
        }
        return strtolower($value);
    }
}
