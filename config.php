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

date_default_timezone_set('Asia/Colombo');

ini_set('display_errors', '0');
ini_set('log_errors', '1');

session_name('sundhus_it_session');
session_start();
