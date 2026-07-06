import { Trash2 } from 'lucide-react';
import { formatCurrency } from '../utils/format';
import { computeTotals } from '../utils/pricing';

export default function CartLines({
  items, setItems, discountType, setDiscountType, discountValue, setDiscountValue,
  taxPercentage, setTaxPercentage, currency = 'LKR',
}) {
  const totals = computeTotals(items, discountType, discountValue, taxPercentage);

  const updateItem = (idx, field, value) => {
    const next = [...items];
    next[idx] = { ...next[idx], [field]: value };
    setItems(next);
  };

  const removeItem = (idx) => setItems(items.filter((_, i) => i !== idx));

  return (
    <div className="space-y-4">
      <div className="border rounded-lg overflow-x-auto">
        <table className="w-full text-sm">
          <thead>
            <tr className="text-left text-gray-500 border-b bg-gray-50">
              <th className="px-3 py-2 font-medium">Product</th>
              <th className="px-3 py-2 font-medium w-24">Qty</th>
              <th className="px-3 py-2 font-medium w-36">Unit Price</th>
              <th className="px-3 py-2 font-medium w-36 text-right">Line Total</th>
              <th className="px-3 py-2 w-10" />
            </tr>
          </thead>
          <tbody>
            {items.map((item, idx) => (
              <tr key={idx} className="border-b last:border-0">
                <td className="px-3 py-2 text-gray-800">{item.product_name}</td>
                <td className="px-3 py-2">
                  <input
                    type="number"
                    min="1"
                    value={item.quantity}
                    onChange={(e) => updateItem(idx, 'quantity', Number(e.target.value))}
                    className="w-full border border-gray-300 rounded px-2 py-1 text-sm"
                  />
                </td>
                <td className="px-3 py-2">
                  <input
                    type="number"
                    min="0"
                    value={item.unit_price}
                    onChange={(e) => updateItem(idx, 'unit_price', Number(e.target.value))}
                    className="w-full border border-gray-300 rounded px-2 py-1 text-sm"
                  />
                </td>
                <td className="px-3 py-2 text-right font-medium">
                  {formatCurrency(item.quantity * item.unit_price, currency)}
                </td>
                <td className="px-3 py-2 text-right">
                  <button type="button" onClick={() => removeItem(idx)} className="text-gray-400 hover:text-red-600">
                    <Trash2 size={16} />
                  </button>
                </td>
              </tr>
            ))}
            {items.length === 0 && (
              <tr><td colSpan={5} className="px-3 py-6 text-center text-gray-400">No products added yet.</td></tr>
            )}
          </tbody>
        </table>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div className="space-y-3">
          <div className="flex gap-2">
            <select value={discountType} onChange={(e) => setDiscountType(e.target.value)}
              className="border border-gray-300 rounded-lg px-2 py-2 text-sm">
              <option value="fixed">Discount ({currency})</option>
              <option value="percent">Discount (%)</option>
            </select>
            <input
              type="number" min="0" value={discountValue}
              onChange={(e) => setDiscountValue(Number(e.target.value))}
              className="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm"
            />
          </div>
          <div className="flex items-center gap-2">
            <label className="text-sm text-gray-600 w-28">Tax (%)</label>
            <input
              type="number" min="0" value={taxPercentage}
              onChange={(e) => setTaxPercentage(Number(e.target.value))}
              className="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm"
            />
          </div>
        </div>
        <div className="bg-gray-50 rounded-lg p-4 space-y-1.5 text-sm">
          <div className="flex justify-between"><span className="text-gray-500">Subtotal</span><span>{formatCurrency(totals.subtotal, currency)}</span></div>
          <div className="flex justify-between"><span className="text-gray-500">Discount</span><span>- {formatCurrency(totals.discount_amount, currency)}</span></div>
          <div className="flex justify-between"><span className="text-gray-500">Tax</span><span>+ {formatCurrency(totals.tax_amount, currency)}</span></div>
          <div className="flex justify-between font-semibold text-gray-900 text-base pt-1 border-t mt-1">
            <span>Total</span><span>{formatCurrency(totals.total, currency)}</span>
          </div>
        </div>
      </div>
    </div>
  );
}
