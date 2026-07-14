<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/QuotationService.php';

$user = Auth::require();
$id = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    Auth::requireRole(['admin', 'manager', 'sales']);
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'update-status') {
            QuotationService::updateStatus($id, $_POST['status'] ?? '');
            flash('success', 'Quotation status updated.');
            redirect(url('/pages/quotation_view.php') . '?id=' . $id);
        } elseif ($action === 'convert') {
            // The quotation view only ever converts as a fully-paid invoice, matching the
            // original UI behaviour (the API itself supports other payment states on convert).
            $result = QuotationService::convert($id, ['payment_status' => 'paid'], $user['id']);
            redirect(url('/pages/sale_view.php') . '?id=' . $result['id']);
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        redirect(url('/pages/quotation_view.php') . '?id=' . $id);
    }
}

$quotation = QuotationService::get($id);
if (!$quotation) {
    flash('error', 'Quotation not found.');
    redirect(url('/pages/quotations.php'));
}
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';
$terms = $quotation['terms'] ?: ($settings['quotation_terms'] ?? '');
$statusPill = [
    'draft' => 'pill-gray', 'sent' => 'pill-blue', 'approved' => 'pill-green',
    'rejected' => 'pill-red', 'expired' => 'pill-amber', 'converted' => 'pill-purple',
];

$pageTitle = 'Quotation ' . $quotation['quotation_no'];
require __DIR__ . '/../includes/layout_top.php';

$exportTarget = '#quotation-content';
$exportFilename = $quotation['quotation_no'];
require __DIR__ . '/../includes/export_toolbar.php';
?>

<a href="<?= url('/pages/quotations.php') ?>" class="no-print text-sm text-red-700 hover:underline mb-3 inline-block">&larr; Back to Quotations</a>

<?php if ($quotation['status'] !== 'converted'): ?>
  <div class="no-print mb-4 flex flex-wrap items-center gap-3">
    <form method="post" class="flex items-center gap-2">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update-status">
      <label class="text-sm text-gray-500">Status</label>
      <select name="status" onchange="this.form.submit()" class="px-3 py-2 border rounded-lg text-sm">
        <?php foreach (['draft', 'sent', 'approved', 'rejected', 'expired'] as $s): ?>
          <option value="<?= $s ?>" <?= $quotation['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <form method="post" onsubmit="return confirm('Convert this quotation into a sales invoice? Stock will be deducted.');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="convert">
      <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm">Convert to Invoice</button>
    </form>
  </div>
<?php endif; ?>

<div id="quotation-content" class="bg-white border rounded-xl p-6 max-w-3xl">
  <div class="flex justify-between items-start mb-6 pb-4 border-b">
    <div>
      <?php if (!empty($settings['logo_path'])): ?><img src="<?= e(url($settings['logo_path'])) ?>" class="h-12 mb-2" crossorigin="anonymous"><?php endif; ?>
      <div class="font-semibold text-lg"><?= e($settings['company_name'] ?? 'Sundhus IT') ?></div>
      <div class="text-sm text-gray-500"><?= e($settings['address'] ?? '') ?></div>
      <div class="text-sm text-gray-500"><?= e($settings['phone'] ?? '') ?></div>
    </div>
    <div class="text-right">
      <div class="text-xl font-bold text-red-700">QUOTATION</div>
      <div class="text-sm text-gray-600"><?= e($quotation['quotation_no']) ?></div>
      <div class="text-sm text-gray-500"><?= e(format_datetime($quotation['quote_date'])) ?></div>
    </div>
  </div>

  <div class="grid grid-cols-2 gap-4 mb-6 text-sm">
    <div>
      <div class="text-xs text-gray-400 uppercase mb-1">Prepared For</div>
      <div class="font-medium"><?= e($quotation['customer_name'] ?? 'Walk-in Customer') ?></div>
      <?php if (!empty($quotation['customer_phone'])): ?><div class="text-gray-500"><?= e($quotation['customer_phone']) ?></div><?php endif; ?>
    </div>
    <div class="text-right">
      <div class="text-gray-500">Prepared by: <?= e($quotation['created_by_name'] ?: '-') ?></div>
      <div class="text-gray-500">Valid Until: <?= e(format_date($quotation['valid_until'])) ?></div>
      <div class="mt-1"><span class="pill <?= $statusPill[$quotation['status']] ?? 'pill-gray' ?>"><?= e($quotation['status']) ?></span></div>
    </div>
  </div>

  <table class="data-table mb-4">
    <thead><tr><th>#</th><th>Product</th><th>Qty</th><th>Unit Price</th><th class="text-right">Total</th></tr></thead>
    <tbody>
      <?php foreach ($quotation['items'] as $i => $item): ?>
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
      <div class="flex justify-between"><span>Subtotal</span><span><?= e(format_currency($quotation['subtotal'], $currency)) ?></span></div>
      <div class="flex justify-between"><span>Discount</span><span>-<?= e(format_currency($quotation['discount_amount'], $currency)) ?></span></div>
      <div class="flex justify-between"><span>Tax</span><span>+<?= e(format_currency($quotation['tax_amount'], $currency)) ?></span></div>
      <div class="flex justify-between font-semibold text-base border-t pt-1"><span>Total</span><span><?= e(format_currency($quotation['total'], $currency)) ?></span></div>
    </div>
  </div>

  <?php if (!empty($quotation['notes'])): ?>
    <div class="mb-3 text-sm"><span class="font-medium">Notes:</span> <?= e($quotation['notes']) ?></div>
  <?php endif; ?>
  <?php if (!empty($terms)): ?>
    <div class="text-xs text-gray-400 border-t pt-3 mt-4"><span class="font-medium">Terms & Conditions:</span> <?= nl2br(e($terms)) ?></div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
