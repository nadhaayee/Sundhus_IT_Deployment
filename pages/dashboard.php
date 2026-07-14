<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/DashboardService.php';

Auth::require();
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';
$data = DashboardService::summary();

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/layout_top.php';
?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="bg-white border rounded-xl p-4">
    <div class="text-xs text-gray-500 mb-1">Today's Sales</div>
    <div class="text-xl font-semibold"><?= e(format_currency($data['today_sales'], $currency)) ?></div>
    <div class="text-xs text-gray-400 mt-1"><?= (int) $data['today_count'] ?> invoice(s)</div>
  </div>
  <div class="bg-white border rounded-xl p-4">
    <div class="text-xs text-gray-500 mb-1">Monthly Revenue</div>
    <div class="text-xl font-semibold"><?= e(format_currency($data['month_revenue'], $currency)) ?></div>
  </div>
  <div class="bg-white border rounded-xl p-4">
    <div class="text-xs text-gray-500 mb-1">Monthly Expenses</div>
    <div class="text-xl font-semibold"><?= e(format_currency($data['month_expenses'], $currency)) ?></div>
  </div>
  <div class="bg-white border rounded-xl p-4">
    <div class="text-xs text-gray-500 mb-1">Stock Value (Cost)</div>
    <div class="text-xl font-semibold"><?= e(format_currency($data['stock_value_cost'], $currency)) ?></div>
  </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
  <div class="bg-white border rounded-xl p-4">
    <div class="text-xs text-gray-500 mb-1">Total Receivable</div>
    <div class="text-xl font-semibold text-green-700"><?= e(format_currency($data['total_receivable'], $currency)) ?></div>
    <div class="text-xs text-gray-400 mt-1">Owed to you by customers (unpaid/partial invoices)</div>
  </div>
  <div class="bg-white border rounded-xl p-4">
    <div class="text-xs text-gray-500 mb-1">Total Payable</div>
    <div class="text-xl font-semibold text-red-700"><?= e(format_currency($data['total_payable'], $currency)) ?></div>
    <div class="text-xs text-gray-400 mt-1">Owed by you to suppliers (unpaid/partial purchases)</div>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
  <div class="lg:col-span-2 bg-white border rounded-xl p-4">
    <div class="font-medium mb-3">Revenue Trend (last 14 days)</div>
    <canvas id="revenue-trend-chart" height="220"></canvas>
  </div>
  <div class="bg-white border rounded-xl p-4">
    <div class="font-medium mb-3">Low Stock (<?= (int) $data['low_stock_count'] ?>)</div>
    <?php if (empty($data['low_stock_products'])): ?>
      <div class="text-sm text-gray-500">All products are sufficiently stocked.</div>
    <?php else: ?>
      <ul class="space-y-2 text-sm">
        <?php foreach ($data['low_stock_products'] as $p): ?>
          <li class="flex justify-between">
            <span><?= e($p['name']) ?></span>
            <span class="text-red-600 font-semibold"><?= (int) $p['stock_qty'] ?>/<?= (int) $p['min_stock_qty'] ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
  <div class="lg:col-span-2 bg-white border rounded-xl p-4">
    <div class="font-medium mb-3">Recent Transactions</div>
    <div class="overflow-x-auto">
    <table class="data-table">
      <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th>Status</th><th>Total</th></tr></thead>
      <tbody>
        <?php foreach ($data['recent_sales'] as $s): ?>
          <?php $pillClass = ['paid' => 'pill-green', 'partial' => 'pill-amber', 'unpaid' => 'pill-red'][$s['payment_status']] ?? 'pill-gray'; ?>
          <tr>
            <td><a class="text-red-700 hover:underline" href="<?= url('/pages/sale_view.php') ?>?id=<?= (int) $s['id'] ?>"><?= e($s['invoice_no']) ?></a></td>
            <td><?= e($s['customer_name']) ?></td>
            <td><?= e(format_datetime($s['sale_date'])) ?></td>
            <td><span class="pill <?= $pillClass ?>"><?= e($s['payment_status']) ?></span></td>
            <td><?= e(format_currency($s['total'], $currency)) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($data['recent_sales'])): ?>
          <tr><td colspan="5" class="text-center text-gray-400 py-6">No sales yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <div class="bg-white border rounded-xl p-4">
    <div class="font-medium mb-3">Top Products (30d)</div>
    <?php if (empty($data['top_products'])): ?>
      <div class="text-sm text-gray-500">No sales in the last 30 days.</div>
    <?php else: ?>
      <ul class="space-y-2 text-sm">
        <?php foreach ($data['top_products'] as $p): ?>
          <li class="flex justify-between">
            <span><?= e($p['product_name']) ?></span>
            <span class="text-gray-500"><?= (int) $p['qty_sold'] ?> sold</span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
(function () {
  var labels = <?= json_encode(array_map(fn($r) => date('M j', strtotime($r['day'])), $data['revenue_trend'])) ?>;
  var values = <?= json_encode(array_map(fn($r) => (float) $r['revenue'], $data['revenue_trend'])) ?>;
  var ctx = document.getElementById('revenue-trend-chart');
  new Chart(ctx, {
    type: 'line',
    data: { labels: labels, datasets: [{ label: 'Revenue', data: values, borderColor: '#dc2626', backgroundColor: 'rgba(220,38,38,0.1)', fill: true, tension: 0.3 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
  });
})();
</script>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
