<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Numbering.php';

class ExpenseController
{
    public static function index(): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $where = ['1=1'];
        $params = [];
        if (!empty($_GET['search'])) {
            $where[] = '(e.expense_no LIKE ? OR e.description LIKE ?)';
            $term = '%' . $_GET['search'] . '%';
            array_push($params, $term, $term);
        }
        if (!empty($_GET['category_id'])) {
            $where[] = 'e.category_id = ?';
            $params[] = $_GET['category_id'];
        }
        if (!empty($_GET['date_from'])) {
            $where[] = 'e.expense_date >= ?';
            $params[] = $_GET['date_from'];
        }
        if (!empty($_GET['date_to'])) {
            $where[] = 'e.expense_date <= ?';
            $params[] = $_GET['date_to'];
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
        Response::ok($stmt->fetchAll());
    }

    public static function show(int $id): void
    {
        Auth::require();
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
        if (!$expense) {
            Response::error('Expense not found', 404);
        }
        Response::ok($expense);
    }

    public static function store(): void
    {
        $auth = Auth::require();
        $body = !empty($_POST) || !empty($_FILES) ? $_POST : (json_decode(file_get_contents('php://input'), true) ?? []);

        $amount = (float) ($body['amount'] ?? 0);
        $expenseDate = $body['expense_date'] ?? date('Y-m-d');
        if ($amount <= 0) {
            Response::error('Amount must be greater than zero', 422);
        }

        $attachmentPath = self::handleAttachmentUpload();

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
            $body['description'] ?? null,
            $attachmentPath,
            empty($body['approved_by']) ? $auth['id'] : $body['approved_by'],
            $auth['id'],
        ]);

        Response::ok(['id' => (int) $pdo->lastInsertId(), 'expense_no' => $expenseNo], 201);
    }

    public static function destroy(int $id): void
    {
        Auth::requireRole(['admin', 'manager']);
        Database::pdo()->prepare('DELETE FROM expenses WHERE id = ?')->execute([$id]);
        Response::ok(['message' => 'Expense deleted']);
    }

    private static function handleAttachmentUpload(): ?string
    {
        if (empty($_FILES['attachment']) || $_FILES['attachment']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $file = $_FILES['attachment'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
        $mime = mime_content_type($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            Response::error('Attachment must be a JPG, PNG, WEBP or PDF file', 422);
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
