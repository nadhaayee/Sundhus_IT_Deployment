<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/ExpenseService.php';
require_once __DIR__ . '/../services/ExpenseCategoryService.php';

$user = Auth::requireRole(['admin', 'manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $result = ExpenseService::create($_POST, $_FILES['attachment'] ?? null, $user['id']);
            redirect('/pages/expense_view.php?id=' . $result['id']);
        } elseif ($action === 'delete') {
            ExpenseService::destroy((int) $_POST['id']);
            flash('success', 'Expense deleted.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/pages/expenses.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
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
  <button data-modal-open="modal-add-expense" class="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
    <?= icon('plus', 'w-4 h-4') ?> Add Expense
  </button>
</div>

<div class="bg-white border rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
  <table class="data-table">
    <thead><tr><th>Voucher #</th><th>Category</th><th>Date</th><th>Amount</th><th>Description</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($expenses as $e): ?>
        <tr>
          <td><a class="text-red-700 hover:underline" href="/pages/expense_view.php?id=<?= (int) $e['id'] ?>"><?= e($e['expense_no']) ?></a></td>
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

<div id="modal-add-expense" class="modal-overlay hidden">
  <div class="modal-panel max-w-lg">
    <div class="flex items-center justify-between px-4 py-3 border-b">
      <div class="font-medium">Add Expense</div>
      <button type="button" data-modal-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
    </div>
    <form method="post" enctype="multipart/form-data" class="p-4 space-y-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div>
        <label class="block text-sm font-medium mb-1">Category</label>
        <div class="flex gap-1">
          <select name="category_id" id="expense-category-select" class="w-full px-3 py-2 border rounded-lg">
            <option value="">None</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="button" id="expense-category-add-toggle" class="px-2 py-2 border rounded-lg hover:bg-gray-50" title="Add new category"><?= icon('plus', 'w-4 h-4') ?></button>
        </div>
        <div id="expense-category-add-form" class="hidden mt-2 flex gap-1">
          <input type="text" id="expense-category-name" placeholder="New category name" class="w-full px-2 py-1.5 border rounded text-sm">
          <button type="button" id="expense-category-add-save" class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded text-sm">Add</button>
        </div>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Date</label>
        <input type="date" name="expense_date" value="<?= e(date('Y-m-d')) ?>" required class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Amount *</label>
        <input type="number" step="0.01" min="0.01" name="amount" required class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Payment Method</label>
        <select name="payment_method" class="w-full px-3 py-2 border rounded-lg">
          <option value="cash">Cash</option>
          <option value="card">Card</option>
          <option value="bank_transfer">Bank Transfer</option>
          <option value="credit">Credit</option>
        </select>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Description</label>
        <textarea name="description" rows="2" class="w-full px-3 py-2 border rounded-lg"></textarea>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Receipt Attachment</label>
        <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf" class="w-full text-sm">
      </div>
      <button type="submit" class="w-full py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg">Add Expense</button>
    </form>
  </div>
</div>

<script>
(function () {
  var toggle = document.getElementById('expense-category-add-toggle');
  var form = document.getElementById('expense-category-add-form');
  var nameInput = document.getElementById('expense-category-name');
  var saveBtn = document.getElementById('expense-category-add-save');
  var select = document.getElementById('expense-category-select');
  toggle.addEventListener('click', function () { form.classList.toggle('hidden'); });
  saveBtn.addEventListener('click', function () {
    var name = nameInput.value.trim();
    if (!name) return;
    var body = new FormData();
    body.append('name', name);
    body.append('csrf_token', '<?= e(csrf_token()) ?>');
    fetch('/ajax/quick_add_expense_category.php', { method: 'POST', body: body })
      .then(function (r) { return r.json(); })
      .then(function (row) {
        if (row.error) { alert(row.error); return; }
        var opt = document.createElement('option');
        opt.value = row.id; opt.textContent = row.name; opt.selected = true;
        select.appendChild(opt);
        nameInput.value = '';
        form.classList.add('hidden');
      });
  });
})();
</script>

<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
