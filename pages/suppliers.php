<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/SupplierService.php';

$user = Auth::requireRole(['admin', 'manager', 'sales']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            SupplierService::create($_POST);
            flash('success', 'Supplier added.');
        } elseif ($action === 'update') {
            SupplierService::update((int) $_POST['id'], $_POST);
            flash('success', 'Supplier updated.');
        } elseif ($action === 'delete') {
            SupplierService::destroy((int) $_POST['id']);
            flash('success', 'Supplier deleted.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/pages/suppliers.php') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

$filters = ['search' => trim($_GET['search'] ?? '')];
$suppliers = SupplierService::list($filters);
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'Suppliers';
require __DIR__ . '/../includes/layout_top.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
  <form method="get" class="flex items-end gap-2">
    <div>
      <label class="block text-xs text-gray-500 mb-1">Search</label>
      <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Name, phone or contact person..." class="px-3 py-2 border rounded-lg text-sm w-64">
    </div>
    <button type="submit" class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50">Filter</button>
  </form>
  <button data-modal-open="modal-add-supplier" class="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
    <?= icon('plus', 'w-4 h-4') ?> Add Supplier
  </button>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead><tr><th>Name</th><th>Contact Person</th><th>Phone</th><th>Purchases</th><th>Total Value</th><th>Outstanding</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($suppliers as $s): ?>
        <tr>
          <td class="font-medium"><?= e($s['name']) ?></td>
          <td><?= e($s['contact_person'] ?: '-') ?></td>
          <td><?= e($s['phone'] ?: '-') ?></td>
          <td><?= (int) $s['total_purchases'] ?></td>
          <td><?= e(format_currency($s['total_purchased_value'], $currency)) ?></td>
          <td class="<?= (float) $s['outstanding_balance'] > 0 ? 'text-red-600 font-semibold' : '' ?>"><?= e(format_currency($s['outstanding_balance'], $currency)) ?></td>
          <td>
            <div class="flex items-center gap-1 justify-end">
              <a title="Purchase history" href="<?= url('/pages/supplier_view.php') ?>?id=<?= (int) $s['id'] ?>" class="p-1.5 rounded hover:bg-gray-100 inline-flex"><?= icon('eye', 'w-4 h-4') ?></a>
              <button type="button" title="Edit" data-modal-open="modal-edit-supplier-<?= (int) $s['id'] ?>" class="p-1.5 rounded hover:bg-gray-100"><?= icon('edit', 'w-4 h-4') ?></button>
              <form method="post" onsubmit="return confirm('Delete &quot;<?= e(addslashes($s['name'])) ?>&quot;?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                <button type="submit" title="Delete" class="p-1.5 rounded hover:bg-gray-100 text-red-600"><?= icon('trash', 'w-4 h-4') ?></button>
              </form>
            </div>
          </td>
        </tr>
        <div id="modal-edit-supplier-<?= (int) $s['id'] ?>" class="modal-overlay hidden">
          <div class="modal-panel max-w-md">
            <div class="flex items-center justify-between px-4 py-3 border-b">
              <div class="font-medium">Edit Supplier</div>
              <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
            </div>
            <div class="p-4"><?php $editSupplier = $s; include __DIR__ . '/_supplier_form_fields.php'; ?></div>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (empty($suppliers)): ?>
        <tr><td colspan="7" class="text-center text-gray-400 py-8">No suppliers found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<div id="modal-add-supplier" class="modal-overlay hidden">
  <div class="modal-panel max-w-md">
    <div class="flex items-center justify-between px-4 py-3 border-b">
      <div class="font-medium">Add Supplier</div>
      <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
    </div>
    <div class="p-4"><?php $editSupplier = null; include __DIR__ . '/_supplier_form_fields.php'; ?></div>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
