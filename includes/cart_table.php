<?php
// Expects $unitField ('unit_price'|'unit_cost'), $hasDiscount (bool), $currency, $defaultTax
// (optional), $showCost (optional bool — shows a staff-only "Cost" column with each product's
// purchase price, e.g. to see margin while building a sale), $showStock (optional bool — shows
// a staff-only "Available Stock" column). Neither is ever shown on printed invoices.
$showCost = !empty($showCost);
$showStock = !empty($showStock);
$extraCols = ($showCost ? 1 : 0) + ($showStock ? 1 : 0);
?>
<div id="cart" data-unit-field="<?= e($unitField) ?>" data-has-discount="<?= $hasDiscount ? '1' : '0' ?>" data-show-cost="<?= $showCost ? '1' : '0' ?>" data-show-stock="<?= $showStock ? '1' : '0' ?>" data-currency="<?= e($currency) ?>">
  <?php include __DIR__ . '/picker_product.php'; ?>

  <div class="overflow-x-auto mt-3 border rounded-lg">
    <table class="data-table">
      <thead>
        <tr><th>Product</th><?php if ($showCost): ?><th>Cost</th><?php endif; ?><?php if ($showStock): ?><th>Available Stock</th><?php endif; ?><th>Qty</th><th><?= $unitField === 'unit_cost' ? 'Unit Cost' : 'Unit Price' ?></th><th class="text-right">Line Total</th><th></th></tr>
      </thead>
      <tbody id="cart-rows">
        <tr id="cart-empty-row"><td colspan="<?= 5 + $extraCols ?>" class="text-center text-gray-400 py-6">No products added yet.</td></tr>
      </tbody>
    </table>
  </div>
  <div id="cart-items-hidden"></div>

  <div class="flex justify-end mt-4">
    <div class="w-full sm:w-80 bg-gray-50 border rounded-lg p-4 text-sm space-y-2">
      <div class="flex justify-between items-center"><span>Subtotal</span><span id="summary-subtotal">-</span></div>
      <?php if ($hasDiscount): ?>
        <div class="flex justify-between items-center gap-2">
          <span>Discount</span>
          <span class="flex items-center gap-1">
            <select id="discount_type" name="discount_type" class="px-1.5 py-1 border rounded text-xs">
              <option value="fixed">Fixed</option>
              <option value="percent">Percent</option>
            </select>
            <input type="number" step="0.01" id="discount_value" name="discount_value" value="0" class="w-20 px-1.5 py-1 border rounded text-xs text-right">
          </span>
        </div>
        <div class="flex justify-between text-xs text-gray-400"><span>Discount amount</span><span id="summary-discount">-</span></div>
      <?php endif; ?>
      <div class="flex justify-between items-center gap-2">
        <span>Tax %</span>
        <input type="number" step="0.01" id="tax_percentage" name="tax_percentage" value="<?= e((string) ($defaultTax ?? 0)) ?>" class="w-20 px-1.5 py-1 border rounded text-xs text-right">
      </div>
      <div class="flex justify-between text-xs text-gray-400"><span>Tax amount</span><span id="summary-tax">-</span></div>
      <div class="flex justify-between font-semibold text-base border-t pt-2 mt-1"><span>Total</span><span id="summary-total">-</span></div>
    </div>
  </div>
</div>
