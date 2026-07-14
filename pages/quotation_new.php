<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/QuotationService.php';

$user = Auth::requireRole(['admin', 'manager', 'sales']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        $result = QuotationService::create($_POST, $user['id']);
        redirect('/pages/quotation_view.php?id=' . $result['id']);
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

<form method="post" class="space-y-4 max-w-4xl">
  <?= csrf_field() ?>

  <div class="bg-white border rounded-xl p-4">
    <label class="block text-sm font-medium mb-2">Customer</label>
    <?php include __DIR__ . '/../includes/picker_customer.php'; ?>
  </div>

  <div class="bg-white border rounded-xl p-4">
    <label class="block text-sm font-medium mb-2">Products</label>
    <?php $unitField = 'unit_price'; $hasDiscount = true; include __DIR__ . '/../includes/cart_table.php'; ?>
  </div>

  <div class="bg-white border rounded-xl p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
      <label class="block text-sm font-medium mb-1">Valid Until</label>
      <input type="date" name="valid_until" value="<?= e($defaultValidUntil) ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div class="sm:col-span-2">
      <label class="block text-sm font-medium mb-1">Notes</label>
      <textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg"></textarea>
    </div>
    <div class="sm:col-span-2">
      <label class="block text-sm font-medium mb-1">Terms & Conditions</label>
      <textarea name="terms" rows="3" placeholder="Leave blank to use the default terms from Settings" class="w-full px-3 py-2 border rounded-lg"></textarea>
    </div>
  </div>

  <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium">Create Quotation</button>
</form>

<?php $extraScripts = ['/assets/js/picker.js', '/assets/js/cart.js']; require __DIR__ . '/../includes/layout_bottom.php'; ?>
