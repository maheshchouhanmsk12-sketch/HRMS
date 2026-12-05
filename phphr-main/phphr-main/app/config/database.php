<?php
/* 
=======================================================================
 PHPHR — Open Source HR Management Software
 Version: 3.0
 License: MIT Open Source License
 Developed & Maintained By: PHPHR (https://www.phphr.com)
 
 Description:
 PHPHR is a Human Resource Management (HRM) platform available in
 two deployment models: PHPHR Open-Source, a free, self-hosted
 edition for essential HR operations, and PHPHR Cloud, a fully
 managed, enterprise-grade HRMS. PHPHR is designed to help
 organizations manage Employees, Attendance, Leaves, Payroll,
 and core HR workflows with simplicity, security, and speed.

 Core Modules Included (Open-Source Edition):
 - Employee Management
 - Attendance Tracking
 - Leave Management
 - Payroll Management
 - HR Dashboard
 - Secure Login

 This software is open for modification and extension.
 You are free to customize, improve, and commercially use the
 Open-Source edition without licensing fees, provided this
 copyright notice remains preserved.

 Website:
 https://www.phphr.com

 Live Demo:
 https://www.phphr.com/hr-software-demo/

 Download:
 https://www.phphr.com/download-hr-software/

 Community Contribution:
 Developers are welcome to contribute improvements, bug fixes,
 and enhancements to the Open-Source edition. Please visit our
 website for documentation, updates, and community support.

 Last Update: 14-12-2025
=======================================================================
*/

// app/config/database.php - Database connection using MySQLi
mysqli_report(MYSQLI_REPORT_OFF);

// Load optional .env file (e.g. Render Secret File /etc/secrets/.env or local .env) without overwriting real env vars
foreach (['/etc/secrets/.env', __DIR__ . '/../../.env', __DIR__ . '/../../../../.env'] as $envFile) {
    if (is_file($envFile) && is_readable($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines !== false) {
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v);
                if (strlen($v) >= 2 && (($v[0] === '"' && $v[strlen($v) - 1] === '"') || ($v[0] === "'" && $v[strlen($v) - 1] === "'"))) {
                    $v = substr($v, 1, -1);
                }
                if ($k !== '' && getenv($k) === false && !isset($_ENV[$k])) {
                    putenv("{$k}={$v}");
                    $_ENV[$k] = $v;
                }
            }
        }
    }
}

if (!function_exists('phphr_env')) {
    function phphr_env(array $keys, $default = '')
    {
        foreach ($keys as $key) {
            $val = getenv($key);
            if ($val !== false && $val !== '') {
                return $val;
            }
            if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
                return $_ENV[$key];
            }
        }
        return $default;
    }
}

$host   = phphr_env(['DB_HOST', 'MYSQLHOST', 'MYSQL_HOST'], 'localhost');
$port   = (int) phphr_env(['DB_PORT', 'MYSQLPORT', 'MYSQL_PORT'], 3306);
$user   = phphr_env(['DB_USER', 'MYSQLUSER', 'MYSQL_USER'], 'root');
$pass   = phphr_env(['DB_PASS', 'MYSQLPASSWORD', 'MYSQL_PASSWORD'], '');
$db     = phphr_env(['DB_NAME', 'MYSQLDATABASE', 'MYSQL_DATABASE'], 'phphr_free');
$sslRaw = strtolower((string) phphr_env(['DB_SSL', 'MYSQL_SSL'], ''));
$useSsl = in_array($sslRaw, ['1', 'true', 'yes', 'required', 'on'], true);

$dbUrl = phphr_env(['DATABASE_URL', 'MYSQL_URL'], '');
if ($dbUrl !== '') {
    $parts = parse_url($dbUrl);
    if (is_array($parts)) {
        if (!empty($parts['host'])) {
            $host = $parts['host'];
        }
        if (!empty($parts['port'])) {
            $port = (int) $parts['port'];
        }
        if (isset($parts['user'])) {
            $user = rawurldecode($parts['user']);
        }
        if (isset($parts['pass'])) {
            $pass = rawurldecode($parts['pass']);
        }
        if (!empty($parts['path'])) {
            $db = ltrim($parts['path'], '/');
        }
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $queryParams);
            $sslMode = strtolower((string) ($queryParams['ssl-mode'] ?? $queryParams['sslmode'] ?? $queryParams['ssl'] ?? ''));
            if (in_array($sslMode, ['1', 'true', 'required', 'verify_ca', 'verify_identity'], true)) {
                $useSsl = true;
            }
        }
    }
}

if (!function_exists('phphr_resolve_ca_path')) {
    function phphr_resolve_ca_path(string $caPath): ?string
    {
        $isAbsolute = ($caPath !== '' && ($caPath[0] === '/' || $caPath[0] === '\\'))
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $caPath) === 1;

        $candidates = $isAbsolute
            ? [$caPath]
            : [
                $caPath,
                __DIR__ . '/../../' . ltrim($caPath, '/\\'),
                __DIR__ . '/../../../../' . ltrim($caPath, '/\\'),
            ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return realpath($candidate) ?: $candidate;
            }
        }

        return null;
    }
}

$conn = mysqli_init();
if (!$conn) {
    die("Database initialization failed.");
}

$caFileEnv = phphr_env(['DB_SSL_CA'], '');
$caFile    = '';
if ($caFileEnv !== '') {
    $resolvedCa = phphr_resolve_ca_path($caFileEnv);
    if ($resolvedCa === null) {
        die("Database connection failed: DB_SSL_CA certificate file not found ({$caFileEnv}).");
    }
    if (!is_readable($resolvedCa)) {
        die("Database connection failed: DB_SSL_CA certificate file is not readable ({$resolvedCa}).");
    }
    $caFile = $resolvedCa;
    if (!$useSsl && $sslRaw === '') {
        $useSsl = true;
    }
}

$connectFlags = 0;
if ($useSsl) {
    $caPem = phphr_env(['DB_SSL_CA_PEM'], '');
    if ($caFile === '' && $caPem !== '') {
        $tmpCa = sys_get_temp_dir() . '/phphr-db-ca.pem';
        file_put_contents($tmpCa, $caPem);
        $caFile = $tmpCa;
    }
    if ($caFile !== '') {
        mysqli_ssl_set($conn, null, null, $caFile, null, null);
        $connectFlags = MYSQLI_CLIENT_SSL;
    } else {
        mysqli_ssl_set($conn, null, null, null, null, null);
        $connectFlags = MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
    }
}

$connected = @mysqli_real_connect($conn, $host, $user, $pass, $db, $port, null, $connectFlags);

// If database does not exist yet (errno 1049), attempt to create it automatically
if (!$connected && mysqli_connect_errno() === 1049 && $db !== '') {
    $tmpConn = mysqli_init();
    if ($tmpConn) {
        if ($useSsl) {
            mysqli_ssl_set($tmpConn, null, null, $caFile !== '' ? $caFile : null, null, null);
        }
        if (@mysqli_real_connect($tmpConn, $host, $user, $pass, '', $port, null, $connectFlags)) {
            $safeDb = str_replace('`', '``', $db);
            @mysqli_query($tmpConn, "CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
            mysqli_close($tmpConn);
            $conn = mysqli_init();
            if ($conn) {
                if ($useSsl) {
                    mysqli_ssl_set($conn, null, null, $caFile !== '' ? $caFile : null, null, null);
                }
                $connected = @mysqli_real_connect($conn, $host, $user, $pass, $db, $port, null, $connectFlags);
            }
        } else {
            mysqli_close($tmpConn);
        }
    }
}

// Check connection
if (!$connected) {
    die("Database connection failed: " . mysqli_connect_error());
}
// Set charset
mysqli_set_charset($conn, "utf8mb4");
?>
