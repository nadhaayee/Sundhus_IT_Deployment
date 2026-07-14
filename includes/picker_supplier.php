<div class="js-picker relative" data-picker="supplier" data-mode="select" data-search-url="/ajax/search_suppliers.php">
  <div data-picker-search-wrap>
    <input type="text" data-picker-input placeholder="Search supplier..." autocomplete="off" class="w-full px-3 py-2 border rounded-lg text-sm">
    <div data-picker-results class="hidden absolute left-0 right-0 mt-1 bg-white border rounded-lg shadow-lg z-20 max-h-64 overflow-y-auto"></div>
  </div>
  <div data-picker-selected class="hidden flex items-center justify-between px-3 py-2 border rounded-lg bg-gray-50">
    <span data-picker-selected-text class="text-sm"></span>
    <button type="button" data-picker-clear class="text-gray-400 hover:text-gray-600 text-lg leading-none">&times;</button>
  </div>
  <input type="hidden" data-picker-value name="supplier_id" value="">
</div>
