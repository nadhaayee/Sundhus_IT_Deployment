<?php

require_once __DIR__ . '/../includes/db.php';

class SupplierService
{
    public static function list(array $filters): array
    {
        $pdo = Database::pdo();
        $where = '1=1';
        $params = [];
        if (!empty($filters['search'])) {
            $where = '(name LIKE ? OR phone LIKE ? OR email LIKE ? OR contact_person LIKE ?)';
            $term = '%' . $filters['search'] . '%';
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
        return $stmt->fetchAll();
    }

    public static function get(int $id): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
        $stmt->execute([$id]);
        $supplier = $stmt->fetch();
        if (!$supplier) {
            return null;
        }

        $purchases = $pdo->prepare(
            'SELECT id, purchase_no, purchase_date, total, paid_amount, payment_status FROM purchases
             WHERE supplier_id = ? ORDER BY purchase_date DESC LIMIT 50'
        );
        $purchases->execute([$id]);
        $supplier['purchase_history'] = $purchases->fetchAll();
        return $supplier;
    }

    public static function create(array $body): int
    {
        $name = trim($body['name'] ?? '');
        if ($name === '') {
            throw new RuntimeException('Supplier name is required');
        }
        $stmt = Database::pdo()->prepare(
            'INSERT INTO suppliers (name, contact_person, phone, email, address, opening_balance, notes) VALUES (?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $name,
            $body['contact_person'] ?: null,
            $body['phone'] ?: null,
            $body['email'] ?: null,
            $body['address'] ?: null,
            (float) ($body['opening_balance'] ?? 0),
            $body['notes'] ?: null,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $body): void
    {
        $name = trim($body['name'] ?? '');
        if ($name === '') {
            throw new RuntimeException('Supplier name is required');
        }
        Database::pdo()->prepare(
            'UPDATE suppliers SET name=?, contact_person=?, phone=?, email=?, address=?, opening_balance=?, notes=? WHERE id=?'
        )->execute([
            $name,
            $body['contact_person'] ?: null,
            $body['phone'] ?: null,
            $body['email'] ?: null,
            $body['address'] ?: null,
            (float) ($body['opening_balance'] ?? 0),
            $body['notes'] ?: null,
            $id,
        ]);
    }

    public static function destroy(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM suppliers WHERE id = ?')->execute([$id]);
    }
}
