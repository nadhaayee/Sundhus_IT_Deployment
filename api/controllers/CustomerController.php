<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class CustomerController
{
    public static function index(): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $where = '1=1';
        $params = [];
        if (!empty($_GET['search'])) {
            $where = '(name LIKE ? OR phone LIKE ? OR email LIKE ? OR company_name LIKE ?)';
            $term = '%' . $_GET['search'] . '%';
            $params = [$term, $term, $term, $term];
        }

        $stmt = $pdo->prepare(
            "SELECT c.*,
                (SELECT COUNT(*) FROM sales s WHERE s.customer_id = c.id) AS total_orders,
                (SELECT COALESCE(SUM(s.total),0) FROM sales s WHERE s.customer_id = c.id) AS total_spent
             FROM customers c WHERE $where ORDER BY c.name"
        );
        $stmt->execute($params);
        Response::ok($stmt->fetchAll());
    }

    public static function show(int $id): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
        $stmt->execute([$id]);
        $customer = $stmt->fetch();
        if (!$customer) {
            Response::error('Customer not found', 404);
        }

        $sales = $pdo->prepare(
            'SELECT id, invoice_no, sale_date, total, payment_status FROM sales
             WHERE customer_id = ? ORDER BY sale_date DESC LIMIT 50'
        );
        $sales->execute([$id]);
        $customer['purchase_history'] = $sales->fetchAll();

        Response::ok($customer);
    }

    public static function store(): void
    {
        Auth::require();
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($body['name'] ?? '');
        if ($name === '') {
            Response::error('Customer name is required', 422);
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO customers (name, phone, email, address, company_name) VALUES (?,?,?,?,?)'
        );
        $stmt->execute([
            $name,
            $body['phone'] ?? null,
            $body['email'] ?? null,
            $body['address'] ?? null,
            $body['company_name'] ?? null,
        ]);
        Response::ok(['id' => (int) Database::pdo()->lastInsertId()], 201);
    }

    public static function update(int $id): void
    {
        Auth::require();
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        Database::pdo()->prepare(
            'UPDATE customers SET name=?, phone=?, email=?, address=?, company_name=? WHERE id=?'
        )->execute([
            $body['name'] ?? '',
            $body['phone'] ?? null,
            $body['email'] ?? null,
            $body['address'] ?? null,
            $body['company_name'] ?? null,
            $id,
        ]);
        Response::ok(['message' => 'Customer updated']);
    }

    public static function destroy(int $id): void
    {
        Auth::requireRole(['admin', 'manager']);
        Database::pdo()->prepare('DELETE FROM customers WHERE id = ?')->execute([$id]);
        Response::ok(['message' => 'Customer deleted']);
    }
}
