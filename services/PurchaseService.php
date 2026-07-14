<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/numbering.php';
require_once __DIR__ . '/../includes/pricing.php';
require_once __DIR__ . '/ProductService.php';

class PurchaseService
{
    public static function list(array $filters): array
    {
        $pdo = Database::pdo();
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['search'])) {
            $where[] = '(p.purchase_no LIKE ? OR s.name LIKE ? OR p.supplier_invoice_no LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            array_push($params, $term, $term, $term);
        }
        if (!empty($filters['payment_status'])) {
            $where[] = 'p.payment_status = ?';
            $params[] = $filters['payment_status'];
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = 'p.supplier_id = ?';
            $params[] = $filters['supplier_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(p.purchase_date) >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(p.purchase_date) <= ?';
            $params[] = $filters['date_to'];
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
        return $stmt->fetchAll();
    }

    public static function get(int $id): ?array
    {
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
            return null;
        }

        $items = $pdo->prepare('SELECT * FROM purchase_items WHERE purchase_id = ?');
        $items->execute([$id]);
        $purchase['items'] = $items->fetchAll();
        return $purchase;
    }

    public static function create(array $body, int $userId): array
    {
        $items = $body['items'] ?? [];
        if (empty($items)) {
            throw new RuntimeException('At least one product line is required');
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
                $body['supplier_invoice_no'] ?: null,
                $pricing['subtotal'],
                $taxPercentage,
                $pricing['tax_amount'],
                $pricing['total'],
                $paidAmount,
                $paymentStatus,
                $body['notes'] ?: null,
                $userId,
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
                    ProductService::logMovement((int) $item['product_id'], (int) $item['quantity'], 'purchase', $purchaseNo, $userId);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return ['id' => $purchaseId, 'purchase_no' => $purchaseNo];
    }

    public static function recordPayment(int $id, float $amount): array
    {
        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be greater than zero');
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT total, paid_amount FROM purchases WHERE id = ?');
        $stmt->execute([$id]);
        $purchase = $stmt->fetch();
        if (!$purchase) {
            throw new RuntimeException('Purchase not found');
        }

        $newPaid = min((float) $purchase['total'], (float) $purchase['paid_amount'] + $amount);
        $status = $newPaid >= (float) $purchase['total'] ? 'paid' : 'partial';

        $pdo->prepare('UPDATE purchases SET paid_amount = ?, payment_status = ? WHERE id = ?')
            ->execute([$newPaid, $status, $id]);

        return ['paid_amount' => $newPaid, 'payment_status' => $status];
    }
}
