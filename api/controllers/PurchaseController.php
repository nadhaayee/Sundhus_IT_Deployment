<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Numbering.php';
require_once __DIR__ . '/../core/Pricing.php';
require_once __DIR__ . '/ProductController.php';

class PurchaseController
{
    public static function index(): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $where = ['1=1'];
        $params = [];
        if (!empty($_GET['search'])) {
            $where[] = '(p.purchase_no LIKE ? OR s.name LIKE ? OR p.supplier_invoice_no LIKE ?)';
            $term = '%' . $_GET['search'] . '%';
            array_push($params, $term, $term, $term);
        }
        if (!empty($_GET['payment_status'])) {
            $where[] = 'p.payment_status = ?';
            $params[] = $_GET['payment_status'];
        }
        if (!empty($_GET['supplier_id'])) {
            $where[] = 'p.supplier_id = ?';
            $params[] = $_GET['supplier_id'];
        }
        if (!empty($_GET['date_from'])) {
            $where[] = 'DATE(p.purchase_date) >= ?';
            $params[] = $_GET['date_from'];
        }
        if (!empty($_GET['date_to'])) {
            $where[] = 'DATE(p.purchase_date) <= ?';
            $params[] = $_GET['date_to'];
        }

        $stmt = $pdo->prepare(
            "SELECT p.*, s.name AS supplier_name, u.name AS created_by_name
             FROM purchases p
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE " . implode(' AND ', $where) . '
             ORDER BY p.purchase_date DESC LIMIT 300'
        );
        $stmt->execute($params);
        Response::ok($stmt->fetchAll());
    }

    public static function show(int $id): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            "SELECT p.*, s.name AS supplier_name, s.phone AS supplier_phone, u.name AS created_by_name
             FROM purchases p
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE p.id = ?"
        );
        $stmt->execute([$id]);
        $purchase = $stmt->fetch();
        if (!$purchase) {
            Response::error('Purchase not found', 404);
        }

        $items = $pdo->prepare('SELECT * FROM purchase_items WHERE purchase_id = ?');
        $items->execute([$id]);
        $purchase['items'] = $items->fetchAll();

        Response::ok($purchase);
    }

    public static function store(): void
    {
        $auth = Auth::requireRole(['admin', 'manager']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $items = $body['items'] ?? [];
        if (empty($items)) {
            Response::error('At least one product line is required', 422);
        }

        $taxPercentage = (float) ($body['tax_percentage'] ?? 0);
        $pricingItems = array_map(fn($i) => ['quantity' => $i['quantity'], 'unit_price' => $i['unit_cost']], $items);
        $pricing = Pricing::compute($pricingItems, 'fixed', 0, $taxPercentage);

        $pdo = Database::pdo();
        // Numbering::next() runs its own transaction, so it must happen before beginTransaction().
        $prefix = $pdo->query('SELECT purchase_prefix FROM settings ORDER BY id LIMIT 1')->fetchColumn() ?: 'PUR';
        $purchaseNo = Numbering::next('purchase', $prefix);

        $pdo->beginTransaction();
        try {
            $paymentStatus = $body['payment_status'] ?? 'unpaid';
            $paidAmount = (float) ($body['paid_amount'] ?? ($paymentStatus === 'paid' ? $pricing['total'] : 0));

            $stmt = $pdo->prepare(
                'INSERT INTO purchases (
                    purchase_no, supplier_id, supplier_invoice_no, subtotal, tax_percentage, tax_amount,
                    total, paid_amount, payment_status, notes, created_by
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $purchaseNo,
                empty($body['supplier_id']) ? null : $body['supplier_id'],
                $body['supplier_invoice_no'] ?? null,
                $pricing['subtotal'],
                $taxPercentage,
                $pricing['tax_amount'],
                $pricing['total'],
                $paidAmount,
                $paymentStatus,
                $body['notes'] ?? null,
                $auth['id'],
            ]);
            $purchaseId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO purchase_items (purchase_id, product_id, product_name, quantity, unit_cost, line_total) VALUES (?,?,?,?,?,?)'
            );
            foreach ($items as $item) {
                $lineTotal = (float) $item['quantity'] * (float) $item['unit_cost'];
                $itemStmt->execute([
                    $purchaseId,
                    $item['product_id'] ?: null,
                    $item['product_name'],
                    $item['quantity'],
                    $item['unit_cost'],
                    $lineTotal,
                ]);
                if (!empty($item['product_id'])) {
                    $pdo->prepare('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?')
                        ->execute([$item['quantity'], $item['product_id']]);
                    ProductController::logMovement((int) $item['product_id'], (int) $item['quantity'], 'purchase', $purchaseNo, $auth['id']);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        Response::ok(['id' => $purchaseId, 'purchase_no' => $purchaseNo], 201);
    }

    public static function recordPayment(int $id): void
    {
        Auth::requireRole(['admin', 'manager']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $amount = (float) ($body['amount'] ?? 0);
        if ($amount <= 0) {
            Response::error('Payment amount must be greater than zero', 422);
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT total, paid_amount FROM purchases WHERE id = ?');
        $stmt->execute([$id]);
        $purchase = $stmt->fetch();
        if (!$purchase) {
            Response::error('Purchase not found', 404);
        }

        $newPaid = min((float) $purchase['total'], (float) $purchase['paid_amount'] + $amount);
        $status = $newPaid >= (float) $purchase['total'] ? 'paid' : 'partial';

        $pdo->prepare('UPDATE purchases SET paid_amount = ?, payment_status = ? WHERE id = ?')
            ->execute([$newPaid, $status, $id]);

        Response::ok(['message' => 'Payment recorded', 'paid_amount' => $newPaid, 'payment_status' => $status]);
    }
}
