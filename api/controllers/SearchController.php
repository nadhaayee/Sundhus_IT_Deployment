<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class SearchController
{
    public static function global(): void
    {
        Auth::require();
        $term = trim($_GET['q'] ?? '');
        if ($term === '') {
            Response::ok(['products' => [], 'customers' => [], 'suppliers' => [], 'sales' => [], 'quotations' => [], 'expenses' => []]);
        }
        $like = '%' . $term . '%';
        $pdo = Database::pdo();

        $products = $pdo->prepare(
            "SELECT id, name, barcode, serial_number FROM products
             WHERE name LIKE ? OR barcode LIKE ? OR serial_number LIKE ? OR imei LIKE ? LIMIT 5"
        );
        $products->execute([$like, $like, $like, $like]);

        $customers = $pdo->prepare('SELECT id, name, phone FROM customers WHERE name LIKE ? OR phone LIKE ? LIMIT 5');
        $customers->execute([$like, $like]);

        $suppliers = $pdo->prepare('SELECT id, name, phone FROM suppliers WHERE name LIKE ? OR phone LIKE ? LIMIT 5');
        $suppliers->execute([$like, $like]);

        $sales = $pdo->prepare(
            "SELECT s.id, s.invoice_no, s.total, COALESCE(c.name,'Walk-in Customer') AS customer_name
             FROM sales s LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.invoice_no LIKE ? OR c.name LIKE ? OR c.phone LIKE ? LIMIT 5"
        );
        $sales->execute([$like, $like, $like]);

        $quotations = $pdo->prepare(
            "SELECT q.id, q.quotation_no, q.total, COALESCE(c.name,'Walk-in Customer') AS customer_name
             FROM quotations q LEFT JOIN customers c ON c.id = q.customer_id
             WHERE q.quotation_no LIKE ? OR c.name LIKE ? LIMIT 5"
        );
        $quotations->execute([$like, $like]);

        $expenses = $pdo->prepare('SELECT id, expense_no, amount, description FROM expenses WHERE expense_no LIKE ? OR description LIKE ? LIMIT 5');
        $expenses->execute([$like, $like]);

        Response::ok([
            'products' => $products->fetchAll(),
            'customers' => $customers->fetchAll(),
            'suppliers' => $suppliers->fetchAll(),
            'sales' => $sales->fetchAll(),
            'quotations' => $quotations->fetchAll(),
            'expenses' => $expenses->fetchAll(),
        ]);
    }
}
