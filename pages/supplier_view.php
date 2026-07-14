<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/SupplierService.php';

Auth::requireRole(['admin', 'manager', 'sales']);
$id = (int) ($_GET['id'] ?? 0);
$supplier = SupplierService::get($id);
if (!$supplier) {
    flash('error', 'Supplier not found.');
    redirect(url('/pages/suppliers.php'));
}
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'Supplier — ' . $supplier['name'];
require __DIR__ . '/../includes/layout_top.php';
?>

<a href="<?= url('/pages/suppliers.php') ?>" class="text-sm text-red-700 hover:underline">&larr; Back to Suppliers</a>

<div class="bg-white border rounded-xl p-4 mt-3 mb-4">
  <div class="text-lg font-semibold"><?= e($supplier['name']) ?></div>
  <div class="text-sm text-gray-500"><?= e($supplier['contact_person'] ?: '-') ?> · <?= e($supplier['phone'] ?: '-') ?></div>
  <?php if ($supplier['address']): ?><div class="text-sm text-gray-500 mt-1"><?= e($supplier['address']) ?></div><?php endif; ?>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="px-4 py-3 border-b font-medium">Purchase History</div>
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead><tr><th>Purchase #</th><th>Date</th><th>Status</th><th>Total</th><th>Paid</th></tr></thead>
    <tbody>
      <?php foreach ($supplier['purchase_history'] as $p): ?>
        <?php $pillClass = ['paid' => 'pill-green', 'partial' => 'pill-amber', 'unpaid' => 'pill-red'][$p['payment_status']] ?? 'pill-gray'; ?>
        <tr>
          <td><a class="text-red-700 hover:underline" href="<?= url('/pages/purchase_view.php') ?>?id=<?= (int) $p['id'] ?>"><?= e($p['purchase_no']) ?></a></td>
          <td><?= e(format_datetime($p['purchase_date'])) ?></td>
          <td><span class="pill <?= $pillClass ?>"><?= e($p['payment_status']) ?></span></td>
          <td><?= e(format_currency($p['total'], $currency)) ?></td>
          <td><?= e(format_currency($p['paid_amount'], $currency)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($supplier['purchase_history'])): ?>
        <tr><td colspan="5" class="text-center text-gray-400 py-8">No previous purchases.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
