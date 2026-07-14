<?php

require_once __DIR__ . '/../includes/db.php';

class SettingsService
{
    public static function get(): array
    {
        return Database::pdo()->query('SELECT * FROM settings ORDER BY id LIMIT 1')->fetch() ?: [];
    }

    public static function update(array $body, ?array $logoFile): void
    {
        $fields = [
            'company_name', 'address', 'phone', 'phone2', 'email', 'website', 'tax_percentage',
            'currency', 'invoice_prefix', 'quotation_prefix', 'purchase_prefix', 'expense_prefix',
            'invoice_footer', 'quotation_terms', 'business_hours', 'low_stock_threshold',
        ];
        $sets = [];
        $params = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $body)) {
                $sets[] = "$field = ?";
                $params[] = $body[$field];
            }
        }

        $logoPath = self::handleLogoUpload($logoFile);
        if ($logoPath) {
            $sets[] = 'logo_path = ?';
            $params[] = $logoPath;
        }

        if (empty($sets)) {
            throw new RuntimeException('Nothing to update');
        }

        $pdo = Database::pdo();
        $id = (int) $pdo->query('SELECT id FROM settings ORDER BY id LIMIT 1')->fetchColumn();
        $pdo->prepare('UPDATE settings SET ' . implode(', ', $sets) . ' WHERE id = ?')
            ->execute([...$params, $id]);
    }

    private static function handleLogoUpload(?array $file): ?string
    {
        if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];
        $mime = mime_content_type($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Logo must be a JPG, PNG, WEBP or SVG file');
        }
        $filename = 'logo_' . uniqid() . '.' . $allowed[$mime];
        $destDir = UPLOADS_DIR . '/logo';
        if (!is_dir($destDir)) {
            mkdir($destDir, 0777, true);
        }
        move_uploaded_file($file['tmp_name'], $destDir . '/' . $filename);
        return UPLOADS_URL_BASE . '/logo/' . $filename;
    }
}
