<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Numbering.php';
require_once __DIR__ . '/../core/Pricing.php';
require_once __DIR__ . '/ProductController.php';

class SaleController
{
    public static function index(): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $where = ['1=1'];
        $params = [];

        if (!empty($_GET['search'])) {
            $where[] = '(s.invoice_no LIKE ? OR c.name LIKE ? OR c.phone LIKE ?)';
            $term = '%' . $_GET['search'] . '%';
            array_push($params, $term, $term, $term);
        }
        if (!empty($_GET['payment_status'])) {
            $where[] = 's.payment_status = ?';
            $params[] = $_GET['payment_status'];
        }
        if (!empty($_GET['customer_id'])) {
            $where[] = 's.customer_id = ?';
            $params[] = $_GET['customer_id'];
        }
        if (!empty($_GET['date_from'])) {
            $where[] = 'DATE(s.sale_date) >= ?';
            $params[] = $_GET['date_from'];
        }
        if (!empty($_GET['date_to'])) {
            $where[] = 'DATE(s.sale_date) <= ?';
            $params[] = $_GET['date_to'];
        }

        $sql = "SELECT s.*, COALESCE(c.name, 'Walk-in Customer') AS customer_name, u.name AS salesperson_name
                FROM sales s
                LEFT JOIN customers c ON c.id = s.customer_id
                LEFT JOIN users u ON u.id = s.created_by
                WHERE " . implode(' AND ', $where) . '
                ORDER BY s.sale_date DESC LIMIT 300';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        Response::ok($stmt->fetchAll());
    }

    public static function show(int $id): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            "SELECT s.*, c.name AS customer_name, c.phone AS customer_phone, c.email AS customer_email,
                    c.address AS customer_address, u.name AS salesperson_name
             FROM sales s
             LEFT JOIN customers c ON c.id = s.customer_id
             LEFT JOIN users u ON u.id = s.created_by
             WHERE s.id = ?"
        );
        $stmt->execute([$id]);
        $sale = $stmt->fetch();
        if (!$sale) {
            Response::error('Sale not found', 404);
        }

        $items = $pdo->prepare('SELECT * FROM sale_items WHERE sale_id = ?');
        $items->execute([$id]);
        $sale['items'] = $items->fetchAll();

        Response::ok($sale);
    }

    public static function store(): void
    {
        $auth = Auth::requireRole(['admin', 'manager', 'sales']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $items = $body['items'] ?? [];
        if (empty($items)) {
            Response::error('At least one product line is required', 422);
        }

        $discountType = $body['discount_type'] ?? 'fixed';
        $discountValue = (float) ($body['discount_value'] ?? 0);
        $taxPercentage = (float) ($body['tax_percentage'] ?? 0);
        $pricing = Pricing::compute($items, $discountType, $discountValue, $taxPercentage);

        $pdo = Database::pdo();
        // Numbering::next() runs its own atomic transaction, so it must run before (not inside)
        // the transaction below — PDO/MySQL does not support nested transactions.
        $prefix = $pdo->query('SELECT invoice_prefix FROM settings ORDER BY id LIMIT 1')->fetchColumn() ?: 'INV';
        $invoiceNo = Numbering::next('invoice', $prefix);

        $pdo->beginTransaction();
        try {
            // Lock and validate stock for every product-backed line before committing to the sale.
            foreach ($items as $item) {
                if (empty($item['product_id'])) {
                    continue;
                }
                $stmt = $pdo->prepare('SELECT stock_qty, name FROM products WHERE id = ? FOR UPDATE');
                $stmt->execute([$item['product_id']]);
                $product = $stmt->fetch();
                if (!$product || $product['stock_qty'] < $item['quantity']) {
                    throw new RuntimeException('Insufficient stock for ' . ($product['name'] ?? $item['product_name']));
                }
            }

            $paidAmount = (float) ($body['paid_amount'] ?? (($body['payment_status'] ?? '') === 'paid' ? $pricing['total'] : 0));

            $stmt = $pdo->prepare(
                'INSERT INTO sales (
                    invoice_no, customer_id, subtotal, discount_type, discount_value, discount_amount,
                    tax_percentage, tax_amount, total, paid_amount, payment_method, payment_status,
                    warranty_note, notes, quotation_id, created_by
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $invoiceNo,
                empty($body['customer_id']) ? null : $body['customer_id'],
                $pricing['subtotal'],
                $discountType,
                $discountValue,
                $pricing['discount_amount'],
                $taxPercentage,
                $pricing['tax_amount'],
                $pricing['total'],
                $paidAmount,
                $body['payment_method'] ?? 'cash',
                $body['payment_status'] ?? 'paid',
                $body['warranty_note'] ?? null,
                $body['notes'] ?? null,
                $body['quotation_id'] ?? null,
                $auth['id'],
            ]);
            $saleId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, line_total) VALUES (?,?,?,?,?,?)'
            );
            foreach ($items as $item) {
                $lineTotal = (float) $item['quantity'] * (float) $item['unit_price'];
                $itemStmt->execute([
                    $saleId,
                    $item['product_id'] ?: null,
                    $item['product_name'],
                    $item['quantity'],
                    $item['unit_price'],
                    $lineTotal,
                ]);
                if (!empty($item['product_id'])) {
                    $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?')
                        ->execute([$item['quantity'], $item['product_id']]);
                    ProductController::logMovement((int) $item['product_id'], -(int) $item['quantity'], 'sale', $invoiceNo, $auth['id']);
                }
            }

            if (!empty($body['quotation_id'])) {
                $pdo->prepare("UPDATE quotations SET status = 'converted' WHERE id = ?")->execute([$body['quotation_id']]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            if ($e instanceof RuntimeException) {
                Response::error($e->getMessage(), 422);
            }
            throw $e;
        }

        Response::ok(['id' => $saleId, 'invoice_no' => $invoiceNo], 201);
    }

    public static function recordPayment(int $id): void
    {
        Auth::requireRole(['admin', 'manager', 'sales']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $amount = (float) ($body['amount'] ?? 0);
        if ($amount <= 0) {
            Response::error('Payment amount must be greater than zero', 422);
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT total, paid_amount FROM sales WHERE id = ?');
        $stmt->execute([$id]);
        $sale = $stmt->fetch();
        if (!$sale) {
            Response::error('Sale not found', 404);
        }

        $newPaid = min((float) $sale['total'], (float) $sale['paid_amount'] + $amount);
        $status = $newPaid >= (float) $sale['total'] ? 'paid' : 'partial';

        $pdo->prepare('UPDATE sales SET paid_amount = ?, payment_status = ? WHERE id = ?')
            ->execute([$newPaid, $status, $id]);

        Response::ok(['message' => 'Payment recorded', 'paid_amount' => $newPaid, 'payment_status' => $status]);
    }
}
