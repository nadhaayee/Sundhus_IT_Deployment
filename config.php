<?php
// Central configuration for the Sundhus IT app.

define('DB_HOST', 'localhost');
define('DB_NAME', 'sundhus_it');
define('DB_USER', 'root');
define('DB_PASS', '');

define('UPLOADS_DIR', __DIR__ . '/uploads');
define('UPLOADS_URL_BASE', '/uploads');

// XAMPP's bundled MySQL client binaries, used for the Settings > Backup/Restore feature.
define('MYSQLDUMP_BIN', 'C:/xampp/mysql/bin/mysqldump.exe');
define('MYSQL_BIN', 'C:/xampp/mysql/bin/mysql.exe');
define('BACKUP_DIR', __DIR__ . '/backups');

// Base URL path the app is mounted under (e.g. '/Sundhus IT' in a XAMPP htdocs subfolder,
// or '' when deployed at a hosting account's domain root) - derived automatically so links
// and redirects work in both setups without extra config.
$__docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/') : '';
$__appRoot = rtrim(str_replace('\\', '/', __DIR__), '/');
define('BASE_URL', ($__docRoot !== '' && str_starts_with($__appRoot, $__docRoot)) ? substr($__appRoot, strlen($__docRoot)) : '');
unset($__docRoot, $__appRoot);

date_default_timezone_set('Asia/Colombo');

ini_set('display_errors', '0');
ini_set('log_errors', '1');

session_name('sundhus_it_session');
session_start();
