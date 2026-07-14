<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/PurchaseService.php';

Auth::requireRole(['admin', 'manager', 'sales']);

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'payment_status' => $_GET['payment_status'] ?? '',
];
$purchases = PurchaseService::list($filters);
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'Purchases';
require __DIR__ . '/../includes/layout_top.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
  <form method="get" class="flex items-end gap-2">
    <div>
      <label class="block text-xs text-gray-500 mb-1">Search</label>
      <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Purchase # or supplier..." class="px-3 py-2 border rounded-lg text-sm w-56">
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
  <a href="<?= url('/pages/purchase_new.php') ?>" class="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
    <?= icon('plus', 'w-4 h-4') ?> New Purchase
  </a>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead><tr><th>Purchase #</th><th>Supplier</th><th>Date</th><th>Status</th><th>Total</th><th>Paid</th></tr></thead>
    <tbody>
      <?php foreach ($purchases as $p): ?>
        <?php $pillClass = ['paid' => 'pill-green', 'partial' => 'pill-amber', 'unpaid' => 'pill-red'][$p['payment_status']] ?? 'pill-gray'; ?>
        <tr class="cursor-pointer" onclick="window.location='<?= e(url('/pages/purchase_view.php')) ?>?id=<?= (int) $p['id'] ?>'">
          <td><a class="text-red-700 hover:underline" href="<?= url('/pages/purchase_view.php') ?>?id=<?= (int) $p['id'] ?>"><?= e($p['purchase_no']) ?></a></td>
          <td><?= e($p['supplier_name'] ?: '-') ?></td>
          <td><?= e(format_datetime($p['purchase_date'])) ?></td>
          <td><span class="pill <?= $pillClass ?>"><?= e($p['payment_status']) ?></span></td>
          <td><?= e(format_currency($p['total'], $currency)) ?></td>
          <td><?= e(format_currency($p['paid_amount'], $currency)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($purchases)): ?>
        <tr><td colspan="6" class="text-center text-gray-400 py-8">No purchases found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
