<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/CustomerService.php';

Auth::require();
$id = (int) ($_GET['id'] ?? 0);
$customer = CustomerService::get($id);
if (!$customer) {
    flash('error', 'Customer not found.');
    redirect(url('/pages/customers.php'));
}
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'Customer — ' . $customer['name'];
require __DIR__ . '/../includes/layout_top.php';
?>

<a href="<?= url('/pages/customers.php') ?>" class="text-sm text-red-700 hover:underline">&larr; Back to Customers</a>

<div class="bg-white border rounded-xl p-4 mt-3 mb-4">
  <div class="text-lg font-semibold"><?= e($customer['name']) ?></div>
  <div class="text-sm text-gray-500"><?= e($customer['phone'] ?: '-') ?> · <?= e($customer['email'] ?: '-') ?></div>
  <?php if ($customer['company_name']): ?><div class="text-sm text-gray-500"><?= e($customer['company_name']) ?></div><?php endif; ?>
  <?php if ($customer['address']): ?><div class="text-sm text-gray-500 mt-1"><?= e($customer['address']) ?></div><?php endif; ?>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="px-4 py-3 border-b font-medium">Purchase History</div>
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead><tr><th>Invoice</th><th>Date</th><th>Status</th><th>Total</th></tr></thead>
    <tbody>
      <?php foreach ($customer['purchase_history'] as $s): ?>
        <?php $pillClass = ['paid' => 'pill-green', 'partial' => 'pill-amber', 'unpaid' => 'pill-red'][$s['payment_status']] ?? 'pill-gray'; ?>
        <tr>
          <td><a class="text-red-700 hover:underline" href="<?= url('/pages/sale_view.php') ?>?id=<?= (int) $s['id'] ?>"><?= e($s['invoice_no']) ?></a></td>
          <td><?= e(format_datetime($s['sale_date'])) ?></td>
          <td><span class="pill <?= $pillClass ?>"><?= e($s['payment_status']) ?></span></td>
          <td><?= e(format_currency($s['total'], $currency)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($customer['purchase_history'])): ?>
        <tr><td colspan="4" class="text-center text-gray-400 py-8">No previous purchases.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
