<div class="js-picker relative" data-picker="product" data-mode="add" data-search-url="/ajax/search_products.php">
  <div class="flex gap-1">
    <input type="text" id="product-picker-input" data-picker-input placeholder="Search product by name, barcode or serial..." autocomplete="off" class="w-full px-3 py-2 border rounded-lg text-sm">
    <button type="button" data-open-scanner="product-picker-input" class="px-2 py-2 border rounded-lg hover:bg-gray-50" title="Scan barcode"><?= icon('scan', 'w-4 h-4') ?></button>
  </div>
  <div data-picker-results class="hidden absolute left-0 right-0 mt-1 bg-white border rounded-lg shadow-lg z-20 max-h-64 overflow-y-auto"></div>
</div>
