<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class DashboardController
{
    public static function summary(): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $todaySales = (float) $pdo->query(
            "SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(sale_date) = CURDATE()"
        )->fetchColumn();

        $todayCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM sales WHERE DATE(sale_date) = CURDATE()"
        )->fetchColumn();

        $monthRevenue = (float) $pdo->query(
            "SELECT COALESCE(SUM(total),0) FROM sales WHERE YEAR(sale_date) = YEAR(CURDATE()) AND MONTH(sale_date) = MONTH(CURDATE())"
        )->fetchColumn();

        $monthExpenses = (float) $pdo->query(
            "SELECT COALESCE(SUM(amount),0) FROM expenses WHERE YEAR(expense_date) = YEAR(CURDATE()) AND MONTH(expense_date) = MONTH(CURDATE())"
        )->fetchColumn();

        $monthPurchases = (float) $pdo->query(
            "SELECT COALESCE(SUM(total),0) FROM purchases WHERE YEAR(purchase_date) = YEAR(CURDATE()) AND MONTH(purchase_date) = MONTH(CURDATE())"
        )->fetchColumn();

        $stockValue = (float) $pdo->query(
            "SELECT COALESCE(SUM(stock_qty * purchase_price),0) FROM products WHERE status = 'active'"
        )->fetchColumn();

        $stockRetailValue = (float) $pdo->query(
            "SELECT COALESCE(SUM(stock_qty * selling_price),0) FROM products WHERE status = 'active'"
        )->fetchColumn();

        $lowStockCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM products WHERE status = 'active' AND stock_qty <= min_stock_qty"
        )->fetchColumn();

        $lowStockProducts = $pdo->query(
            "SELECT id, name, stock_qty, min_stock_qty FROM products
             WHERE status = 'active' AND stock_qty <= min_stock_qty
             ORDER BY stock_qty ASC LIMIT 10"
        )->fetchAll();

        $recentSales = $pdo->query(
            "SELECT s.id, s.invoice_no, s.total, s.payment_status, s.sale_date,
                    COALESCE(c.name, 'Walk-in Customer') AS customer_name
             FROM sales s
             LEFT JOIN customers c ON c.id = s.customer_id
             ORDER BY s.sale_date DESC LIMIT 8"
        )->fetchAll();

        // Last 14 days revenue trend for the dashboard chart.
        $trend = $pdo->query(
            "SELECT DATE(sale_date) AS day, COALESCE(SUM(total),0) AS revenue
             FROM sales
             WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
             GROUP BY DATE(sale_date)
             ORDER BY day ASC"
        )->fetchAll();

        $unpaidCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM sales WHERE payment_status IN ('unpaid','partial')"
        )->fetchColumn();

        $topProducts = $pdo->query(
            "SELECT si.product_name, SUM(si.quantity) AS qty_sold, SUM(si.line_total) AS revenue
             FROM sale_items si
             JOIN sales s ON s.id = si.sale_id
             WHERE s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             GROUP BY si.product_name
             ORDER BY qty_sold DESC LIMIT 5"
        )->fetchAll();

        Response::ok([
            'today_sales' => $todaySales,
            'today_count' => $todayCount,
            'month_revenue' => $monthRevenue,
            'month_expenses' => $monthExpenses,
            'month_purchases' => $monthPurchases,
            'stock_value_cost' => $stockValue,
            'stock_value_retail' => $stockRetailValue,
            'low_stock_count' => $lowStockCount,
            'low_stock_products' => $lowStockProducts,
            'recent_sales' => $recentSales,
            'revenue_trend' => $trend,
            'unpaid_invoices_count' => $unpaidCount,
            'top_products' => $topProducts,
        ]);
    }
}
