<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/PurchaseService.php';

$user = Auth::requireRole(['admin', 'manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        $result = PurchaseService::create($_POST, $user['id']);
        redirect('/pages/purchase_view.php?id=' . $result['id']);
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
}

$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'New Purchase';
require __DIR__ . '/../includes/layout_top.php';
require __DIR__ . '/../includes/scanner_modal.php';
?>

<form method="post" class="space-y-4 max-w-4xl">
  <?= csrf_field() ?>

  <div class="bg-white border rounded-xl p-4">
    <label class="block text-sm font-medium mb-2">Supplier</label>
    <?php include __DIR__ . '/../includes/picker_supplier.php'; ?>
    <div class="mt-3">
      <label class="block text-sm font-medium mb-1">Supplier Invoice No.</label>
      <input type="text" name="supplier_invoice_no" class="w-full px-3 py-2 border rounded-lg sm:max-w-xs">
    </div>
  </div>

  <div class="bg-white border rounded-xl p-4">
    <label class="block text-sm font-medium mb-2">Products</label>
    <?php $unitField = 'unit_cost'; $hasDiscount = false; include __DIR__ . '/../includes/cart_table.php'; ?>
  </div>

  <div class="bg-white border rounded-xl p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
      <label class="block text-sm font-medium mb-1">Payment Status</label>
      <select name="payment_status" id="payment_status" class="w-full px-3 py-2 border rounded-lg">
        <option value="unpaid" selected>Unpaid</option>
        <option value="partial">Partially Paid</option>
        <option value="paid">Paid in Full</option>
      </select>
    </div>
    <div id="paid-amount-wrap" class="hidden">
      <label class="block text-sm font-medium mb-1">Amount Paid Now</label>
      <input type="number" step="0.01" name="paid_amount" id="paid_amount" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div class="sm:col-span-2">
      <label class="block text-sm font-medium mb-1">Notes</label>
      <textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg"></textarea>
    </div>
  </div>

  <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium">Create Purchase</button>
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
