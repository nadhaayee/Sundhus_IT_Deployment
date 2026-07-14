<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/ExpenseService.php';

Auth::requireRole(['admin', 'manager', 'sales']);
$id = (int) ($_GET['id'] ?? 0);
$expense = ExpenseService::get($id);
if (!$expense) {
    flash('error', 'Expense not found.');
    redirect(url('/pages/expenses.php'));
}
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';
$isPdfAttachment = $expense['attachment_path'] && str_ends_with(strtolower($expense['attachment_path']), '.pdf');

$pageTitle = 'Expense Voucher ' . $expense['expense_no'];
require __DIR__ . '/../includes/layout_top.php';

$exportTarget = '#voucher-content';
$exportFilename = $expense['expense_no'];
require __DIR__ . '/../includes/export_toolbar.php';
?>

<a href="<?= url('/pages/expenses.php') ?>" class="no-print text-sm text-red-700 hover:underline mb-3 inline-block">&larr; Back to Expenses</a>

<div id="voucher-content" class="bg-white border rounded-xl p-6 max-w-2xl">
  <div class="flex justify-between items-start mb-6 pb-4 border-b">
    <div>
      <?php if (!empty($settings['logo_path'])): ?><img src="<?= e(url($settings['logo_path'])) ?>" class="h-12 mb-2" crossorigin="anonymous"><?php endif; ?>
      <div class="font-semibold text-lg"><?= e($settings['company_name'] ?? 'Sundhus IT') ?></div>
    </div>
    <div class="text-right">
      <div class="text-xl font-bold text-red-700">EXPENSE VOUCHER</div>
      <div class="text-sm text-gray-600"><?= e($expense['expense_no']) ?></div>
      <div class="text-sm text-gray-500"><?= e(format_date($expense['expense_date'])) ?></div>
    </div>
  </div>

  <div class="grid grid-cols-2 gap-4 mb-6 text-sm">
    <div><span class="text-gray-400">Category:</span> <?= e($expense['category_name'] ?: '-') ?></div>
    <div><span class="text-gray-400">Payment Method:</span> <?= e(ucwords(str_replace('_', ' ', $expense['payment_method']))) ?></div>
    <div><span class="text-gray-400">Prepared By:</span> <?= e($expense['created_by_name'] ?: '-') ?></div>
    <div><span class="text-gray-400">Approved By:</span> <?= e($expense['approved_by_name'] ?: '-') ?></div>
  </div>

  <?php if (!empty($expense['description'])): ?>
    <div class="mb-4 text-sm"><span class="font-medium">Description:</span><br><?= nl2br(e($expense['description'])) ?></div>
  <?php endif; ?>

  <div class="text-2xl font-bold mb-4"><?= e(format_currency($expense['amount'], $currency)) ?></div>

  <?php if ($expense['attachment_path']): ?>
    <?php if ($isPdfAttachment): ?>
      <a href="<?= e(url($expense['attachment_path'])) ?>" target="_blank" class="no-print text-sm text-red-700 hover:underline">View attached PDF receipt</a>
    <?php else: ?>
      <img src="<?= e(url($expense['attachment_path'])) ?>" class="max-w-xs border rounded-lg" crossorigin="anonymous">
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
