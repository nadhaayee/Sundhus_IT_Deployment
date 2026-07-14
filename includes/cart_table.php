<?php
// Expects $unitField ('unit_price'|'unit_cost'), $hasDiscount (bool), $currency, $defaultTax (optional).
?>
<div id="cart" data-unit-field="<?= e($unitField) ?>" data-has-discount="<?= $hasDiscount ? '1' : '0' ?>" data-currency="<?= e($currency) ?>">
  <?php include __DIR__ . '/picker_product.php'; ?>

  <div class="overflow-x-auto mt-3 border rounded-lg">
    <table class="data-table">
      <thead>
        <tr><th>Product</th><th>Qty</th><th><?= $unitField === 'unit_cost' ? 'Unit Cost' : 'Unit Price' ?></th><th class="text-right">Line Total</th><th></th></tr>
      </thead>
      <tbody id="cart-rows">
        <tr id="cart-empty-row"><td colspan="5" class="text-center text-gray-400 py-6">No products added yet.</td></tr>
      </tbody>
    </table>
  </div>
  <div id="cart-items-hidden"></div>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
    <div class="space-y-3">
      <?php if ($hasDiscount): ?>
        <div class="flex gap-2 items-end">
          <div>
            <label class="block text-xs text-gray-500 mb-1">Discount Type</label>
            <select id="discount_type" name="discount_type" class="px-3 py-2 border rounded-lg text-sm">
              <option value="fixed">Fixed</option>
              <option value="percent">Percent</option>
            </select>
          </div>
          <div>
            <label class="block text-xs text-gray-500 mb-1">Discount Value</label>
            <input type="number" step="0.01" id="discount_value" name="discount_value" value="0" class="px-3 py-2 border rounded-lg text-sm w-32">
          </div>
        </div>
      <?php endif; ?>
      <div>
        <label class="block text-xs text-gray-500 mb-1">Tax (%)</label>
        <input type="number" step="0.01" id="tax_percentage" name="tax_percentage" value="<?= e((string) ($defaultTax ?? 0)) ?>" class="px-3 py-2 border rounded-lg text-sm w-32">
      </div>
    </div>
    <div class="bg-gray-50 border rounded-lg p-4 text-sm space-y-1 h-fit">
      <div class="flex justify-between"><span>Subtotal</span><span id="summary-subtotal">-</span></div>
      <?php if ($hasDiscount): ?><div class="flex justify-between"><span>Discount</span><span id="summary-discount">-</span></div><?php endif; ?>
      <div class="flex justify-between"><span>Tax</span><span id="summary-tax">-</span></div>
      <div class="flex justify-between font-semibold text-base border-t pt-1 mt-1"><span>Total</span><span id="summary-total">-</span></div>
    </div>
  </div>
</div>
