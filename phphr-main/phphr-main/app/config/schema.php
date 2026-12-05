<?php
/**
 * Shared schema initializer for MySQL / MariaDB / TiDB Cloud.
 */
if (!function_exists('phphr_ensure_schema')) {
    function phphr_ensure_schema(mysqli $conn, ?string &$errorOut = null): bool
    {
        $requiredTables = [
            'phphr_users',
            'phphr_employees',
            'phphr_attendance',
            'phphr_leaves',
            'phphr_payroll',
        ];

        $needsImport = false;
        foreach ($requiredTables as $table) {
            $res = mysqli_query($conn, "SHOW TABLES LIKE '{$table}'");
            if (!$res || mysqli_num_rows($res) === 0) {
                $needsImport = true;
                if ($res instanceof mysqli_result) {
                    mysqli_free_result($res);
                }
                break;
            }
            mysqli_free_result($res);
        }

        if (!$needsImport) {
            $countRes = mysqli_query($conn, "SELECT COUNT(*) FROM `phphr_users`");
            if (!$countRes) {
                $needsImport = true;
            } else {
                $row = mysqli_fetch_row($countRes);
                mysqli_free_result($countRes);
                if (!$row || (int) $row[0] === 0) {
                    $needsImport = true;
                }
            }
        }

        if (!$needsImport) {
            return true;
        }

        $sqlFile = __DIR__ . '/../../database/phphr_install.sql';
        if (!is_file($sqlFile) || !is_readable($sqlFile)) {
            $errorOut = "SQL file not found: {$sqlFile}";
            return false;
        }

        $sql = file_get_contents($sqlFile);
        if ($sql === false) {
            $errorOut = "Failed to read SQL file.";
            return false;
        }

        if (!mysqli_multi_query($conn, $sql)) {
            $errorOut = mysqli_error($conn);
            return false;
        }

        do {
            if ($res = mysqli_store_result($conn)) {
                mysqli_free_result($res);
            }
        } while (mysqli_more_results($conn) && mysqli_next_result($conn));

        if (mysqli_errno($conn)) {
            $errorOut = mysqli_error($conn);
            return false;
        }

        return true;
    }
}
