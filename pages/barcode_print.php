<?php

require_once __DIR__ . '/../includes/bootstrap.php';

Auth::requireRole(['admin', 'manager', 'sales']);

$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'Barcode Printing';
require __DIR__ . '/../includes/layout_top.php';
require __DIR__ . '/../includes/scanner_modal.php';
?>

<div class="no-print max-w-3xl space-y-4">
  <div class="bg-white border rounded-xl p-4" id="label-queue" data-currency="<?= e($currency) ?>">
    <label class="block text-sm font-medium mb-2">Find Product (by name, barcode, or serial number)</label>
    <?php include __DIR__ . '/../includes/picker_product.php'; ?>

    <div class="overflow-x-auto mt-3 border rounded-lg">
      <table class="data-table">
        <thead>
          <tr><th>Product</th><th>Barcode</th><th>Price</th><th>Quantity</th><th></th></tr>
        </thead>
        <tbody id="label-rows">
          <tr id="label-empty-row"><td colspan="5" class="text-center text-gray-400 py-6">No products added yet. Search above to add one.</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="bg-white border rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
    <label class="flex items-center gap-2 text-sm">
      <input type="checkbox" id="show-price" checked> Show price on label
    </label>
    <button type="button" id="print-labels-btn" class="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
      <?= icon('printer', 'w-4 h-4') ?> Print Labels
    </button>
  </div>

  <p class="text-xs text-gray-500">Labels print at 50mm &times; 25mm each, several per page — cut apart, or align to pre-cut sticker sheets of the same size.</p>
</div>

<!-- Print-only sticker sheet, built by assets/js/barcode_print.js just before printing. -->
<div id="label-sheet" class="label-sheet"></div>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<?php $extraScripts = ['/assets/js/picker.js', '/assets/js/barcode_print.js']; require __DIR__ . '/../includes/layout_bottom.php'; ?>
