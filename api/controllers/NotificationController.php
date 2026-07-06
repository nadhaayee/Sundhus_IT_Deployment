<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

// Notifications are computed live from current data rather than stored/synced,
// so they're always accurate and never go stale.
class NotificationController
{
    public static function summary(): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $lowStock = $pdo->query(
            "SELECT id, name, stock_qty, min_stock_qty FROM products
             WHERE status = 'active' AND stock_qty <= min_stock_qty
             ORDER BY stock_qty ASC LIMIT 10"
        )->fetchAll();

        $unpaidInvoices = $pdo->query(
            "SELECT s.id, s.invoice_no, s.total, s.paid_amount, s.payment_status,
                    COALESCE(c.name, 'Walk-in Customer') AS customer_name
             FROM sales s LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.payment_status IN ('unpaid','partial')
             ORDER BY s.sale_date ASC LIMIT 10"
        )->fetchAll();

        $overdueQuotations = $pdo->query(
            "SELECT q.id, q.quotation_no, q.valid_until, COALESCE(c.name, 'Walk-in Customer') AS customer_name
             FROM quotations q LEFT JOIN customers c ON c.id = q.customer_id
             WHERE q.status NOT IN ('converted','rejected','expired')
               AND q.valid_until IS NOT NULL AND q.valid_until < CURDATE()
             ORDER BY q.valid_until ASC LIMIT 10"
        )->fetchAll();

        $warrantyExpiring = $pdo->query(
            "SELECT s.invoice_no, si.product_name, s.sale_date, p.warranty_months,
                    DATE_ADD(s.sale_date, INTERVAL p.warranty_months MONTH) AS warranty_expires_on
             FROM sale_items si
             JOIN sales s ON s.id = si.sale_id
             JOIN products p ON p.id = si.product_id
             WHERE p.warranty_months > 0
               AND DATE_ADD(s.sale_date, INTERVAL p.warranty_months MONTH)
                   BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
             ORDER BY warranty_expires_on ASC LIMIT 10"
        )->fetchAll();

        $todaySales = $pdo->query(
            "SELECT COUNT(*) AS count, COALESCE(SUM(total),0) AS total FROM sales WHERE DATE(sale_date) = CURDATE()"
        )->fetch();

        Response::ok([
            'low_stock' => $lowStock,
            'unpaid_invoices' => $unpaidInvoices,
            'overdue_quotations' => $overdueQuotations,
            'warranty_expiring' => $warrantyExpiring,
            'daily_summary' => $todaySales,
            'total_count' => count($lowStock) + count($unpaidInvoices) + count($overdueQuotations) + count($warrantyExpiring),
        ]);
    }
}
