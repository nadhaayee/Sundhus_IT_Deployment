<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/QuotationService.php';

$user = Auth::requireRole(['admin', 'manager', 'sales']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        $result = QuotationService::create($_POST, $user['id']);
        redirect(url('/pages/quotation_view.php') . '?id=' . $result['id']);
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
}

$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';
$defaultTax = $settings['tax_percentage'] ?? 0;
$defaultValidUntil = date('Y-m-d', strtotime('+14 days'));

$pageTitle = 'New Quotation';
require __DIR__ . '/../includes/layout_top.php';
require __DIR__ . '/../includes/scanner_modal.php';
?>

<a href="<?= url('/pages/quotations.php') ?>" class="text-sm text-red-700 hover:underline mb-3 inline-block">&larr; Back to Quotations</a>

<form method="post" class="max-w-3xl">
  <?= csrf_field() ?>

  <div class="bg-white border rounded-xl p-6">
    <?php $docTitle = 'QUOTATION'; require __DIR__ . '/../includes/doc_header.php'; ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6 text-sm">
      <div>
        <div class="text-xs text-gray-400 uppercase mb-1">Prepared For</div>
        <?php include __DIR__ . '/../includes/picker_customer.php'; ?>
      </div>
      <div class="sm:text-right space-y-2">
        <div class="text-gray-500">Prepared by: <?= e($user['name']) ?></div>
        <div class="sm:flex sm:flex-col sm:items-end">
          <label class="block text-xs text-gray-500 mb-1">Valid Until</label>
          <input type="date" name="valid_until" value="<?= e($defaultValidUntil) ?>" class="px-3 py-2 border rounded-lg text-sm w-full sm:w-48">
        </div>
      </div>
    </div>

    <?php $unitField = 'unit_price'; $hasDiscount = true; include __DIR__ . '/../includes/cart_table.php'; ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-6 text-sm">
      <div>
        <label class="block text-sm font-medium mb-1">Notes</label>
        <textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg"></textarea>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Terms & Conditions</label>
        <textarea name="terms" rows="2" placeholder="Leave blank to use the default terms from Settings" class="w-full px-3 py-2 border rounded-lg"></textarea>
      </div>
    </div>
  </div>

  <div class="mt-4 flex items-center gap-3">
    <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium">Create Quotation</button>
    <a href="<?= url('/pages/quotations.php') ?>" class="px-6 py-2.5 border rounded-lg font-medium hover:bg-gray-50">Cancel</a>
  </div>
</form>

<?php $extraScripts = ['/assets/js/picker.js', '/assets/js/cart.js']; require __DIR__ . '/../includes/layout_bottom.php'; ?>
