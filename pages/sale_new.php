<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/SaleService.php';

$user = Auth::requireRole(['admin', 'manager', 'sales']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        $result = SaleService::create($_POST, $user['id']);
        redirect(url('/pages/sale_view.php') . '?id=' . $result['id']);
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

<a href="<?= url('/pages/sales.php') ?>" class="text-sm text-red-700 hover:underline mb-3 inline-block">&larr; Back to Sales</a>

<form id="sale-form" method="post" class="max-w-3xl">
  <?= csrf_field() ?>

  <div class="bg-white border rounded-xl p-6">
    <?php $docTitle = 'INVOICE'; require __DIR__ . '/../includes/doc_header.php'; ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6 text-sm">
      <div>
        <div class="text-xs text-gray-400 uppercase mb-1">Bill To <span class="text-red-600">*</span></div>
        <?php $customerPickerPlaceholder = 'Search customer by name or phone...'; include __DIR__ . '/../includes/picker_customer.php'; ?>
        <p class="text-xs text-gray-500 mt-1">A customer is required. If they're not in the system yet, use the <span class="inline-flex align-text-bottom"><?= icon('user-plus', 'w-3.5 h-3.5') ?></span> icon to add them.</p>
      </div>
      <div class="sm:text-right space-y-2">
        <div class="text-gray-500">Salesperson: <?= e($user['name']) ?></div>
        <div class="sm:flex sm:flex-col sm:items-end">
          <label class="block text-xs text-gray-500 mb-1">Payment Method</label>
          <select name="payment_method" class="px-3 py-2 border rounded-lg text-sm w-full sm:w-48">
            <option value="cash">Cash</option>
            <option value="card">Card</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="credit">Credit</option>
          </select>
        </div>
        <div class="sm:flex sm:flex-col sm:items-end">
          <label class="block text-xs text-gray-500 mb-1">Payment Status</label>
          <select name="payment_status" id="payment_status" class="px-3 py-2 border rounded-lg text-sm w-full sm:w-48">
            <option value="paid">Paid in Full</option>
            <option value="partial">Partially Paid</option>
            <option value="unpaid">Unpaid (Credit)</option>
          </select>
        </div>
        <div id="paid-amount-wrap" class="hidden sm:flex sm:flex-col sm:items-end">
          <label class="block text-xs text-gray-500 mb-1">Amount Paid Now</label>
          <input type="number" step="0.01" name="paid_amount" id="paid_amount" class="px-3 py-2 border rounded-lg text-sm w-full sm:w-48">
        </div>
      </div>
    </div>

    <?php $unitField = 'unit_price'; $hasDiscount = true; $showCost = true; $showStock = true; include __DIR__ . '/../includes/cart_table.php'; ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-6 text-sm">
      <div>
        <label class="block text-sm font-medium mb-1">Warranty Note</label>
        <input type="text" name="warranty_note" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Notes</label>
        <textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg"></textarea>
      </div>
    </div>
  </div>

  <div class="mt-4 flex items-center gap-3">
    <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium">Create Sale</button>
    <a href="<?= url('/pages/sales.php') ?>" class="px-6 py-2.5 border rounded-lg font-medium hover:bg-gray-50">Cancel</a>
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

  document.getElementById('sale-form').addEventListener('submit', function (e) {
    var customerId = document.querySelector('[name="customer_id"]').value;
    if (!customerId) {
      e.preventDefault();
      alert('Please select a customer, or add a new one using the customer picker’s + icon.');
    }
  });
})();
</script>

<?php $extraScripts = ['/assets/js/picker.js', '/assets/js/cart.js']; require __DIR__ . '/../includes/layout_bottom.php'; ?>
