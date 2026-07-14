<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/numbering.php';

class ExpenseService
{
    public static function list(array $filters): array
    {
        $pdo = Database::pdo();
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['search'])) {
            $where[] = '(e.expense_no LIKE ? OR e.description LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            array_push($params, $term, $term);
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'e.category_id = ?';
            $params[] = $filters['category_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'e.expense_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'e.expense_date <= ?';
            $params[] = $filters['date_to'];
        }

        $stmt = $pdo->prepare(
            "SELECT e.*, c.name AS category_name, u.name AS created_by_name, a.name AS approved_by_name
             FROM expenses e
             LEFT JOIN expense_categories c ON c.id = e.category_id
             LEFT JOIN users u ON u.id = e.created_by
             LEFT JOIN users a ON a.id = e.approved_by
             WHERE " . implode(' AND ', $where) . '
             ORDER BY e.expense_date DESC, e.id DESC LIMIT 300'
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function get(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT e.*, c.name AS category_name, u.name AS created_by_name, a.name AS approved_by_name
             FROM expenses e
             LEFT JOIN expense_categories c ON c.id = e.category_id
             LEFT JOIN users u ON u.id = e.created_by
             LEFT JOIN users a ON a.id = e.approved_by
             WHERE e.id = ?"
        );
        $stmt->execute([$id]);
        $expense = $stmt->fetch();
        return $expense ?: null;
    }

    public static function create(array $body, ?array $file, int $userId): array
    {
        $amount = (float) ($body['amount'] ?? 0);
        $expenseDate = $body['expense_date'] ?: date('Y-m-d');
        if ($amount <= 0) {
            throw new RuntimeException('Amount must be greater than zero');
        }

        $attachmentPath = self::handleAttachmentUpload($file);

        $pdo = Database::pdo();
        $prefix = $pdo->query('SELECT expense_prefix FROM settings ORDER BY id LIMIT 1')->fetchColumn() ?: 'EXP';
        $expenseNo = Numbering::next('expense', $prefix);

        $stmt = $pdo->prepare(
            'INSERT INTO expenses (
                expense_no, category_id, expense_date, amount, payment_method, description,
                attachment_path, approved_by, created_by
            ) VALUES (?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $expenseNo,
            empty($body['category_id']) ? null : $body['category_id'],
            $expenseDate,
            $amount,
            $body['payment_method'] ?? 'cash',
            $body['description'] ?: null,
            $attachmentPath,
            empty($body['approved_by']) ? $userId : $body['approved_by'],
            $userId,
        ]);

        return ['id' => (int) $pdo->lastInsertId(), 'expense_no' => $expenseNo];
    }

    public static function destroy(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM expenses WHERE id = ?')->execute([$id]);
    }

    private static function handleAttachmentUpload(?array $file): ?string
    {
        if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
        $mime = mime_content_type($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Attachment must be a JPG, PNG, WEBP or PDF file');
        }
        $filename = uniqid('receipt_', true) . '.' . $allowed[$mime];
        $destDir = UPLOADS_DIR . '/receipts';
        if (!is_dir($destDir)) {
            mkdir($destDir, 0777, true);
        }
        move_uploaded_file($file['tmp_name'], $destDir . '/' . $filename);
        return UPLOADS_URL_BASE . '/receipts/' . $filename;
    }
}
