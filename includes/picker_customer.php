<div class="js-picker relative" data-picker="customer" data-mode="select" data-search-url="<?= e(url('/ajax/search_customers.php')) ?>">
  <div data-picker-search-wrap>
    <div class="flex gap-1">
      <input type="text" data-picker-input placeholder="<?= e($customerPickerPlaceholder ?? 'Search customer (leave blank for walk-in)...') ?>" autocomplete="off" class="w-full px-3 py-2 border rounded-lg text-sm">
      <button type="button" data-picker-quickadd-toggle class="px-2 py-2 border rounded-lg hover:bg-gray-50" title="Add new customer"><?= icon('user-plus', 'w-4 h-4') ?></button>
    </div>
    <div data-picker-results class="hidden absolute left-0 right-0 mt-1 bg-white border rounded-lg shadow-lg z-20 max-h-64 overflow-y-auto"></div>
    <div data-picker-quickadd-form data-action="<?= e(url('/ajax/quick_add_customer.php')) ?>" class="hidden mt-2 p-3 border rounded-lg space-y-2 bg-gray-50">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="text" name="name" placeholder="Name" class="w-full px-2 py-1.5 border rounded text-sm">
      <input type="text" name="phone" placeholder="Phone" class="w-full px-2 py-1.5 border rounded text-sm">
      <button type="button" data-picker-quickadd-submit class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded text-sm">Add Customer</button>
    </div>
  </div>
  <div data-picker-selected class="hidden flex items-center justify-between px-3 py-2 border rounded-lg bg-gray-50">
    <span data-picker-selected-text class="text-sm"></span>
    <button type="button" data-picker-clear class="text-gray-400 hover:text-gray-600 text-lg leading-none">&times;</button>
  </div>
  <input type="hidden" data-picker-value name="customer_id" value="">
</div>
