<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/SettingsService.php';
require_once __DIR__ . '/../services/BackupService.php';

Auth::requireRole(['admin']);

if (($_GET['action'] ?? '') === 'backup-export') {
    try {
        BackupService::export();
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        redirect(url('/pages/settings.php'));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'update-settings') {
            SettingsService::update($_POST, $_FILES['logo'] ?? null);
            flash('success', 'Settings saved successfully.');
        } elseif ($action === 'backup-restore') {
            BackupService::restore($_FILES['backup'] ?? null);
            flash('success', 'Database restored successfully. Please refresh the page.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/pages/settings.php'));
}

$settings = SettingsService::get();

$pageTitle = 'Settings';
require __DIR__ . '/../includes/layout_top.php';
?>

<form method="post" enctype="multipart/form-data" class="space-y-4 max-w-3xl">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="update-settings">

  <div class="bg-white border rounded-xl p-4">
    <div class="font-medium mb-3">Company Information</div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div class="sm:col-span-2">
        <label class="block text-sm font-medium mb-1">Company Name</label>
        <input type="text" name="company_name" value="<?= e($settings['company_name'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div class="sm:col-span-2">
        <label class="block text-sm font-medium mb-1">Address</label>
        <input type="text" name="address" value="<?= e($settings['address'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Phone</label>
        <input type="text" name="phone" value="<?= e($settings['phone'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Phone 2</label>
        <input type="text" name="phone2" value="<?= e($settings['phone2'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Email</label>
        <input type="email" name="email" value="<?= e($settings['email'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Website</label>
        <input type="text" name="website" value="<?= e($settings['website'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div class="sm:col-span-2">
        <label class="block text-sm font-medium mb-1">Business Hours</label>
        <input type="text" name="business_hours" value="<?= e($settings['business_hours'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div class="sm:col-span-2">
        <label class="block text-sm font-medium mb-1">Logo</label>
        <?php if (!empty($settings['logo_path'])): ?>
          <img src="<?= e(url($settings['logo_path'])) ?>" class="h-12 mb-2 border rounded">
        <?php endif; ?>
        <input type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/svg+xml" class="w-full text-sm">
      </div>
    </div>
  </div>

  <div class="bg-white border rounded-xl p-4">
    <div class="font-medium mb-3">Finance & Numbering</div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div>
        <label class="block text-sm font-medium mb-1">Currency</label>
        <input type="text" name="currency" value="<?= e($settings['currency'] ?? 'LKR') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Default Tax (%)</label>
        <input type="number" step="0.01" name="tax_percentage" value="<?= e($settings['tax_percentage'] ?? '0') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Low Stock Threshold</label>
        <input type="number" name="low_stock_threshold" value="<?= e($settings['low_stock_threshold'] ?? '5') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div></div>
      <div>
        <label class="block text-sm font-medium mb-1">Invoice Prefix</label>
        <input type="text" name="invoice_prefix" value="<?= e($settings['invoice_prefix'] ?? 'INV') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Quotation Prefix</label>
        <input type="text" name="quotation_prefix" value="<?= e($settings['quotation_prefix'] ?? 'QTN') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Purchase Prefix</label>
        <input type="text" name="purchase_prefix" value="<?= e($settings['purchase_prefix'] ?? 'PUR') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Expense Prefix</label>
        <input type="text" name="expense_prefix" value="<?= e($settings['expense_prefix'] ?? 'EXP') ?>" class="w-full px-3 py-2 border rounded-lg">
      </div>
    </div>
  </div>

  <div class="bg-white border rounded-xl p-4">
    <div class="font-medium mb-3">Document Text</div>
    <div class="space-y-3">
      <div>
        <label class="block text-sm font-medium mb-1">Invoice Footer</label>
        <textarea name="invoice_footer" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e($settings['invoice_footer'] ?? '') ?></textarea>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Quotation Terms & Conditions</label>
        <textarea name="quotation_terms" rows="3" class="w-full px-3 py-2 border rounded-lg"><?= e($settings['quotation_terms'] ?? '') ?></textarea>
      </div>
    </div>
  </div>

  <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium">Save Settings</button>
</form>

<div class="bg-white border rounded-xl p-4 max-w-3xl mt-6">
  <div class="font-medium mb-3 text-red-700">Backup & Restore</div>
  <div class="flex flex-wrap items-center gap-3">
    <a href="<?= url('/pages/settings.php') ?>?action=backup-export" class="flex items-center gap-2 px-4 py-2 border rounded-lg text-sm hover:bg-gray-50">
      <?= icon('download', 'w-4 h-4') ?> Download Backup
    </a>
    <form method="post" enctype="multipart/form-data" class="flex items-center gap-2"
          onsubmit="return confirm('This will overwrite all current data with the uploaded backup. Continue?');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="backup-restore">
      <input type="file" name="backup" accept=".sql" required class="text-sm">
      <button type="submit" class="px-4 py-2 bg-red-700 hover:bg-red-800 text-white rounded-lg text-sm">Restore from Backup</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
