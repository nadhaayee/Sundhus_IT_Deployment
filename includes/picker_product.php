<div class="js-picker relative" data-picker="product" data-mode="add" data-search-url="<?= e(url('/ajax/search_products.php')) ?>">
  <div class="flex gap-1">
    <input type="text" id="product-picker-input" data-picker-input placeholder="Search product by name, barcode or serial..." autocomplete="off" class="w-full px-3 py-2 border rounded-lg text-sm">
    <button type="button" data-open-scanner="product-picker-input" class="px-2 py-2 border rounded-lg hover:bg-gray-50" title="Scan barcode"><?= icon('scan', 'w-4 h-4') ?></button>
    <?php if (!empty($productPickerQuickAdd)): ?>
    <button type="button" data-picker-quickadd-toggle class="px-2 py-2 border rounded-lg hover:bg-gray-50" title="Add new product"><?= icon('plus', 'w-4 h-4') ?></button>
    <?php endif; ?>
  </div>
  <div data-picker-results class="hidden absolute left-0 right-0 mt-1 bg-white border rounded-lg shadow-lg z-20 max-h-64 overflow-y-auto"></div>
  <?php if (!empty($productPickerQuickAdd)): ?>
  <div data-picker-quickadd-form data-action="<?= e(url('/ajax/quick_add_product.php')) ?>" class="hidden mt-2 p-3 border rounded-lg space-y-2 bg-gray-50">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="text" name="name" placeholder="Product name" class="w-full px-2 py-1.5 border rounded text-sm">
    <div class="grid grid-cols-2 gap-2">
      <input type="number" step="0.01" min="0" name="purchase_price" placeholder="Purchase price" class="w-full px-2 py-1.5 border rounded text-sm">
      <input type="number" step="0.01" min="0" name="selling_price" placeholder="Selling price" class="w-full px-2 py-1.5 border rounded text-sm">
    </div>
    <p class="text-xs text-gray-500">Barcode is auto-generated. Add category, brand, and other details later from Products &amp; Inventory.</p>
    <button type="button" data-picker-quickadd-submit class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded text-sm">Add Product</button>
  </div>
  <?php endif; ?>
</div>
