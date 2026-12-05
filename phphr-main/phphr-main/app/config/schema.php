<?php
/**
 * Shared schema initializer for MySQL / MariaDB / TiDB Cloud.
 * Executes SQL statements individually (TiDB disables multi-statement queries by default).
 */
if (!function_exists('phphr_split_sql')) {
    function phphr_split_sql(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $len = strlen($sql);
        $inSingle = false;
        $inDouble = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            // Skip line comments (-- ... or # ...) when outside strings
            if (!$inSingle && !$inDouble) {
                if (($ch === '-' && $next === '-') || $ch === '#') {
                    while ($i < $len && $sql[$i] !== "\n") {
                        $i++;
                    }
                    continue;
                }
                // Skip block comments (/* ... */), including /*!40101 ... */ directives
                if ($ch === '/' && $next === '*') {
                    $i += 2;
                    while ($i + 1 < $len && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                        $i++;
                    }
                    $i++; // skip '/'
                    // Skip trailing semicolon immediately after block comment if statement buffer is empty
                    if (trim($buffer) === '' && $i + 1 < $len && $sql[$i + 1] === ';') {
                        $i++;
                    }
                    continue;
                }
            }

            // Track quoted strings and escaped quotes
            if ($ch === "'" && !$inDouble) {
                if ($inSingle && $next === "'") {
                    $buffer .= "''";
                    $i++;
                    continue;
                }
                $backslashes = 0;
                for ($j = $i - 1; $j >= 0 && $sql[$j] === '\\'; $j--) {
                    $backslashes++;
                }
                if ($backslashes % 2 === 0) {
                    $inSingle = !$inSingle;
                }
            } elseif ($ch === '"' && !$inSingle) {
                $backslashes = 0;
                for ($j = $i - 1; $j >= 0 && $sql[$j] === '\\'; $j--) {
                    $backslashes++;
                }
                if ($backslashes % 2 === 0) {
                    $inDouble = !$inDouble;
                }
            }

            if ($ch === ';' && !$inSingle && !$inDouble) {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                continue;
            }

            $buffer .= $ch;
        }

        $trimmed = trim($buffer);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }
}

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

        $statements = phphr_split_sql($sql);
        foreach ($statements as $stmt) {
            // Skip session-level transaction/mode directives unnecessary on single-statement DDL/DML
            if (preg_match('/^(SET\s+SQL_MODE|SET\s+time_zone|START\s+TRANSACTION|COMMIT)\b/i', $stmt)) {
                continue;
            }
            if (!mysqli_query($conn, $stmt)) {
                $errorOut = mysqli_error($conn) . " [Query: " . substr($stmt, 0, 120) . "]";
                return false;
            }
        }

        return true;
    }
}
