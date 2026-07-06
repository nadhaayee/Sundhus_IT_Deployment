<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class ReportController
{
    private static function dateRange(): array
    {
        return [$_GET['date_from'] ?? date('Y-m-01'), $_GET['date_to'] ?? date('Y-m-d')];
    }

    public static function sales(): void
    {
        Auth::require();
        [$from, $to] = self::dateRange();
        $pdo = Database::pdo();

        $where = ['DATE(s.sale_date) BETWEEN ? AND ?'];
        $params = [$from, $to];
        if (!empty($_GET['customer_id'])) {
            $where[] = 's.customer_id = ?';
            $params[] = $_GET['customer_id'];
        }
        if (!empty($_GET['product_id'])) {
            $where[] = 'EXISTS (SELECT 1 FROM sale_items si WHERE si.sale_id = s.id AND si.product_id = ?)';
            $params[] = $_GET['product_id'];
        }

        $rows = $pdo->prepare(
            "SELECT s.id, s.invoice_no, s.sale_date, s.subtotal, s.discount_amount, s.tax_amount, s.total,
                    s.payment_status, COALESCE(c.name, 'Walk-in Customer') AS customer_name
             FROM sales s LEFT JOIN customers c ON c.id = s.customer_id
             WHERE " . implode(' AND ', $where) . ' ORDER BY s.sale_date'
        );
        $rows->execute($params);
        $sales = $rows->fetchAll();

        $summary = [
            'count' => count($sales),
            'subtotal' => array_sum(array_column($sales, 'subtotal')),
            'discount' => array_sum(array_column($sales, 'discount_amount')),
            'tax' => array_sum(array_column($sales, 'tax_amount')),
            'total' => array_sum(array_column($sales, 'total')),
        ];

        Response::ok(['rows' => $sales, 'summary' => $summary]);
    }

    public static function profitAndLoss(): void
    {
        Auth::require();
        [$from, $to] = self::dateRange();
        $pdo = Database::pdo();

        // COGS uses each product's current purchase price (historical per-sale cost isn't tracked separately).
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(sale_date) BETWEEN ? AND ?");
        $stmt->execute([$from, $to]);
        $revenueTotal = (float) $stmt->fetchColumn();

        $cogsStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(si.quantity * p.purchase_price),0)
             FROM sale_items si
             JOIN sales s ON s.id = si.sale_id
             LEFT JOIN products p ON p.id = si.product_id
             WHERE DATE(s.sale_date) BETWEEN ? AND ?"
        );
        $cogsStmt->execute([$from, $to]);
        $cogs = (float) $cogsStmt->fetchColumn();

        $expenseStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?');
        $expenseStmt->execute([$from, $to]);
        $expenses = (float) $expenseStmt->fetchColumn();

        $grossProfit = $revenueTotal - $cogs;
        $netProfit = $grossProfit - $expenses;

        Response::ok([
            'date_from' => $from,
            'date_to' => $to,
            'revenue' => $revenueTotal,
            'cost_of_goods_sold' => $cogs,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'net_profit' => $netProfit,
        ]);
    }

    public static function expenses(): void
    {
        Auth::require();
        [$from, $to] = self::dateRange();
        $pdo = Database::pdo();

        $where = ['e.expense_date BETWEEN ? AND ?'];
        $params = [$from, $to];
        if (!empty($_GET['category_id'])) {
            $where[] = 'e.category_id = ?';
            $params[] = $_GET['category_id'];
        }

        $stmt = $pdo->prepare(
            "SELECT e.*, c.name AS category_name FROM expenses e
             LEFT JOIN expense_categories c ON c.id = e.category_id
             WHERE " . implode(' AND ', $where) . ' ORDER BY e.expense_date'
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $byCategory = [];
        foreach ($rows as $r) {
            $key = $r['category_name'] ?? 'Uncategorised';
            $byCategory[$key] = ($byCategory[$key] ?? 0) + (float) $r['amount'];
        }

        Response::ok([
            'rows' => $rows,
            'summary' => ['total' => array_sum(array_column($rows, 'amount')), 'by_category' => $byCategory],
        ]);
    }

    public static function purchases(): void
    {
        Auth::require();
        [$from, $to] = self::dateRange();
        $pdo = Database::pdo();

        $where = ['DATE(p.purchase_date) BETWEEN ? AND ?'];
        $params = [$from, $to];
        if (!empty($_GET['supplier_id'])) {
            $where[] = 'p.supplier_id = ?';
            $params[] = $_GET['supplier_id'];
        }

        $stmt = $pdo->prepare(
            "SELECT p.*, s.name AS supplier_name FROM purchases p
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             WHERE " . implode(' AND ', $where) . ' ORDER BY p.purchase_date'
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        Response::ok([
            'rows' => $rows,
            'summary' => [
                'count' => count($rows),
                'total' => array_sum(array_column($rows, 'total')),
                'paid' => array_sum(array_column($rows, 'paid_amount')),
            ],
        ]);
    }

    public static function inventoryValuation(): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $rows = $pdo->query(
            "SELECT p.id, p.name, c.name AS category_name, p.stock_qty, p.purchase_price, p.selling_price,
                    (p.stock_qty * p.purchase_price) AS cost_value,
                    (p.stock_qty * p.selling_price) AS retail_value
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.status = 'active'
             ORDER BY cost_value DESC"
        )->fetchAll();

        Response::ok([
            'rows' => $rows,
            'summary' => [
                'total_cost_value' => array_sum(array_column($rows, 'cost_value')),
                'total_retail_value' => array_sum(array_column($rows, 'retail_value')),
                'product_count' => count($rows),
            ],
        ]);
    }

    public static function bestSellers(): void
    {
        Auth::require();
        [$from, $to] = self::dateRange();
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            "SELECT si.product_name, SUM(si.quantity) AS qty_sold, SUM(si.line_total) AS revenue
             FROM sale_items si
             JOIN sales s ON s.id = si.sale_id
             WHERE DATE(s.sale_date) BETWEEN ? AND ?
             GROUP BY si.product_name
             ORDER BY qty_sold DESC LIMIT 50"
        );
        $stmt->execute([$from, $to]);
        Response::ok($stmt->fetchAll());
    }

    public static function customerPurchases(): void
    {
        Auth::require();
        [$from, $to] = self::dateRange();
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            "SELECT c.id, c.name, c.phone, COUNT(s.id) AS order_count, COALESCE(SUM(s.total),0) AS total_spent
             FROM customers c
             JOIN sales s ON s.customer_id = c.id
             WHERE DATE(s.sale_date) BETWEEN ? AND ?
             GROUP BY c.id, c.name, c.phone
             ORDER BY total_spent DESC"
        );
        $stmt->execute([$from, $to]);
        Response::ok($stmt->fetchAll());
    }

    public static function supplierReport(): void
    {
        Auth::require();
        [$from, $to] = self::dateRange();
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            "SELECT sup.id, sup.name, COUNT(p.id) AS purchase_count, COALESCE(SUM(p.total),0) AS total_value,
                    COALESCE(SUM(p.total - p.paid_amount),0) AS outstanding_balance
             FROM suppliers sup
             JOIN purchases p ON p.supplier_id = sup.id
             WHERE DATE(p.purchase_date) BETWEEN ? AND ?
             GROUP BY sup.id, sup.name
             ORDER BY total_value DESC"
        );
        $stmt->execute([$from, $to]);
        Response::ok($stmt->fetchAll());
    }

    public static function stockMovements(): void
    {
        Auth::require();
        [$from, $to] = self::dateRange();
        $pdo = Database::pdo();

        $where = ['DATE(sm.created_at) BETWEEN ? AND ?'];
        $params = [$from, $to];
        if (!empty($_GET['product_id'])) {
            $where[] = 'sm.product_id = ?';
            $params[] = $_GET['product_id'];
        }

        $stmt = $pdo->prepare(
            "SELECT sm.*, p.name AS product_name, u.name AS created_by_name
             FROM stock_movements sm
             LEFT JOIN products p ON p.id = sm.product_id
             LEFT JOIN users u ON u.id = sm.created_by
             WHERE " . implode(' AND ', $where) . '
             ORDER BY sm.created_at DESC LIMIT 500'
        );
        $stmt->execute($params);
        Response::ok($stmt->fetchAll());
    }

    public static function lowStock(): void
    {
        Auth::require();
        $rows = Database::pdo()->query(
            "SELECT p.id, p.name, c.name AS category_name, p.stock_qty, p.min_stock_qty, p.supplier_id, s.name AS supplier_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             WHERE p.status = 'active' AND p.stock_qty <= p.min_stock_qty
             ORDER BY p.stock_qty ASC"
        )->fetchAll();
        Response::ok($rows);
    }

    public static function revenueAnalysis(): void
    {
        Auth::require();
        [$from, $to] = self::dateRange();
        $groupBy = ($_GET['group_by'] ?? 'day') === 'month' ? '%Y-%m' : '%Y-%m-%d';
        $pdo = Database::pdo();

        $revenueStmt = $pdo->prepare(
            "SELECT DATE_FORMAT(sale_date, ?) AS period, COALESCE(SUM(total),0) AS revenue
             FROM sales WHERE DATE(sale_date) BETWEEN ? AND ? GROUP BY period ORDER BY period"
        );
        $revenueStmt->execute([$groupBy, $from, $to]);
        $revenue = $revenueStmt->fetchAll();

        $expenseStmt = $pdo->prepare(
            "SELECT DATE_FORMAT(expense_date, ?) AS period, COALESCE(SUM(amount),0) AS expenses
             FROM expenses WHERE expense_date BETWEEN ? AND ? GROUP BY period ORDER BY period"
        );
        $expenseStmt->execute([$groupBy, $from, $to]);
        $expenses = $expenseStmt->fetchAll();

        $expenseMap = array_column($expenses, 'expenses', 'period');
        $merged = array_map(fn($r) => [
            'period' => $r['period'],
            'revenue' => (float) $r['revenue'],
            'expenses' => (float) ($expenseMap[$r['period']] ?? 0),
        ], $revenue);

        Response::ok($merged);
    }
}
