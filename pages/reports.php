<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/ReportService.php';
require_once __DIR__ . '/../services/CatalogService.php';
require_once __DIR__ . '/../services/SupplierService.php';
require_once __DIR__ . '/../services/CustomerService.php';
require_once __DIR__ . '/../services/ProductService.php';
require_once __DIR__ . '/../services/ExpenseCategoryService.php';

Auth::requireRole(['admin', 'manager']);

// key => [label, needs_date_range, extra_filter, columns[ [key,label,format] ], summary_keys?]
$REPORT_TYPES = [
    'sales' => ['label' => 'Sales Report', 'date_range' => true, 'filter' => 'product', 'columns' => [
        ['invoice_no', 'Invoice #'], ['customer_name', 'Customer'], ['sale_date', 'Date', 'datetime'],
        ['total', 'Total', 'currency'], ['payment_status', 'Status'],
    ]],
    'profit_loss' => ['label' => 'Profit & Loss', 'date_range' => true, 'filter' => null, 'columns' => []],
    'expenses' => ['label' => 'Expense Report', 'date_range' => true, 'filter' => 'expense_category', 'columns' => [
        ['expense_no', 'Voucher #'], ['category_name', 'Category'], ['expense_date', 'Date', 'date'],
        ['amount', 'Amount', 'currency'], ['description', 'Description'],
    ]],
    'purchases' => ['label' => 'Purchase Report', 'date_range' => true, 'filter' => 'supplier', 'columns' => [
        ['purchase_no', 'Purchase #'], ['supplier_name', 'Supplier'], ['purchase_date', 'Date', 'datetime'],
        ['total', 'Total', 'currency'], ['payment_status', 'Status'],
    ]],
    'inventory_valuation' => ['label' => 'Inventory Valuation', 'date_range' => false, 'filter' => null, 'columns' => [
        ['name', 'Product'], ['category_name', 'Category'], ['stock_qty', 'Stock'],
        ['cost_value', 'Cost Value', 'currency'], ['retail_value', 'Retail Value', 'currency'],
    ]],
    'best_sellers' => ['label' => 'Best Selling Products', 'date_range' => true, 'filter' => null, 'columns' => [
        ['product_name', 'Product'], ['qty_sold', 'Qty Sold'], ['revenue', 'Revenue', 'currency'],
    ]],
    'customer_purchases' => ['label' => 'Customer Purchase Report', 'date_range' => true, 'filter' => null, 'columns' => [
        ['name', 'Customer'], ['phone', 'Phone'], ['order_count', 'Orders'], ['total_spent', 'Total Spent', 'currency'],
    ]],
    'suppliers' => ['label' => 'Supplier Report', 'date_range' => true, 'filter' => null, 'columns' => [
        ['name', 'Supplier'], ['purchase_count', 'Purchases'], ['total_value', 'Total Value', 'currency'],
        ['outstanding_balance', 'Outstanding', 'currency'],
    ]],
    'stock_movements' => ['label' => 'Stock Movement Report', 'date_range' => true, 'filter' => 'product', 'columns' => [
        ['product_name', 'Product'], ['change_qty', 'Change'], ['reason', 'Reason'],
        ['reference', 'Reference'], ['created_at', 'Date', 'datetime'],
    ]],
    'low_stock' => ['label' => 'Low Stock Report', 'date_range' => false, 'filter' => null, 'columns' => [
        ['name', 'Product'], ['category_name', 'Category'], ['stock_qty', 'Stock'],
        ['min_stock_qty', 'Min Level'], ['supplier_name', 'Supplier'],
    ]],
    'revenue_analysis' => ['label' => 'Revenue Analysis', 'date_range' => true, 'filter' => null, 'columns' => [
        ['period', 'Period'], ['revenue', 'Revenue', 'currency'], ['expenses', 'Expenses', 'currency'],
    ]],
];

$type = $_GET['type'] ?? 'sales';
if (!isset($REPORT_TYPES[$type])) {
    $type = 'sales';
}
$config = $REPORT_TYPES[$type];

$filters = [
    'date_from' => $_GET['date_from'] ?? date('Y-m-01'),
    'date_to' => $_GET['date_to'] ?? date('Y-m-d'),
    'product_id' => $_GET['product_id'] ?? '',
    'customer_id' => $_GET['customer_id'] ?? '',
    'supplier_id' => $_GET['supplier_id'] ?? '',
    'category_id' => $_GET['category_id'] ?? '',
];

$methodMap = [
    'sales' => 'sales', 'profit_loss' => 'profitAndLoss', 'expenses' => 'expenses',
    'purchases' => 'purchases', 'inventory_valuation' => 'inventoryValuation',
    'best_sellers' => 'bestSellers', 'customer_purchases' => 'customerPurchases',
    'suppliers' => 'supplierReport', 'stock_movements' => 'stockMovements',
    'low_stock' => 'lowStock', 'revenue_analysis' => 'revenueAnalysis',
];
$method = $methodMap[$type];
$result = ReportService::$method($filters);
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

function report_format($value, ?string $format, string $currency)
{
    if ($format === 'currency') {
        return format_currency($value, $currency);
    }
    if ($format === 'date') {
        return format_date($value);
    }
    if ($format === 'datetime') {
        return format_datetime($value);
    }
    return e((string) ($value ?? '-'));
}

if (($_GET['export'] ?? '') === 'csv') {
    $rows = $result['rows'] ?? [$result];
    $columns = $config['columns'] ?: array_map(fn($k) => [$k, ucwords(str_replace('_', ' ', $k))], array_keys($result));
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $type . '_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, array_column($columns, 1));
    foreach ($rows as $row) {
        fputcsv($out, array_map(fn($c) => $row[$c[0]] ?? '', $columns));
    }
    fclose($out);
    exit;
}

$pageTitle = 'Reports';
require __DIR__ . '/../includes/layout_top.php';

if ($type !== 'profit_loss') {
    $exportTarget = '#report-results';
    $exportFilename = $type;
    require __DIR__ . '/../includes/export_toolbar.php';
}
?>

<form method="get" class="bg-white border rounded-xl p-4 mb-4 flex flex-wrap items-end gap-3">
  <div>
    <label class="block text-xs text-gray-500 mb-1">Report</label>
    <select name="type" onchange="this.form.submit()" class="px-3 py-2 border rounded-lg text-sm">
      <?php foreach ($REPORT_TYPES as $key => $cfg): ?>
        <option value="<?= $key ?>" <?= $type === $key ? 'selected' : '' ?>><?= e($cfg['label']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php if ($config['date_range']): ?>
    <div>
      <label class="block text-xs text-gray-500 mb-1">From</label>
      <input type="date" name="date_from" value="<?= e($filters['date_from']) ?>" class="px-3 py-2 border rounded-lg text-sm">
    </div>
    <div>
      <label class="block text-xs text-gray-500 mb-1">To</label>
      <input type="date" name="date_to" value="<?= e($filters['date_to']) ?>" class="px-3 py-2 border rounded-lg text-sm">
    </div>
  <?php endif; ?>

  <?php if ($config['filter'] === 'product'): ?>
    <div>
      <label class="block text-xs text-gray-500 mb-1">Product</label>
      <select name="product_id" class="px-3 py-2 border rounded-lg text-sm">
        <option value="">All</option>
        <?php foreach (ProductService::list(['status' => 'all']) as $p): ?>
          <option value="<?= (int) $p['id'] ?>" <?= (string) $filters['product_id'] === (string) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php elseif ($config['filter'] === 'supplier'): ?>
    <div>
      <label class="block text-xs text-gray-500 mb-1">Supplier</label>
      <select name="supplier_id" class="px-3 py-2 border rounded-lg text-sm">
        <option value="">All</option>
        <?php foreach (SupplierService::list([]) as $s): ?>
          <option value="<?= (int) $s['id'] ?>" <?= (string) $filters['supplier_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php elseif ($config['filter'] === 'expense_category'): ?>
    <div>
      <label class="block text-xs text-gray-500 mb-1">Category</label>
      <select name="category_id" class="px-3 py-2 border rounded-lg text-sm">
        <option value="">All</option>
        <?php foreach (ExpenseCategoryService::list() as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (string) $filters['category_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php endif; ?>

  <button type="submit" class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50">Apply</button>
  <a href="?<?= e(http_build_query(array_merge(['type' => $type], $filters, ['export' => 'csv']))) ?>" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white rounded-lg text-sm">Export CSV</a>
</form>

<div id="report-results">
  <?php if ($type === 'profit_loss'): ?>
    <div class="bg-white border rounded-xl p-6 max-w-lg space-y-2 text-sm">
      <div class="flex justify-between"><span>Revenue</span><span><?= e(format_currency($result['revenue'], $currency)) ?></span></div>
      <div class="flex justify-between text-red-600"><span>Cost of Goods Sold</span><span>-<?= e(format_currency($result['cost_of_goods_sold'], $currency)) ?></span></div>
      <div class="flex justify-between font-semibold border-t pt-2"><span>Gross Profit</span><span><?= e(format_currency($result['gross_profit'], $currency)) ?></span></div>
      <div class="flex justify-between text-red-600"><span>Operating Expenses</span><span>-<?= e(format_currency($result['expenses'], $currency)) ?></span></div>
      <div class="flex justify-between font-bold text-base border-t-2 pt-2"><span>Net Profit</span><span><?= e(format_currency($result['net_profit'], $currency)) ?></span></div>
    </div>
  <?php else: ?>
    <?php if (!empty($result['summary'])): ?>
      <div class="flex flex-wrap gap-4 mb-4">
        <?php foreach ($result['summary'] as $key => $val): ?>
          <?php if ($key === 'by_category' || is_array($val)) continue; ?>
          <div class="bg-white border rounded-lg px-4 py-2">
            <div class="text-xs text-gray-500"><?= e(ucwords(str_replace('_', ' ', $key))) ?></div>
            <div class="font-semibold"><?= in_array($key, ['subtotal', 'discount', 'tax', 'total', 'paid', 'total_cost_value', 'total_retail_value'], true) ? e(format_currency($val, $currency)) : e((string) $val) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="bg-white border rounded-xl overflow-hidden">
      <div class="overflow-x-auto">
      <table class="data-table">
        <thead><tr><?php foreach ($config['columns'] as $col): ?><th><?= e($col[1]) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($result['rows'] as $row): ?>
            <tr>
              <?php foreach ($config['columns'] as $col): ?>
                <td><?= report_format($row[$col[0]] ?? null, $col[2] ?? null, $currency) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($result['rows'])): ?>
            <tr><td colspan="<?= count($config['columns']) ?>" class="text-center text-gray-400 py-8">No data for the selected filters.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
