<?php
/**
 * One-time database initializer for container startup.
 * Automatically imports database/phphr_install.sql if tables or admin user are missing.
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
require __DIR__ . '/schema.php';

$err = null;
if (!phphr_ensure_schema($conn, $err)) {
    fwrite(STDERR, "[init_db] Schema initialization failed: " . ($err ?: 'Unknown error') . "\n");
    exit(1);
}

fwrite(STDOUT, "[init_db] Database schema verified/ready.\n");
