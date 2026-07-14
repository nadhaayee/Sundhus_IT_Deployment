<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../services/ExpenseService.php';
require_once __DIR__ . '/../services/ExpenseCategoryService.php';

$user = Auth::requireRole(['admin', 'manager', 'sales']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        $result = ExpenseService::create($_POST, $_FILES['attachment'] ?? null, $user['id']);
        redirect(url('/pages/expense_view.php') . '?id=' . $result['id']);
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
}

$categories = ExpenseCategoryService::list();
$settings = app_settings();
$currency = $settings['currency'] ?? 'LKR';

$pageTitle = 'New Expense';
require __DIR__ . '/../includes/layout_top.php';
?>

<a href="<?= url('/pages/expenses.php') ?>" class="text-sm text-red-700 hover:underline mb-3 inline-block">&larr; Back to Expenses</a>

<form method="post" enctype="multipart/form-data" class="max-w-2xl">
  <?= csrf_field() ?>

  <div class="bg-white border rounded-xl p-6">
    <?php $docTitle = 'EXPENSE VOUCHER'; require __DIR__ . '/../includes/doc_header.php'; ?>

    <div class="grid grid-cols-2 gap-4 mb-6 text-sm">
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
      <div class="text-right space-y-2">
        <div class="text-gray-500">Prepared by: <?= e($user['name']) ?></div>
        <div class="flex flex-col items-end">
          <label class="block text-xs text-gray-500 mb-1">Payment Method</label>
          <select name="payment_method" class="px-3 py-2 border rounded-lg text-sm w-full sm:w-48">
            <option value="cash">Cash</option>
            <option value="card">Card</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="credit">Credit</option>
          </select>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4 text-sm">
      <div>
        <label class="block text-sm font-medium mb-1">Date</label>
        <input type="date" name="expense_date" value="<?= e(date('Y-m-d')) ?>" required class="w-full px-3 py-2 border rounded-lg">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Amount * (<?= e($currency) ?>)</label>
        <input type="number" step="0.01" min="0.01" name="amount" required class="w-full px-3 py-2 border rounded-lg">
      </div>
    </div>

    <div class="mb-4 text-sm">
      <label class="block text-sm font-medium mb-1">Description</label>
      <textarea name="description" rows="3" class="w-full px-3 py-2 border rounded-lg"></textarea>
    </div>

    <div class="text-sm">
      <label class="block text-sm font-medium mb-1">Receipt Attachment</label>
      <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf" class="w-full text-sm">
    </div>
  </div>

  <div class="mt-4 flex items-center gap-3">
    <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium">Add Expense</button>
    <a href="<?= url('/pages/expenses.php') ?>" class="px-6 py-2.5 border rounded-lg font-medium hover:bg-gray-50">Cancel</a>
  </div>
</form>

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
    fetch('<?= e(url('/ajax/quick_add_expense_category.php')) ?>', { method: 'POST', body: body })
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
