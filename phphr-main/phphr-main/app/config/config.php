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
	
// app/config/config.php - basic application configuration

define('APP_NAME', getenv('APP_NAME') ?: 'PHPCRM Opensource Version');
define('APP_VERSION', '8.0.1');
define('company_name', getenv('COMPANY_NAME') ?: 'Your Company Name');
define('company_logo', './media/logo-white.png');
define('company_logo_home', './media/logo.png');




// Base URL helper (adjust if deploying in subfolder)
if (!defined('BASE_URL')) {
    $envBaseUrl = getenv('BASE_URL');
    if ($envBaseUrl) {
        define('BASE_URL', rtrim($envBaseUrl, '/') . '/');
    } else {
        $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || $forwardedProto === 'https'
            || (($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on');
        $scheme = $isHttps ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir    = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
        $path   = ($dir === '/' || $dir === '\\' || $dir === '.') ? '' : rtrim($dir, '/\\');
        define('BASE_URL', $scheme . '://' . $host . $path . '/');
    }
}
