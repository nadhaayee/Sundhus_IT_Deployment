<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/SaleService.php';

$user = Auth::requireRole(['admin', 'manager', 'sales']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        $result = SaleService::create($_POST, $user['id']);
        redirect('/pages/sale_view.php?id=' . $result['id']);
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
}

$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';
$defaultTax = $settings['tax_percentage'] ?? 0;

$pageTitle = 'New Sale';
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
      <label class="block text-sm font-medium mb-1">Payment Method</label>
      <select name="payment_method" class="w-full px-3 py-2 border rounded-lg">
        <option value="cash">Cash</option>
        <option value="card">Card</option>
        <option value="bank_transfer">Bank Transfer</option>
        <option value="credit">Credit</option>
      </select>
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Payment Status</label>
      <select name="payment_status" id="payment_status" class="w-full px-3 py-2 border rounded-lg">
        <option value="paid">Paid in Full</option>
        <option value="partial">Partially Paid</option>
        <option value="unpaid">Unpaid (Credit)</option>
      </select>
    </div>
    <div id="paid-amount-wrap" class="hidden">
      <label class="block text-sm font-medium mb-1">Amount Paid Now</label>
      <input type="number" step="0.01" name="paid_amount" id="paid_amount" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Warranty Note</label>
      <input type="text" name="warranty_note" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div class="sm:col-span-2">
      <label class="block text-sm font-medium mb-1">Notes</label>
      <textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg"></textarea>
    </div>
  </div>

  <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium">Create Sale</button>
</form>

<script>
(function () {
  var select = document.getElementById('payment_status');
  var wrap = document.getElementById('paid-amount-wrap');
  var input = document.getElementById('paid_amount');
  function sync() {
    var isPartial = select.value === 'partial';
    wrap.classList.toggle('hidden', !isPartial);
    input.disabled = !isPartial;
  }
  select.addEventListener('change', sync);
  sync();
})();
</script>

<?php $extraScripts = ['/assets/js/picker.js', '/assets/js/cart.js']; require __DIR__ . '/../includes/layout_bottom.php'; ?>
