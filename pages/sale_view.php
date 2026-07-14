<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/SaleService.php';

$user = Auth::require();
$id = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    Auth::requireRole(['admin', 'manager', 'sales']);
    try {
        SaleService::recordPayment($id, (float) ($_POST['amount'] ?? 0));
        flash('success', 'Payment recorded.');
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/pages/sale_view.php') . '?id=' . $id);
}

$sale = SaleService::get($id);
if (!$sale) {
    flash('error', 'Sale not found.');
    redirect(url('/pages/sales.php'));
}
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';
$balanceDue = round((float) $sale['total'] - (float) $sale['paid_amount'], 2);

$pageTitle = 'Invoice ' . $sale['invoice_no'];
require __DIR__ . '/../includes/layout_top.php';

$exportTarget = '#invoice-content';
$exportFilename = $sale['invoice_no'];
require __DIR__ . '/../includes/export_toolbar.php';
?>

<a href="<?= url('/pages/sales.php') ?>" class="no-print text-sm text-red-700 hover:underline mb-3 inline-block">&larr; Back to Sales</a>

<?php if ($sale['payment_status'] !== 'paid'): ?>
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

<div id="invoice-content" class="bg-white border rounded-xl p-6 max-w-3xl">
  <div class="flex justify-between items-start mb-6 pb-4 border-b">
    <div>
      <?php if (!empty($settings['logo_path'])): ?><img src="<?= e(url($settings['logo_path'])) ?>" class="h-12 mb-2" crossorigin="anonymous"><?php endif; ?>
      <div class="font-semibold text-lg"><?= e($settings['company_name'] ?? 'Sundhus IT') ?></div>
      <div class="text-sm text-gray-500"><?= e($settings['address'] ?? '') ?></div>
      <div class="text-sm text-gray-500"><?= e($settings['phone'] ?? '') ?> <?= !empty($settings['phone2']) ? '/ ' . e($settings['phone2']) : '' ?></div>
    </div>
    <div class="text-right">
      <div class="text-xl font-bold text-red-700">INVOICE</div>
      <div class="text-sm text-gray-600"><?= e($sale['invoice_no']) ?></div>
      <div class="text-sm text-gray-500"><?= e(format_datetime($sale['sale_date'])) ?></div>
    </div>
  </div>

  <div class="grid grid-cols-2 gap-4 mb-6 text-sm">
    <div>
      <div class="text-xs text-gray-400 uppercase mb-1">Bill To</div>
      <div class="font-medium"><?= e($sale['customer_name'] ?? 'Walk-in Customer') ?></div>
      <?php if (!empty($sale['customer_phone'])): ?><div class="text-gray-500"><?= e($sale['customer_phone']) ?></div><?php endif; ?>
      <?php if (!empty($sale['customer_address'])): ?><div class="text-gray-500"><?= e($sale['customer_address']) ?></div><?php endif; ?>
    </div>
    <div class="text-right">
      <div class="text-gray-500">Salesperson: <?= e($sale['salesperson_name'] ?: '-') ?></div>
      <div class="text-gray-500">Payment Method: <?= e(ucwords(str_replace('_', ' ', $sale['payment_method']))) ?></div>
      <?php $pillClass = ['paid' => 'pill-green', 'partial' => 'pill-amber', 'unpaid' => 'pill-red'][$sale['payment_status']] ?? 'pill-gray'; ?>
      <div class="mt-1"><span class="pill <?= $pillClass ?>"><?= e($sale['payment_status']) ?></span></div>
    </div>
  </div>

  <table class="data-table mb-4">
    <thead><tr><th>#</th><th>Product</th><th>Qty</th><th>Unit Price</th><th class="text-right">Total</th></tr></thead>
    <tbody>
      <?php foreach ($sale['items'] as $i => $item): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= e($item['product_name']) ?></td>
          <td><?= (int) $item['quantity'] ?></td>
          <td><?= e(format_currency($item['unit_price'], $currency)) ?></td>
          <td class="text-right"><?= e(format_currency($item['line_total'], $currency)) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="flex justify-end mb-4">
    <div class="w-64 text-sm space-y-1">
      <div class="flex justify-between"><span>Subtotal</span><span><?= e(format_currency($sale['subtotal'], $currency)) ?></span></div>
      <div class="flex justify-between"><span>Discount</span><span>-<?= e(format_currency($sale['discount_amount'], $currency)) ?></span></div>
      <div class="flex justify-between"><span>Tax</span><span>+<?= e(format_currency($sale['tax_amount'], $currency)) ?></span></div>
      <div class="flex justify-between font-semibold text-base border-t pt-1"><span>Total</span><span><?= e(format_currency($sale['total'], $currency)) ?></span></div>
      <div class="flex justify-between"><span>Paid</span><span><?= e(format_currency($sale['paid_amount'], $currency)) ?></span></div>
      <?php if ($balanceDue > 0): ?>
        <div class="flex justify-between text-red-600 font-semibold"><span>Balance Due</span><span><?= e(format_currency($balanceDue, $currency)) ?></span></div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($sale['warranty_note'])): ?>
    <div class="mb-3 text-sm"><span class="font-medium">Warranty:</span> <?= e($sale['warranty_note']) ?></div>
  <?php endif; ?>
  <?php if (!empty($sale['notes'])): ?>
    <div class="mb-3 text-sm"><span class="font-medium">Notes:</span> <?= e($sale['notes']) ?></div>
  <?php endif; ?>
  <?php if (!empty($settings['invoice_footer'])): ?>
    <div class="text-xs text-gray-400 border-t pt-3 mt-4"><?= nl2br(e($settings['invoice_footer'])) ?></div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
