<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/SaleService.php';

Auth::require();

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'payment_status' => $_GET['payment_status'] ?? '',
];
$sales = SaleService::list($filters);
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'Sales';
require __DIR__ . '/../includes/layout_top.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
  <form method="get" class="flex items-end gap-2">
    <div>
      <label class="block text-xs text-gray-500 mb-1">Search</label>
      <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Invoice # or customer..." class="px-3 py-2 border rounded-lg text-sm w-56">
    </div>
    <div>
      <label class="block text-xs text-gray-500 mb-1">Payment Status</label>
      <select name="payment_status" class="px-3 py-2 border rounded-lg text-sm">
        <option value="">All</option>
        <?php foreach (['paid', 'partial', 'unpaid'] as $status): ?>
          <option value="<?= $status ?>" <?= $filters['payment_status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50">Filter</button>
  </form>
  <a href="<?= url('/pages/sale_new.php') ?>" class="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
    <?= icon('plus', 'w-4 h-4') ?> New Sale
  </a>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead><tr><th>Invoice #</th><th>Customer</th><th>Salesperson</th><th>Date</th><th>Status</th><th>Total</th></tr></thead>
    <tbody>
      <?php foreach ($sales as $s): ?>
        <?php $pillClass = ['paid' => 'pill-green', 'partial' => 'pill-amber', 'unpaid' => 'pill-red'][$s['payment_status']] ?? 'pill-gray'; ?>
        <tr class="cursor-pointer" onclick="window.location='<?= e(url('/pages/sale_view.php')) ?>?id=<?= (int) $s['id'] ?>'">
          <td><a class="text-red-700 hover:underline" href="<?= url('/pages/sale_view.php') ?>?id=<?= (int) $s['id'] ?>"><?= e($s['invoice_no']) ?></a></td>
          <td><?= e($s['customer_name']) ?></td>
          <td><?= e($s['salesperson_name'] ?: '-') ?></td>
          <td><?= e(format_datetime($s['sale_date'])) ?></td>
          <td><span class="pill <?= $pillClass ?>"><?= e($s['payment_status']) ?></span></td>
          <td><?= e(format_currency($s['total'], $currency)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($sales)): ?>
        <tr><td colspan="6" class="text-center text-gray-400 py-8">No sales found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
