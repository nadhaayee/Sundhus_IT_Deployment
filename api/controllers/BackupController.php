<?php

require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class BackupController
{
    // Streams a full mysqldump of the database as a downloadable .sql file.
    public static function export(): void
    {
        Auth::requireRole(['admin']);

        if (!is_dir(BACKUP_DIR)) {
            mkdir(BACKUP_DIR, 0777, true);
        }
        $filename = 'sundhus_it_backup_' . date('Ymd_His') . '.sql';
        $tmpFile = BACKUP_DIR . '/' . $filename;

        $cmd = escapeshellarg(MYSQLDUMP_BIN)
            . ' --host=' . escapeshellarg(DB_HOST)
            . ' --user=' . escapeshellarg(DB_USER)
            . (DB_PASS !== '' ? ' --password=' . escapeshellarg(DB_PASS) : '')
            . ' --single-transaction ' . escapeshellarg(DB_NAME)
            . ' > ' . escapeshellarg($tmpFile) . ' 2>&1';

        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0 || !file_exists($tmpFile) || filesize($tmpFile) === 0) {
            @unlink($tmpFile);
            Response::error('Backup failed: ' . implode(' ', $output), 500);
        }

        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tmpFile));
        readfile($tmpFile);
        unlink($tmpFile);
        exit;
    }

    // Restores the database from an uploaded .sql dump (overwrites existing data).
    public static function restore(): void
    {
        Auth::requireRole(['admin']);

        if (empty($_FILES['backup']) || $_FILES['backup']['error'] !== UPLOAD_ERR_OK) {
            Response::error('Please choose a .sql backup file to restore', 422);
        }
        $file = $_FILES['backup'];
        if (!str_ends_with(strtolower($file['name']), '.sql')) {
            Response::error('The backup file must have a .sql extension', 422);
        }

        if (!is_dir(BACKUP_DIR)) {
            mkdir(BACKUP_DIR, 0777, true);
        }
        $tmpFile = BACKUP_DIR . '/restore_' . uniqid() . '.sql';
        if (!move_uploaded_file($file['tmp_name'], $tmpFile)) {
            Response::error('Could not read the uploaded file', 500);
        }

        $cmd = escapeshellarg(MYSQL_BIN)
            . ' --host=' . escapeshellarg(DB_HOST)
            . ' --user=' . escapeshellarg(DB_USER)
            . (DB_PASS !== '' ? ' --password=' . escapeshellarg(DB_PASS) : '')
            . ' ' . escapeshellarg(DB_NAME)
            . ' < ' . escapeshellarg($tmpFile) . ' 2>&1';

        exec($cmd, $output, $exitCode);
        unlink($tmpFile);

        if ($exitCode !== 0) {
            Response::error('Restore failed: ' . implode(' ', $output), 500);
        }

        Response::ok(['message' => 'Database restored successfully']);
    }
}
