<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/numbering.php';
require_once __DIR__ . '/../includes/pricing.php';
require_once __DIR__ . '/ProductService.php';

class SaleService
{
    public static function list(array $filters): array
    {
        $pdo = Database::pdo();
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(s.invoice_no LIKE ? OR c.name LIKE ? OR c.phone LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            array_push($params, $term, $term, $term);
        }
        if (!empty($filters['payment_status'])) {
            $where[] = 's.payment_status = ?';
            $params[] = $filters['payment_status'];
        }
        if (!empty($filters['customer_id'])) {
            $where[] = 's.customer_id = ?';
            $params[] = $filters['customer_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(s.sale_date) >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(s.sale_date) <= ?';
            $params[] = $filters['date_to'];
        }

        $sql = "SELECT s.*, COALESCE(c.name, 'Walk-in Customer') AS customer_name, u.name AS salesperson_name
                FROM sales s
                LEFT JOIN customers c ON c.id = s.customer_id
                LEFT JOIN users u ON u.id = s.created_by
                WHERE " . implode(' AND ', $where) . '
                ORDER BY s.sale_date DESC LIMIT 300';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function get(int $id): ?array
    {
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
            return null;
        }

        $items = $pdo->prepare('SELECT * FROM sale_items WHERE sale_id = ?');
        $items->execute([$id]);
        $sale['items'] = $items->fetchAll();
        return $sale;
    }

    // Returns ['id' => int, 'invoice_no' => string]. Throws RuntimeException on validation/stock failure.
    public static function create(array $body, int $userId): array
    {
        $items = $body['items'] ?? [];
        if (empty($items)) {
            throw new RuntimeException('At least one product line is required');
        }
        if (empty($body['customer_id'])) {
            throw new RuntimeException('A customer is required for a sale. Select an existing customer or add a new one.');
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
                $body['warranty_note'] ?: null,
                $body['notes'] ?: null,
                $body['quotation_id'] ?? null,
                $userId,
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
                    ProductService::logMovement((int) $item['product_id'], -(int) $item['quantity'], 'sale', $invoiceNo, $userId);
                }
            }

            if (!empty($body['quotation_id'])) {
                $pdo->prepare("UPDATE quotations SET status = 'converted' WHERE id = ?")->execute([$body['quotation_id']]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return ['id' => $saleId, 'invoice_no' => $invoiceNo];
    }

    public static function recordPayment(int $id, float $amount): array
    {
        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be greater than zero');
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT total, paid_amount FROM sales WHERE id = ?');
        $stmt->execute([$id]);
        $sale = $stmt->fetch();
        if (!$sale) {
            throw new RuntimeException('Sale not found');
        }

        $newPaid = min((float) $sale['total'], (float) $sale['paid_amount'] + $amount);
        $status = $newPaid >= (float) $sale['total'] ? 'paid' : 'partial';

        $pdo->prepare('UPDATE sales SET paid_amount = ?, payment_status = ? WHERE id = ?')
            ->execute([$newPaid, $status, $id]);

        return ['paid_amount' => $newPaid, 'payment_status' => $status];
    }
}
