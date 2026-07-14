<?php

require_once __DIR__ . '/../includes/db.php';

class CustomerService
{
    public static function list(array $filters): array
    {
        $pdo = Database::pdo();
        $where = '1=1';
        $params = [];
        if (!empty($filters['search'])) {
            $where = '(name LIKE ? OR phone LIKE ? OR email LIKE ? OR company_name LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params = [$term, $term, $term, $term];
        }

        $stmt = $pdo->prepare(
            "SELECT c.*,
                (SELECT COUNT(*) FROM sales s WHERE s.customer_id = c.id) AS total_orders,
                (SELECT COALESCE(SUM(s.total),0) FROM sales s WHERE s.customer_id = c.id) AS total_spent
             FROM customers c WHERE $where ORDER BY c.name"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function get(int $id): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
        $stmt->execute([$id]);
        $customer = $stmt->fetch();
        if (!$customer) {
            return null;
        }

        $sales = $pdo->prepare(
            'SELECT id, invoice_no, sale_date, total, payment_status FROM sales
             WHERE customer_id = ? ORDER BY sale_date DESC LIMIT 50'
        );
        $sales->execute([$id]);
        $customer['purchase_history'] = $sales->fetchAll();
        return $customer;
    }

    public static function create(array $body): int
    {
        $name = trim($body['name'] ?? '');
        if ($name === '') {
            throw new RuntimeException('Customer name is required');
        }
        $stmt = Database::pdo()->prepare(
            'INSERT INTO customers (name, phone, email, address, company_name) VALUES (?,?,?,?,?)'
        );
        $stmt->execute([
            $name,
            $body['phone'] ?: null,
            $body['email'] ?: null,
            $body['address'] ?: null,
            $body['company_name'] ?: null,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $body): void
    {
        $name = trim($body['name'] ?? '');
        if ($name === '') {
            throw new RuntimeException('Customer name is required');
        }
        Database::pdo()->prepare(
            'UPDATE customers SET name=?, phone=?, email=?, address=?, company_name=? WHERE id=?'
        )->execute([
            $name,
            $body['phone'] ?: null,
            $body['email'] ?: null,
            $body['address'] ?: null,
            $body['company_name'] ?: null,
            $id,
        ]);
    }

    public static function destroy(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM customers WHERE id = ?')->execute([$id]);
    }
}
