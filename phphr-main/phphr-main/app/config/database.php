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

$conn = mysqli_init();
if (!$conn) {
    die("Database initialization failed.");
}

$connectFlags = 0;
if ($useSsl) {
    $caFile = phphr_env(['DB_SSL_CA'], '');
    $caPem  = phphr_env(['DB_SSL_CA_PEM'], '');
    if ($caFile === '' && $caPem !== '') {
        $tmpCa = sys_get_temp_dir() . '/phphr-db-ca.pem';
        file_put_contents($tmpCa, $caPem);
        $caFile = $tmpCa;
    }
    if ($caFile !== '' && file_exists($caFile)) {
        mysqli_ssl_set($conn, null, null, $caFile, null, null);
        $connectFlags = MYSQLI_CLIENT_SSL;
    } else {
        mysqli_ssl_set($conn, null, null, null, null, null);
        $connectFlags = MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
    }
}

$connected = @mysqli_real_connect($conn, $host, $user, $pass, $db, $port, null, $connectFlags);

// Check connection
if (!$connected) {
    die("Database connection failed: " . mysqli_connect_error());
}
// Set charset
mysqli_set_charset($conn, "utf8mb4");
?>
