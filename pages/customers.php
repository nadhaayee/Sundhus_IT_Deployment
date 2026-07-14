<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/CustomerService.php';

$user = Auth::require();
$canDelete = in_array($user['role'], ['admin', 'manager'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            CustomerService::create($_POST);
            flash('success', 'Customer added.');
        } elseif ($action === 'update') {
            CustomerService::update((int) $_POST['id'], $_POST);
            flash('success', 'Customer updated.');
        } elseif ($action === 'delete') {
            Auth::requireRole(['admin', 'manager']);
            CustomerService::destroy((int) $_POST['id']);
            flash('success', 'Customer deleted.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/pages/customers.php') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

$filters = ['search' => trim($_GET['search'] ?? '')];
$customers = CustomerService::list($filters);
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'Customers';
require __DIR__ . '/../includes/layout_top.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
  <form method="get" class="flex items-end gap-2">
    <div>
      <label class="block text-xs text-gray-500 mb-1">Search</label>
      <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Name, phone or email..." class="px-3 py-2 border rounded-lg text-sm w-64">
    </div>
    <button type="submit" class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50">Filter</button>
  </form>
  <button data-modal-open="modal-add-customer" class="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
    <?= icon('plus', 'w-4 h-4') ?> Add Customer
  </button>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Company</th><th>Orders</th><th>Total Spent</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td class="font-medium"><?= e($c['name']) ?></td>
          <td><?= e($c['phone'] ?: '-') ?></td>
          <td><?= e($c['email'] ?: '-') ?></td>
          <td><?= e($c['company_name'] ?: '-') ?></td>
          <td><?= (int) $c['total_orders'] ?></td>
          <td><?= e(format_currency($c['total_spent'], $currency)) ?></td>
          <td>
            <div class="flex items-center gap-1 justify-end">
              <a title="Purchase history" href="<?= url('/pages/customer_view.php') ?>?id=<?= (int) $c['id'] ?>" class="p-1.5 rounded hover:bg-gray-100 inline-flex"><?= icon('eye', 'w-4 h-4') ?></a>
              <button type="button" title="Edit" data-modal-open="modal-edit-customer-<?= (int) $c['id'] ?>" class="p-1.5 rounded hover:bg-gray-100"><?= icon('edit', 'w-4 h-4') ?></button>
              <?php if ($canDelete): ?>
              <form method="post" onsubmit="return confirm('Delete &quot;<?= e(addslashes($c['name'])) ?>&quot;?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button type="submit" title="Delete" class="p-1.5 rounded hover:bg-gray-100 text-red-600"><?= icon('trash', 'w-4 h-4') ?></button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <div id="modal-edit-customer-<?= (int) $c['id'] ?>" class="modal-overlay hidden">
          <div class="modal-panel max-w-md">
            <div class="flex items-center justify-between px-4 py-3 border-b">
              <div class="font-medium">Edit Customer</div>
              <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
            </div>
            <div class="p-4"><?php $editCustomer = $c; include __DIR__ . '/_customer_form_fields.php'; ?></div>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (empty($customers)): ?>
        <tr><td colspan="7" class="text-center text-gray-400 py-8">No customers found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<div id="modal-add-customer" class="modal-overlay hidden">
  <div class="modal-panel max-w-md">
    <div class="flex items-center justify-between px-4 py-3 border-b">
      <div class="font-medium">Add Customer</div>
      <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
    </div>
    <div class="p-4"><?php $editCustomer = null; include __DIR__ . '/_customer_form_fields.php'; ?></div>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
