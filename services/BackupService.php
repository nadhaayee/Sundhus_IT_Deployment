<?php

class BackupService
{
    // Streams a full mysqldump of the database as a downloadable .sql file, then exits.
    public static function export(): void
    {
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
            throw new RuntimeException('Backup failed: ' . implode(' ', $output));
        }

        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tmpFile));
        readfile($tmpFile);
        unlink($tmpFile);
        exit;
    }

    // Restores the database from an uploaded .sql dump (overwrites existing data).
    public static function restore(?array $file): void
    {
        if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Please choose a .sql backup file to restore');
        }
        if (!str_ends_with(strtolower($file['name']), '.sql')) {
            throw new RuntimeException('The backup file must have a .sql extension');
        }

        if (!is_dir(BACKUP_DIR)) {
            mkdir(BACKUP_DIR, 0777, true);
        }
        $tmpFile = BACKUP_DIR . '/restore_' . uniqid() . '.sql';
        if (!move_uploaded_file($file['tmp_name'], $tmpFile)) {
            throw new RuntimeException('Could not read the uploaded file');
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
            throw new RuntimeException('Restore failed: ' . implode(' ', $output));
        }
    }
}
