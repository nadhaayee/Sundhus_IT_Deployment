<?php
// Expects $editUser (null = create, array = edit) and $roleDescriptions in scope.
$u = $editUser;
$isEdit = $u !== null;
?>
<form method="post" class="space-y-3">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><?php endif; ?>
  <div>
    <label class="block text-sm font-medium mb-1">Full Name *</label>
    <input type="text" name="name" required value="<?= e($u['name'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Email *</label>
    <input type="email" name="email" required <?= $isEdit ? 'disabled' : '' ?> value="<?= e($u['email'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg <?= $isEdit ? 'bg-gray-100 text-gray-500' : '' ?>">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Phone</label>
    <input type="text" name="phone" value="<?= e($u['phone'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Role</label>
    <select name="role" class="w-full px-3 py-2 border rounded-lg">
      <?php foreach ($roleDescriptions as $role => $desc): ?>
        <option value="<?= $role ?>" <?= ($u['role'] ?? 'sales') === $role ? 'selected' : '' ?>><?= ucfirst($role) ?> — <?= e($desc) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Password <?= $isEdit ? '(leave blank to keep current)' : '*' ?></label>
    <input type="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="6" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <button type="submit" class="w-full py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg"><?= $isEdit ? 'Save Changes' : 'Add User' ?></button>
</form>
