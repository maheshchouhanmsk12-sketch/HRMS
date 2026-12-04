<?php
/**
 * One-time database initializer for container startup.
 * Automatically imports database/phphr_install.sql if phphr_users does not exist yet.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$hasEnv = is_file('/etc/secrets/.env') || is_file(__DIR__ . '/../../.env') || is_file(__DIR__ . '/../../../../.env');
if (!$hasEnv) {
    foreach (['DB_HOST', 'MYSQLHOST', 'MYSQL_HOST', 'DATABASE_URL', 'MYSQL_URL'] as $key) {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            $hasEnv = true;
            break;
        }
    }
}

if (!$hasEnv) {
    fwrite(STDERR, "[init_db] No database env vars configured yet; skipping auto-import.\n");
    exit(0);
}

require __DIR__ . '/database.php';

$check = mysqli_query($conn, "SHOW TABLES LIKE 'phphr_users'");
if (!$check) {
    fwrite(STDERR, "[init_db] Could not inspect tables: " . mysqli_error($conn) . "\n");
    exit(0);
}

if (mysqli_num_rows($check) > 0) {
    fwrite(STDOUT, "[init_db] Database already initialized.\n");
    exit(0);
}

$sqlFile = __DIR__ . '/../../database/phphr_install.sql';
if (!file_exists($sqlFile)) {
    fwrite(STDERR, "[init_db] SQL file not found: {$sqlFile}\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false) {
    fwrite(STDERR, "[init_db] Failed to read SQL file.\n");
    exit(1);
}

if (!mysqli_multi_query($conn, $sql)) {
    fwrite(STDERR, "[init_db] SQL import failed: " . mysqli_error($conn) . "\n");
    exit(1);
}

do {
    if ($res = mysqli_store_result($conn)) {
        mysqli_free_result($res);
    }
} while (mysqli_more_results($conn) && mysqli_next_result($conn));

if (mysqli_errno($conn)) {
    fwrite(STDERR, "[init_db] SQL import error: " . mysqli_error($conn) . "\n");
    exit(1);
}

fwrite(STDOUT, "[init_db] Successfully imported phphr_install.sql.\n");
