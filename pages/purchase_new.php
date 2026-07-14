<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/PurchaseService.php';

$user = Auth::requireRole(['admin', 'manager', 'sales']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        $result = PurchaseService::create($_POST, $user['id']);
        redirect(url('/pages/purchase_view.php') . '?id=' . $result['id']);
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

<a href="<?= url('/pages/purchases.php') ?>" class="text-sm text-red-700 hover:underline mb-3 inline-block">&larr; Back to Purchases</a>

<form method="post" class="max-w-3xl">
  <?= csrf_field() ?>

  <div class="bg-white border rounded-xl p-6">
    <?php $docTitle = 'PURCHASE'; require __DIR__ . '/../includes/doc_header.php'; ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6 text-sm">
      <div>
        <div class="text-xs text-gray-400 uppercase mb-1">Supplier</div>
        <?php include __DIR__ . '/../includes/picker_supplier.php'; ?>
        <div class="mt-3">
          <label class="block text-sm font-medium mb-1">Supplier Invoice No.</label>
          <input type="text" name="supplier_invoice_no" class="w-full px-3 py-2 border rounded-lg">
        </div>
      </div>
      <div class="sm:text-right space-y-2">
        <div class="text-gray-500">Recorded by: <?= e($user['name']) ?></div>
        <div class="sm:flex sm:flex-col sm:items-end">
          <label class="block text-xs text-gray-500 mb-1">Payment Status</label>
          <select name="payment_status" id="payment_status" class="px-3 py-2 border rounded-lg text-sm w-full sm:w-48">
            <option value="unpaid" selected>Unpaid</option>
            <option value="partial">Partially Paid</option>
            <option value="paid">Paid in Full</option>
          </select>
        </div>
        <div id="paid-amount-wrap" class="hidden sm:flex sm:flex-col sm:items-end">
          <label class="block text-xs text-gray-500 mb-1">Amount Paid Now</label>
          <input type="number" step="0.01" name="paid_amount" id="paid_amount" class="px-3 py-2 border rounded-lg text-sm w-full sm:w-48">
        </div>
      </div>
    </div>

    <?php $unitField = 'unit_cost'; $hasDiscount = false; $productPickerQuickAdd = true; include __DIR__ . '/../includes/cart_table.php'; ?>

    <div class="mt-6 text-sm">
      <label class="block text-sm font-medium mb-1">Notes</label>
      <textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg"></textarea>
    </div>
  </div>

  <div class="mt-4 flex items-center gap-3">
    <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium">Create Purchase</button>
    <a href="<?= url('/pages/purchases.php') ?>" class="px-6 py-2.5 border rounded-lg font-medium hover:bg-gray-50">Cancel</a>
  </div>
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
