<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/QuotationService.php';

Auth::require();

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'status' => $_GET['status'] ?? '',
];
$quotations = QuotationService::list($filters);
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$statusPill = [
    'draft' => 'pill-gray', 'sent' => 'pill-blue', 'approved' => 'pill-green',
    'rejected' => 'pill-red', 'expired' => 'pill-amber', 'converted' => 'pill-purple',
];

$pageTitle = 'Quotations';
require __DIR__ . '/../includes/layout_top.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
  <form method="get" class="flex items-end gap-2">
    <div>
      <label class="block text-xs text-gray-500 mb-1">Search</label>
      <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Quotation # or customer..." class="px-3 py-2 border rounded-lg text-sm w-56">
    </div>
    <div>
      <label class="block text-xs text-gray-500 mb-1">Status</label>
      <select name="status" class="px-3 py-2 border rounded-lg text-sm">
        <option value="">All</option>
        <?php foreach (array_keys($statusPill) as $status): ?>
          <option value="<?= $status ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50">Filter</button>
  </form>
  <a href="<?= url('/pages/quotation_new.php') ?>" class="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
    <?= icon('plus', 'w-4 h-4') ?> New Quotation
  </a>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead><tr><th>Quotation #</th><th>Customer</th><th>Date</th><th>Status</th><th>Total</th></tr></thead>
    <tbody>
      <?php foreach ($quotations as $q): ?>
        <tr class="cursor-pointer" onclick="window.location='<?= e(url('/pages/quotation_view.php')) ?>?id=<?= (int) $q['id'] ?>'">
          <td><a class="text-red-700 hover:underline" href="<?= url('/pages/quotation_view.php') ?>?id=<?= (int) $q['id'] ?>"><?= e($q['quotation_no']) ?></a></td>
          <td><?= e($q['customer_name']) ?></td>
          <td><?= e(format_datetime($q['quote_date'])) ?></td>
          <td><span class="pill <?= $statusPill[$q['status']] ?? 'pill-gray' ?>"><?= e($q['status']) ?></span></td>
          <td><?= e(format_currency($q['total'], $currency)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($quotations)): ?>
        <tr><td colspan="5" class="text-center text-gray-400 py-8">No quotations found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
