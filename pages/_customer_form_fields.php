<?php
// Expects $editCustomer (null = create, array = edit).
$c = $editCustomer;
$isEdit = $c !== null;
?>
<form method="post" class="space-y-3">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><?php endif; ?>
  <div>
    <label class="block text-sm font-medium mb-1">Name *</label>
    <input type="text" name="name" required value="<?= e($c['name'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Phone</label>
    <input type="text" name="phone" value="<?= e($c['phone'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Email</label>
    <input type="email" name="email" value="<?= e($c['email'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Company Name</label>
    <input type="text" name="company_name" value="<?= e($c['company_name'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Address</label>
    <textarea name="address" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e($c['address'] ?? '') ?></textarea>
  </div>
  <button type="submit" class="w-full py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg"><?= $isEdit ? 'Save Changes' : 'Add Customer' ?></button>
</form>
