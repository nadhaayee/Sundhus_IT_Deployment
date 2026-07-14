<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/ProductService.php';
require_once __DIR__ . '/../services/CatalogService.php';
require_once __DIR__ . '/../services/SupplierService.php';

$user = Auth::require();
$canManage = in_array($user['role'], ['admin', 'manager'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    Auth::requireRole(['admin', 'manager']);
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $result = ProductService::create($_POST, $_FILES['image'] ?? null, $user['id']);
            flash('success', 'Product created (barcode ' . $result['barcode'] . ').');
        } elseif ($action === 'update') {
            ProductService::update((int) $_POST['id'], $_POST, $_FILES['image'] ?? null);
            flash('success', 'Product updated.');
        } elseif ($action === 'adjust-stock') {
            $reason = trim($_POST['reason'] ?? '') ?: 'Manual adjustment';
            ProductService::adjustStock((int) $_POST['id'], (int) $_POST['change_qty'], $reason, $user['id']);
            flash('success', 'Stock adjusted.');
        } elseif ($action === 'deactivate') {
            ProductService::deactivate((int) $_POST['id']);
            flash('success', 'Product deactivated.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/pages/products.php') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'category_id' => $_GET['category_id'] ?? '',
    'low_stock' => $_GET['low_stock'] ?? '',
    'status' => 'active',
];
$products = ProductService::list($filters);
$categories = CatalogService::categories();
$brands = CatalogService::brands();
$suppliers = SupplierService::list([]);
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'Products & Inventory';
require __DIR__ . '/../includes/layout_top.php';
require __DIR__ . '/../includes/scanner_modal.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
  <form method="get" class="flex flex-wrap items-end gap-2">
    <div>
      <label class="block text-xs text-gray-500 mb-1">Search</label>
      <div class="flex gap-1">
        <input type="text" name="search" id="product-search-input" value="<?= e($filters['search']) ?>" placeholder="Name, barcode, serial, IMEI..."
               class="px-3 py-2 border rounded-lg text-sm w-64">
        <button type="button" data-open-scanner="product-search-input" class="px-2 py-2 border rounded-lg hover:bg-gray-50" title="Scan barcode"><?= icon('scan', 'w-4 h-4') ?></button>
      </div>
    </div>
    <div>
      <label class="block text-xs text-gray-500 mb-1">Category</label>
      <select name="category_id" class="px-3 py-2 border rounded-lg text-sm">
        <option value="">All</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (string) $filters['category_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <label class="flex items-center gap-2 text-sm px-1 py-2">
      <input type="checkbox" name="low_stock" value="1" <?= $filters['low_stock'] ? 'checked' : '' ?>> Low stock only
    </label>
    <button type="submit" class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50">Filter</button>
  </form>

  <?php if ($canManage): ?>
    <button data-modal-open="modal-add-product" class="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
      <?= icon('plus', 'w-4 h-4') ?> Add Product
    </button>
  <?php endif; ?>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead>
      <tr>
        <th></th><th>Name</th><th>Category / Brand</th><th>Barcode</th><th>Cost</th><th>Price</th><th>Stock</th>
        <?php if ($canManage): ?><th></th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $p): ?>
        <?php $low = $p['stock_qty'] <= $p['min_stock_qty']; ?>
        <tr>
          <td>
            <?php if ($p['image_path']): ?>
              <img src="<?= e(url($p['image_path'])) ?>" class="w-10 h-10 rounded object-cover border">
            <?php else: ?>
              <div class="w-10 h-10 rounded bg-gray-100 flex items-center justify-center text-gray-400"><?= icon('products', 'w-4 h-4') ?></div>
            <?php endif; ?>
          </td>
          <td>
            <div class="font-medium"><?= e($p['name']) ?></div>
            <div class="text-xs text-gray-500"><?= e(trim(($p['model'] ?? '') . ' ' . ($p['ram'] ?? '') . ' ' . ($p['storage'] ?? ''))) ?></div>
          </td>
          <td class="text-gray-600"><?= e($p['category_name'] ?? '-') ?> / <?= e($p['brand_name'] ?? '-') ?></td>
          <td class="font-mono text-xs"><?= e($p['barcode']) ?></td>
          <td><?= e(format_currency($p['purchase_price'], $currency)) ?></td>
          <td><?= e(format_currency($p['selling_price'], $currency)) ?></td>
          <td class="<?= $low ? 'text-red-600 font-bold' : '' ?>"><?= (int) $p['stock_qty'] ?></td>
          <?php if ($canManage): ?>
          <td>
            <div class="flex items-center gap-1 justify-end">
              <button title="Adjust stock" data-modal-open="modal-adjust-<?= (int) $p['id'] ?>" class="p-1.5 rounded hover:bg-gray-100"><?= icon('package-x', 'w-4 h-4') ?></button>
              <button title="Edit" type="button" data-modal-open="modal-edit-<?= (int) $p['id'] ?>" class="p-1.5 rounded hover:bg-gray-100"><?= icon('edit', 'w-4 h-4') ?></button>
              <form method="post" onsubmit="return confirm('Deactivate &quot;<?= e(addslashes($p['name'])) ?>&quot;? It will be hidden from active listings.');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="deactivate">
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button type="submit" title="Deactivate" class="p-1.5 rounded hover:bg-gray-100 text-red-600"><?= icon('trash', 'w-4 h-4') ?></button>
              </form>
            </div>
          </td>
          <?php endif; ?>
        </tr>

        <?php if ($canManage): ?>
        <!-- Adjust stock modal -->
        <div id="modal-adjust-<?= (int) $p['id'] ?>" class="modal-overlay hidden">
          <div class="modal-panel max-w-sm">
            <div class="flex items-center justify-between px-4 py-3 border-b">
              <div class="font-medium">Adjust Stock — <?= e($p['name']) ?></div>
              <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
            </div>
            <form method="post" class="p-4 space-y-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="adjust-stock">
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <div class="text-sm text-gray-600">Current stock: <strong><?= (int) $p['stock_qty'] ?></strong></div>
              <div>
                <label class="block text-sm font-medium mb-1">Change Quantity</label>
                <input type="number" name="change_qty" required class="w-full px-3 py-2 border rounded-lg" placeholder="e.g. 5 or -2">
              </div>
              <div>
                <label class="block text-sm font-medium mb-1">Reason</label>
                <input type="text" name="reason" placeholder="Manual adjustment" class="w-full px-3 py-2 border rounded-lg">
              </div>
              <button type="submit" class="w-full py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg">Save</button>
            </form>
          </div>
        </div>

        <!-- Edit modal -->
        <div id="modal-edit-<?= (int) $p['id'] ?>" class="modal-overlay hidden">
          <div class="modal-panel max-w-2xl">
            <div class="flex items-center justify-between px-4 py-3 border-b">
              <div class="font-medium">Edit Product</div>
              <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
            </div>
            <div class="p-4">
              <?php if ($p['barcode']): ?>
                <svg data-barcode="<?= e($p['barcode']) ?>" class="mb-3"></svg>
              <?php endif; ?>
              <?php include __DIR__ . '/_product_form_fields.php'; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>
      <?php endforeach; ?>
      <?php if (empty($products)): ?>
        <tr><td colspan="8" class="text-center text-gray-400 py-8">No products found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php if ($canManage): ?>
<!-- Add product modal -->
<div id="modal-add-product" class="modal-overlay hidden">
  <div class="modal-panel max-w-2xl">
    <div class="flex items-center justify-between px-4 py-3 border-b">
      <div class="font-medium">Add Product</div>
      <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
    </div>
    <div class="p-4">
      <?php $p = null; ?>
      <?php include __DIR__ . '/_product_form_fields.php'; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script src="<?= e(url('/assets/js/barcode.js')) ?>"></script>

<?php $extraScripts = ['/assets/js/catalog_quickadd.js']; require __DIR__ . '/../includes/layout_bottom.php'; ?>
