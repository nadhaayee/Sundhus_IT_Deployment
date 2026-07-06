// Mirrors api/core/Pricing.php so the UI can show live totals before submitting.
export function computeTotals(items, discountType, discountValue, taxPercentage) {
  const subtotal = items.reduce((sum, i) => sum + Number(i.quantity || 0) * Number(i.unit_price || 0), 0);

  let discountAmount = discountType === 'percent' ? (subtotal * Number(discountValue || 0)) / 100 : Number(discountValue || 0);
  discountAmount = Math.max(0, Math.min(discountAmount, subtotal));

  const taxable = subtotal - discountAmount;
  const taxAmount = (taxable * Number(taxPercentage || 0)) / 100;
  const total = taxable + taxAmount;

  return {
    subtotal: round2(subtotal),
    discount_amount: round2(discountAmount),
    tax_amount: round2(taxAmount),
    total: round2(total),
  };
}

function round2(n) {
  return Math.round(n * 100) / 100;
}
