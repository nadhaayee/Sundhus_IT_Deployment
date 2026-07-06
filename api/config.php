<?php
// Central configuration for the Sundhus IT API.

define('DB_HOST', 'localhost');
define('DB_NAME', 'sundhus_it');
define('DB_USER', 'root');
define('DB_PASS', '');

// Change this to a long random string in production.
define('JWT_SECRET', 'sundhus-it-change-this-secret-in-production-3f8a1c9e2b7d4f60');
define('JWT_TTL_SECONDS', 8 * 60 * 60); // 8 hours

define('UPLOADS_DIR', __DIR__ . '/uploads');
define('UPLOADS_URL_BASE', '/Sundhus IT/api/uploads');

// XAMPP's bundled MySQL client binaries, used for the Settings > Backup/Restore feature.
define('MYSQLDUMP_BIN', 'C:/xampp/mysql/bin/mysqldump.exe');
define('MYSQL_BIN', 'C:/xampp/mysql/bin/mysql.exe');
define('BACKUP_DIR', __DIR__ . '/backups');

// Origins allowed to call this API from the browser (Vite dev server + built frontend).
define('ALLOWED_ORIGINS', [
    'http://localhost:5173',
    'http://127.0.0.1:5173',
]);

date_default_timezone_set('Asia/Colombo');
