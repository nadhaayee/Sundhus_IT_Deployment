<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/ExpenseService.php';
require_once __DIR__ . '/../services/ExpenseCategoryService.php';

$user = Auth::requireRole(['admin', 'manager', 'sales']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'delete') {
            ExpenseService::destroy((int) $_POST['id']);
            flash('success', 'Expense deleted.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/pages/expenses.php') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'category_id' => $_GET['category_id'] ?? '',
];
$expenses = ExpenseService::list($filters);
$categories = ExpenseCategoryService::list();
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'Expenses';
require __DIR__ . '/../includes/layout_top.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
  <form method="get" class="flex items-end gap-2">
    <div>
      <label class="block text-xs text-gray-500 mb-1">Search</label>
      <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Voucher # or description..." class="px-3 py-2 border rounded-lg text-sm w-56">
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
    <button type="submit" class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50">Filter</button>
  </form>
  <a href="<?= url('/pages/expense_new.php') ?>" class="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
    <?= icon('plus', 'w-4 h-4') ?> Add Expense
  </a>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead><tr><th>Voucher #</th><th>Category</th><th>Date</th><th>Amount</th><th>Description</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($expenses as $e): ?>
        <tr class="cursor-pointer" onclick="if (!event.target.closest('a,button,form')) window.location='<?= e(url('/pages/expense_view.php')) ?>?id=<?= (int) $e['id'] ?>'">
          <td><a class="text-red-700 hover:underline" href="<?= url('/pages/expense_view.php') ?>?id=<?= (int) $e['id'] ?>"><?= e($e['expense_no']) ?></a></td>
          <td><?= e($e['category_name'] ?: '-') ?></td>
          <td><?= e(format_date($e['expense_date'])) ?></td>
          <td><?= e(format_currency($e['amount'], $currency)) ?></td>
          <td class="text-gray-500"><?= e(mb_strimwidth($e['description'] ?? '', 0, 60, '...')) ?></td>
          <td>
            <form method="post" onsubmit="return confirm('Delete expense <?= e(addslashes($e['expense_no'])) ?>?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
              <button type="submit" title="Delete" class="p-1.5 rounded hover:bg-gray-100 text-red-600"><?= icon('trash', 'w-4 h-4') ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($expenses)): ?>
        <tr><td colspan="6" class="text-center text-gray-400 py-8">No expenses found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
