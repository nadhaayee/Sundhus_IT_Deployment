<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/PurchaseService.php';

Auth::requireRole(['admin', 'manager', 'sales']);
$id = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        PurchaseService::recordPayment($id, (float) ($_POST['amount'] ?? 0));
        flash('success', 'Payment recorded.');
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/pages/purchase_view.php') . '?id=' . $id);
}

$purchase = PurchaseService::get($id);
if (!$purchase) {
    flash('error', 'Purchase not found.');
    redirect(url('/pages/purchases.php'));
}
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';
$balanceDue = round((float) $purchase['total'] - (float) $purchase['paid_amount'], 2);

$pageTitle = 'Purchase ' . $purchase['purchase_no'];
require __DIR__ . '/../includes/layout_top.php';

$exportTarget = '#purchase-content';
$exportFilename = $purchase['purchase_no'];
require __DIR__ . '/../includes/export_toolbar.php';
?>

<a href="<?= url('/pages/purchases.php') ?>" class="no-print text-sm text-red-700 hover:underline mb-3 inline-block">&larr; Back to Purchases</a>

<?php if ($purchase['payment_status'] !== 'paid'): ?>
  <div class="no-print mb-4">
    <button data-modal-open="modal-payment" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">Record Payment</button>
  </div>
  <div id="modal-payment" class="modal-overlay hidden">
    <div class="modal-panel max-w-sm">
      <div class="flex items-center justify-between px-4 py-3 border-b">
        <div class="font-medium">Record Payment</div>
        <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
      </div>
      <form method="post" class="p-4 space-y-3">
        <?= csrf_field() ?>
        <div class="text-sm text-gray-600">Balance due: <strong><?= e(format_currency($balanceDue, $currency)) ?></strong></div>
        <div>
          <label class="block text-sm font-medium mb-1">Amount</label>
          <input type="number" step="0.01" min="0" max="<?= e((string) $balanceDue) ?>" name="amount" required class="w-full px-3 py-2 border rounded-lg">
        </div>
        <button type="submit" class="w-full py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg">Save Payment</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<div id="purchase-content" class="bg-white border rounded-xl p-6 max-w-3xl">
  <div class="flex justify-between items-start mb-6 pb-4 border-b">
    <div>
      <?php if (!empty($settings['logo_path'])): ?><img src="<?= e(url($settings['logo_path'])) ?>" class="h-12 mb-2" crossorigin="anonymous"><?php endif; ?>
      <div class="font-semibold text-lg"><?= e($settings['company_name'] ?? 'Sundhus IT') ?></div>
      <div class="text-sm text-gray-500"><?= e($settings['address'] ?? '') ?></div>
    </div>
    <div class="text-right">
      <div class="text-xl font-bold text-red-700">PURCHASE</div>
      <div class="text-sm text-gray-600"><?= e($purchase['purchase_no']) ?></div>
      <div class="text-sm text-gray-500"><?= e(format_datetime($purchase['purchase_date'])) ?></div>
    </div>
  </div>

  <div class="grid grid-cols-2 gap-4 mb-6 text-sm">
    <div>
      <div class="text-xs text-gray-400 uppercase mb-1">Supplier</div>
      <div class="font-medium"><?= e($purchase['supplier_name'] ?: '-') ?></div>
      <?php if (!empty($purchase['supplier_phone'])): ?><div class="text-gray-500"><?= e($purchase['supplier_phone']) ?></div><?php endif; ?>
      <?php if (!empty($purchase['supplier_invoice_no'])): ?><div class="text-gray-500">Ref: <?= e($purchase['supplier_invoice_no']) ?></div><?php endif; ?>
    </div>
    <div class="text-right">
      <div class="text-gray-500">Recorded by: <?= e($purchase['created_by_name'] ?: '-') ?></div>
      <?php $pillClass = ['paid' => 'pill-green', 'partial' => 'pill-amber', 'unpaid' => 'pill-red'][$purchase['payment_status']] ?? 'pill-gray'; ?>
      <div class="mt-1"><span class="pill <?= $pillClass ?>"><?= e($purchase['payment_status']) ?></span></div>
    </div>
  </div>

  <table class="data-table mb-4">
    <thead><tr><th>#</th><th>Product</th><th>Qty</th><th>Unit Cost</th><th class="text-right">Total</th></tr></thead>
    <tbody>
      <?php foreach ($purchase['items'] as $i => $item): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= e($item['product_name']) ?></td>
          <td><?= (int) $item['quantity'] ?></td>
          <td><?= e(format_currency($item['unit_cost'], $currency)) ?></td>
          <td class="text-right"><?= e(format_currency($item['line_total'], $currency)) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="flex justify-end mb-4">
    <div class="w-64 text-sm space-y-1">
      <div class="flex justify-between"><span>Subtotal</span><span><?= e(format_currency($purchase['subtotal'], $currency)) ?></span></div>
      <div class="flex justify-between"><span>Tax</span><span>+<?= e(format_currency($purchase['tax_amount'], $currency)) ?></span></div>
      <div class="flex justify-between font-semibold text-base border-t pt-1"><span>Total</span><span><?= e(format_currency($purchase['total'], $currency)) ?></span></div>
      <div class="flex justify-between"><span>Paid</span><span><?= e(format_currency($purchase['paid_amount'], $currency)) ?></span></div>
      <?php if ($balanceDue > 0): ?>
        <div class="flex justify-between text-red-600 font-semibold"><span>Balance Due</span><span><?= e(format_currency($balanceDue, $currency)) ?></span></div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($purchase['notes'])): ?>
    <div class="mb-3 text-sm"><span class="font-medium">Notes:</span> <?= e($purchase['notes']) ?></div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
