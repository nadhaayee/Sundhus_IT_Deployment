<?php
// Included by products.php inside each modal. Expects $p (null = create, array = edit),
// $categories, $brands, $suppliers already in scope.
$isEdit = $p !== null;
?>
<form method="post" enctype="multipart/form-data" class="space-y-4">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><?php endif; ?>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    <div class="sm:col-span-2">
      <label class="block text-sm font-medium mb-1">Name *</label>
      <input type="text" name="name" required value="<?= e($p['name'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div data-quickadd-group>
      <label class="block text-sm font-medium mb-1">Category</label>
      <div class="flex gap-1">
        <select name="category_id" data-quickadd-select class="w-full px-3 py-2 border rounded-lg">
          <option value="">None</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) ($p['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="button" data-quickadd-toggle class="px-2 py-2 border rounded-lg hover:bg-gray-50" title="Add new category"><?= icon('plus', 'w-4 h-4') ?></button>
      </div>
      <div data-quickadd-panel data-quickadd-url="<?= e(url('/ajax/quick_add_category.php')) ?>" class="hidden mt-2 flex gap-1">
        <input type="hidden" data-quickadd-csrf value="<?= e(csrf_token()) ?>">
        <input type="text" data-quickadd-name placeholder="New category name" class="w-full px-2 py-1.5 border rounded text-sm">
        <button type="button" data-quickadd-submit class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded text-sm">Add</button>
      </div>
    </div>
    <div data-quickadd-group>
      <label class="block text-sm font-medium mb-1">Brand</label>
      <div class="flex gap-1">
        <select name="brand_id" data-quickadd-select class="w-full px-3 py-2 border rounded-lg">
          <option value="">None</option>
          <?php foreach ($brands as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= (int) ($p['brand_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="button" data-quickadd-toggle class="px-2 py-2 border rounded-lg hover:bg-gray-50" title="Add new brand"><?= icon('plus', 'w-4 h-4') ?></button>
      </div>
      <div data-quickadd-panel data-quickadd-url="<?= e(url('/ajax/quick_add_brand.php')) ?>" class="hidden mt-2 flex gap-1">
        <input type="hidden" data-quickadd-csrf value="<?= e(csrf_token()) ?>">
        <input type="text" data-quickadd-name placeholder="New brand name" class="w-full px-2 py-1.5 border rounded text-sm">
        <button type="button" data-quickadd-submit class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded text-sm">Add</button>
      </div>
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Model</label>
      <input type="text" name="model" value="<?= e($p['model'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Processor</label>
      <input type="text" name="processor" value="<?= e($p['processor'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">RAM</label>
      <input type="text" name="ram" value="<?= e($p['ram'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Storage</label>
      <input type="text" name="storage" value="<?= e($p['storage'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Graphics</label>
      <input type="text" name="graphics" value="<?= e($p['graphics'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Serial Number</label>
      <input type="text" name="serial_number" value="<?= e($p['serial_number'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">IMEI / Service Tag</label>
      <input type="text" name="imei" value="<?= e($p['imei'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Barcode</label>
      <input type="text" name="barcode" value="<?= e($p['barcode'] ?? '') ?>" placeholder="Leave blank to generate from the Serial Number above" class="w-full px-3 py-2 border rounded-lg font-mono text-sm">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Supplier</label>
      <select name="supplier_id" class="w-full px-3 py-2 border rounded-lg">
        <option value="">None</option>
        <?php foreach ($suppliers as $s): ?>
          <option value="<?= (int) $s['id'] ?>" <?= (int) ($p['supplier_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Purchase Price</label>
      <input type="number" step="0.01" name="purchase_price" value="<?= e($p['purchase_price'] ?? '0') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Selling Price *</label>
      <input type="number" step="0.01" required name="selling_price" value="<?= e($p['selling_price'] ?? '0') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Warranty (months)</label>
      <input type="number" name="warranty_months" value="<?= e($p['warranty_months'] ?? '0') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <?php if (!$isEdit): ?>
    <div>
      <label class="block text-sm font-medium mb-1">Opening Stock Qty</label>
      <input type="number" name="stock_qty" value="0" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <?php endif; ?>
    <div>
      <label class="block text-sm font-medium mb-1">Minimum Stock Level</label>
      <input type="number" name="min_stock_qty" value="<?= e($p['min_stock_qty'] ?? '2') ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div class="sm:col-span-2">
      <label class="block text-sm font-medium mb-1">Product Image <?= $isEdit ? '(leave blank to keep current)' : '' ?></label>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="w-full text-sm">
    </div>
    <div class="sm:col-span-2">
      <label class="block text-sm font-medium mb-1">Description</label>
      <textarea name="description" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e($p['description'] ?? '') ?></textarea>
    </div>
  </div>

  <button type="submit" class="w-full py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg"><?= $isEdit ? 'Save Changes' : 'Add Product' ?></button>
</form>
