<?php
// Expects $editSupplier (null = create, array = edit).
$s = $editSupplier;
$isEdit = $s !== null;
?>
<form method="post" class="space-y-3">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><?php endif; ?>
  <div>
    <label class="block text-sm font-medium mb-1">Supplier Name *</label>
    <input type="text" name="name" required value="<?= e($s['name'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Contact Person</label>
    <input type="text" name="contact_person" value="<?= e($s['contact_person'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Phone</label>
    <input type="text" name="phone" value="<?= e($s['phone'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Email</label>
    <input type="email" name="email" value="<?= e($s['email'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Address</label>
    <textarea name="address" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e($s['address'] ?? '') ?></textarea>
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Opening Balance</label>
    <input type="number" step="0.01" name="opening_balance" value="<?= e($s['opening_balance'] ?? '0') ?>" class="w-full px-3 py-2 border rounded-lg">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Notes</label>
    <textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e($s['notes'] ?? '') ?></textarea>
  </div>
  <button type="submit" class="w-full py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg"><?= $isEdit ? 'Save Changes' : 'Add Supplier' ?></button>
</form>
