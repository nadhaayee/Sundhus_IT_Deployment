<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class SettingsController
{
    public static function show(): void
    {
        Auth::require();
        $row = Database::pdo()->query('SELECT * FROM settings ORDER BY id LIMIT 1')->fetch();
        Response::ok($row ?: new stdClass());
    }

    public static function update(): void
    {
        Auth::requireRole(['admin']);
        $body = !empty($_POST) || !empty($_FILES) ? $_POST : (json_decode(file_get_contents('php://input'), true) ?? []);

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

        $logoPath = self::handleLogoUpload();
        if ($logoPath) {
            $sets[] = 'logo_path = ?';
            $params[] = $logoPath;
        }

        if (empty($sets)) {
            Response::error('Nothing to update', 422);
        }

        $pdo = Database::pdo();
        $id = (int) $pdo->query('SELECT id FROM settings ORDER BY id LIMIT 1')->fetchColumn();
        $pdo->prepare('UPDATE settings SET ' . implode(', ', $sets) . ' WHERE id = ?')
            ->execute([...$params, $id]);

        Response::ok(['message' => 'Settings updated']);
    }

    private static function handleLogoUpload(): ?string
    {
        if (empty($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $file = $_FILES['logo'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];
        $mime = mime_content_type($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            Response::error('Logo must be a JPG, PNG, WEBP or SVG file', 422);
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
