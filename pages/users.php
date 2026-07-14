<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/UserService.php';

$user = Auth::requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            UserService::create($_POST);
            flash('success', 'User created.');
        } elseif ($action === 'update') {
            UserService::update((int) $_POST['id'], $_POST);
            flash('success', 'User updated.');
        } elseif ($action === 'toggle-status') {
            UserService::setStatus((int) $_POST['id'], $user['id'], $_POST['status'] ?? 'active');
            flash('success', 'User status updated.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/pages/users.php'));
}

$users = UserService::list();
$roleDescriptions = [
    'admin' => 'Full access to all modules, settings and user management.',
    'manager' => 'Manage products, purchases, expenses, suppliers and reports.',
    'sales' => 'Handle sales, quotations, customers and product lookups.',
];

$pageTitle = 'User Management';
require __DIR__ . '/../includes/layout_top.php';
?>

<div class="flex justify-end mb-4">
  <button data-modal-open="modal-add-user" class="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
    <?= icon('plus', 'w-4 h-4') ?> Add User
  </button>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Created</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td class="font-medium"><?= e($u['name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><?= e($u['phone'] ?: '-') ?></td>
          <td class="capitalize"><?= e($u['role']) ?></td>
          <td><span class="pill <?= $u['status'] === 'active' ? 'pill-green' : 'pill-gray' ?>"><?= e($u['status']) ?></span></td>
          <td><?= e(format_date($u['created_at'])) ?></td>
          <td>
            <div class="flex items-center gap-1 justify-end">
              <button type="button" title="Edit" data-modal-open="modal-edit-user-<?= (int) $u['id'] ?>" class="p-1.5 rounded hover:bg-gray-100"><?= icon('edit', 'w-4 h-4') ?></button>
              <?php if ((int) $u['id'] !== (int) $user['id']): ?>
                <?php if ($u['status'] === 'active'): ?>
                  <form method="post" onsubmit="return confirm('Deactivate <?= e(addslashes($u['name'])) ?>? They will no longer be able to log in.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle-status">
                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                    <input type="hidden" name="status" value="inactive">
                    <button type="submit" title="Deactivate" class="p-1.5 rounded hover:bg-gray-100 text-red-600"><?= icon('trash', 'w-4 h-4') ?></button>
                  </form>
                <?php else: ?>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle-status">
                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                    <input type="hidden" name="status" value="active">
                    <button type="submit" title="Reactivate" class="p-1.5 rounded hover:bg-gray-100 text-green-600"><?= icon('check', 'w-4 h-4') ?></button>
                  </form>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <div id="modal-edit-user-<?= (int) $u['id'] ?>" class="modal-overlay hidden">
          <div class="modal-panel max-w-md">
            <div class="flex items-center justify-between px-4 py-3 border-b">
              <div class="font-medium">Edit User</div>
              <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
            </div>
            <div class="p-4"><?php $editUser = $u; include __DIR__ . '/_user_form_fields.php'; ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<div id="modal-add-user" class="modal-overlay hidden">
  <div class="modal-panel max-w-md">
    <div class="flex items-center justify-between px-4 py-3 border-b">
      <div class="font-medium">Add User</div>
      <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
    </div>
    <div class="p-4"><?php $editUser = null; include __DIR__ . '/_user_form_fields.php'; ?></div>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
