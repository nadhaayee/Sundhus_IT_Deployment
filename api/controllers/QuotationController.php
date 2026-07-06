<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Numbering.php';
require_once __DIR__ . '/../core/Pricing.php';
require_once __DIR__ . '/ProductController.php';

class QuotationController
{
    public static function index(): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $where = ['1=1'];
        $params = [];
        if (!empty($_GET['search'])) {
            $where[] = '(q.quotation_no LIKE ? OR c.name LIKE ?)';
            $term = '%' . $_GET['search'] . '%';
            array_push($params, $term, $term);
        }
        if (!empty($_GET['status'])) {
            $where[] = 'q.status = ?';
            $params[] = $_GET['status'];
        }

        $stmt = $pdo->prepare(
            "SELECT q.*, COALESCE(c.name, 'Walk-in Customer') AS customer_name, u.name AS created_by_name
             FROM quotations q
             LEFT JOIN customers c ON c.id = q.customer_id
             LEFT JOIN users u ON u.id = q.created_by
             WHERE " . implode(' AND ', $where) . '
             ORDER BY q.quote_date DESC LIMIT 300'
        );
        $stmt->execute($params);
        Response::ok($stmt->fetchAll());
    }

    public static function show(int $id): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            "SELECT q.*, c.name AS customer_name, c.phone AS customer_phone, c.email AS customer_email,
                    c.address AS customer_address, u.name AS created_by_name
             FROM quotations q
             LEFT JOIN customers c ON c.id = q.customer_id
             LEFT JOIN users u ON u.id = q.created_by
             WHERE q.id = ?"
        );
        $stmt->execute([$id]);
        $quotation = $stmt->fetch();
        if (!$quotation) {
            Response::error('Quotation not found', 404);
        }

        $items = $pdo->prepare('SELECT * FROM quotation_items WHERE quotation_id = ?');
        $items->execute([$id]);
        $quotation['items'] = $items->fetchAll();

        Response::ok($quotation);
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
        $prefix = $pdo->query('SELECT quotation_prefix FROM settings ORDER BY id LIMIT 1')->fetchColumn() ?: 'QTN';
        $quotationNo = Numbering::next('quotation', $prefix);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO quotations (
                    quotation_no, customer_id, valid_until, subtotal, discount_type, discount_value,
                    discount_amount, tax_percentage, tax_amount, total, status, notes, terms, created_by
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $quotationNo,
                empty($body['customer_id']) ? null : $body['customer_id'],
                empty($body['valid_until']) ? null : $body['valid_until'],
                $pricing['subtotal'],
                $discountType,
                $discountValue,
                $pricing['discount_amount'],
                $taxPercentage,
                $pricing['tax_amount'],
                $pricing['total'],
                $body['status'] ?? 'draft',
                $body['notes'] ?? null,
                $body['terms'] ?? null,
                $auth['id'],
            ]);
            $quotationId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO quotation_items (quotation_id, product_id, product_name, quantity, unit_price, line_total) VALUES (?,?,?,?,?,?)'
            );
            foreach ($items as $item) {
                $itemStmt->execute([
                    $quotationId,
                    $item['product_id'] ?: null,
                    $item['product_name'],
                    $item['quantity'],
                    $item['unit_price'],
                    (float) $item['quantity'] * (float) $item['unit_price'],
                ]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        Response::ok(['id' => $quotationId, 'quotation_no' => $quotationNo], 201);
    }

    public static function updateStatus(int $id): void
    {
        Auth::requireRole(['admin', 'manager', 'sales']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $status = $body['status'] ?? '';
        if (!in_array($status, ['draft', 'sent', 'approved', 'rejected', 'expired'], true)) {
            Response::error('Invalid status', 422);
        }
        Database::pdo()->prepare('UPDATE quotations SET status = ? WHERE id = ?')->execute([$status, $id]);
        Response::ok(['message' => 'Quotation status updated']);
    }

    // Converts an approved quotation into a sale in one step, without re-entering line items.
    public static function convert(int $id): void
    {
        $auth = Auth::requireRole(['admin', 'manager', 'sales']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT * FROM quotations WHERE id = ?');
        $stmt->execute([$id]);
        $quotation = $stmt->fetch();
        if (!$quotation) {
            Response::error('Quotation not found', 404);
        }
        if ($quotation['status'] === 'converted') {
            Response::error('This quotation has already been converted to an invoice', 422);
        }

        $itemsStmt = $pdo->prepare('SELECT * FROM quotation_items WHERE quotation_id = ?');
        $itemsStmt->execute([$id]);
        $items = $itemsStmt->fetchAll();

        // Numbering::next() runs its own atomic transaction, so it must run before (not inside)
        // the transaction below — PDO/MySQL does not support nested transactions.
        $prefix = $pdo->query('SELECT invoice_prefix FROM settings ORDER BY id LIMIT 1')->fetchColumn() ?: 'INV';
        $invoiceNo = Numbering::next('invoice', $prefix);

        $pdo->beginTransaction();
        try {
            foreach ($items as $item) {
                if (empty($item['product_id'])) {
                    continue;
                }
                $s = $pdo->prepare('SELECT stock_qty, name FROM products WHERE id = ? FOR UPDATE');
                $s->execute([$item['product_id']]);
                $product = $s->fetch();
                if (!$product || $product['stock_qty'] < $item['quantity']) {
                    throw new RuntimeException('Insufficient stock for ' . ($product['name'] ?? $item['product_name']));
                }
            }

            $total = (float) $quotation['total'];
            $paymentStatus = $body['payment_status'] ?? 'unpaid';
            $paidAmount = (float) ($body['paid_amount'] ?? ($paymentStatus === 'paid' ? $total : 0));

            $saleStmt = $pdo->prepare(
                'INSERT INTO sales (
                    invoice_no, customer_id, subtotal, discount_type, discount_value, discount_amount,
                    tax_percentage, tax_amount, total, paid_amount, payment_method, payment_status,
                    warranty_note, notes, quotation_id, created_by
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $saleStmt->execute([
                $invoiceNo,
                $quotation['customer_id'],
                $quotation['subtotal'],
                $quotation['discount_type'],
                $quotation['discount_value'],
                $quotation['discount_amount'],
                $quotation['tax_percentage'],
                $quotation['tax_amount'],
                $total,
                $paidAmount,
                $body['payment_method'] ?? 'cash',
                $paymentStatus,
                $body['warranty_note'] ?? null,
                'Converted from quotation ' . $quotation['quotation_no'],
                $id,
                $auth['id'],
            ]);
            $saleId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, line_total) VALUES (?,?,?,?,?,?)'
            );
            foreach ($items as $item) {
                $itemStmt->execute([
                    $saleId, $item['product_id'], $item['product_name'], $item['quantity'], $item['unit_price'], $item['line_total'],
                ]);
                if (!empty($item['product_id'])) {
                    $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?')
                        ->execute([$item['quantity'], $item['product_id']]);
                    ProductController::logMovement((int) $item['product_id'], -(int) $item['quantity'], 'sale', $invoiceNo, $auth['id']);
                }
            }

            $pdo->prepare("UPDATE quotations SET status = 'converted' WHERE id = ?")->execute([$id]);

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
}
