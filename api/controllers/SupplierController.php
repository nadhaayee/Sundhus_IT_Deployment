<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class SupplierController
{
    public static function index(): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $where = '1=1';
        $params = [];
        if (!empty($_GET['search'])) {
            $where = '(name LIKE ? OR phone LIKE ? OR email LIKE ? OR contact_person LIKE ?)';
            $term = '%' . $_GET['search'] . '%';
            $params = [$term, $term, $term, $term];
        }

        $stmt = $pdo->prepare(
            "SELECT s.*,
                (SELECT COUNT(*) FROM purchases p WHERE p.supplier_id = s.id) AS total_purchases,
                (SELECT COALESCE(SUM(p.total),0) FROM purchases p WHERE p.supplier_id = s.id) AS total_purchased_value,
                (SELECT COALESCE(SUM(p.total - p.paid_amount),0) FROM purchases p WHERE p.supplier_id = s.id) AS outstanding_balance
             FROM suppliers s WHERE $where ORDER BY s.name"
        );
        $stmt->execute($params);
        Response::ok($stmt->fetchAll());
    }

    public static function show(int $id): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
        $stmt->execute([$id]);
        $supplier = $stmt->fetch();
        if (!$supplier) {
            Response::error('Supplier not found', 404);
        }

        $purchases = $pdo->prepare(
            'SELECT id, purchase_no, purchase_date, total, paid_amount, payment_status FROM purchases
             WHERE supplier_id = ? ORDER BY purchase_date DESC LIMIT 50'
        );
        $purchases->execute([$id]);
        $supplier['purchase_history'] = $purchases->fetchAll();

        Response::ok($supplier);
    }

    public static function store(): void
    {
        Auth::requireRole(['admin', 'manager']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($body['name'] ?? '');
        if ($name === '') {
            Response::error('Supplier name is required', 422);
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO suppliers (name, contact_person, phone, email, address, opening_balance, notes) VALUES (?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $name,
            $body['contact_person'] ?? null,
            $body['phone'] ?? null,
            $body['email'] ?? null,
            $body['address'] ?? null,
            (float) ($body['opening_balance'] ?? 0),
            $body['notes'] ?? null,
        ]);
        Response::ok(['id' => (int) Database::pdo()->lastInsertId()], 201);
    }

    public static function update(int $id): void
    {
        Auth::requireRole(['admin', 'manager']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        Database::pdo()->prepare(
            'UPDATE suppliers SET name=?, contact_person=?, phone=?, email=?, address=?, opening_balance=?, notes=? WHERE id=?'
        )->execute([
            $body['name'] ?? '',
            $body['contact_person'] ?? null,
            $body['phone'] ?? null,
            $body['email'] ?? null,
            $body['address'] ?? null,
            (float) ($body['opening_balance'] ?? 0),
            $body['notes'] ?? null,
            $id,
        ]);
        Response::ok(['message' => 'Supplier updated']);
    }

    public static function destroy(int $id): void
    {
        Auth::requireRole(['admin', 'manager']);
        Database::pdo()->prepare('DELETE FROM suppliers WHERE id = ?')->execute([$id]);
        Response::ok(['message' => 'Supplier deleted']);
    }
}
