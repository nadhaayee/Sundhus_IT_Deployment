import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Trash2 } from 'lucide-react';
import api from '../api/client';
import ProductPicker from '../components/ProductPicker';
import SupplierPicker from '../components/SupplierPicker';
import { formatCurrency } from '../utils/format';
import { computeTotals } from '../utils/pricing';

export default function PurchaseForm() {
  const navigate = useNavigate();
  const [supplier, setSupplier] = useState(null);
  const [supplierInvoiceNo, setSupplierInvoiceNo] = useState('');
  const [items, setItems] = useState([]);
  const [taxPercentage, setTaxPercentage] = useState(0);
  const [paymentStatus, setPaymentStatus] = useState('unpaid');
  const [paidAmount, setPaidAmount] = useState('');
  const [notes, setNotes] = useState('');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const addProduct = (product) => {
    setItems((prev) => {
      const existing = prev.find((i) => i.product_id === product.id);
      if (existing) {
        return prev.map((i) => (i.product_id === product.id ? { ...i, quantity: i.quantity + 1 } : i));
      }
      return [...prev, {
        product_id: product.id, product_name: product.name, quantity: 1, unit_cost: Number(product.purchase_price),
      }];
    });
  };

  const updateItem = (idx, field, value) => {
    const next = [...items];
    next[idx] = { ...next[idx], [field]: value };
    setItems(next);
  };
  const removeItem = (idx) => setItems(items.filter((_, i) => i !== idx));

  const totals = computeTotals(
    items.map((i) => ({ quantity: i.quantity, unit_price: i.unit_cost })),
    'fixed', 0, taxPercentage
  );

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (items.length === 0) {
      setError('Add at least one product to the purchase.');
      return;
    }
    setSaving(true);
    setError('');
    try {
      const { data } = await api.post('/purchases', {
        supplier_id: supplier?.id ?? null,
        supplier_invoice_no: supplierInvoiceNo,
        items,
        tax_percentage: taxPercentage,
        payment_status: paymentStatus,
        paid_amount: paymentStatus === 'unpaid' ? 0 : (paidAmount === '' ? totals.total : Number(paidAmount)),
        notes,
      });
      navigate(`/purchases/${data.data.id}`);
    } catch (err) {
      setError(err.response?.data?.message ?? 'Could not create the purchase.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="max-w-4xl mx-auto space-y-4">
      <h1 className="text-xl font-semibold text-gray-900">New Purchase</h1>

      <form onSubmit={handleSubmit} className="space-y-4">
        {error && <p className="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{error}</p>}

        <div className="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Supplier</label>
              <SupplierPicker supplier={supplier} onSelect={setSupplier} />
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Supplier Invoice No.</label>
              <input value={supplierInvoiceNo} onChange={(e) => setSupplierInvoiceNo(e.target.value)}
                className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2.5" />
            </div>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Add Products</label>
            <ProductPicker onAdd={addProduct} />
          </div>
        </div>

        <div className="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
          <div className="border rounded-lg overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-left text-gray-500 border-b bg-gray-50">
                  <th className="px-3 py-2 font-medium">Product</th>
                  <th className="px-3 py-2 font-medium w-24">Qty</th>
                  <th className="px-3 py-2 font-medium w-36">Unit Cost</th>
                  <th className="px-3 py-2 font-medium w-36 text-right">Line Total</th>
                  <th className="px-3 py-2 w-10" />
                </tr>
              </thead>
              <tbody>
                {items.map((item, idx) => (
                  <tr key={idx} className="border-b last:border-0">
                    <td className="px-3 py-2 text-gray-800">{item.product_name}</td>
                    <td className="px-3 py-2">
                      <input type="number" min="1" value={item.quantity}
                        onChange={(e) => updateItem(idx, 'quantity', Number(e.target.value))}
                        className="w-full border border-gray-300 rounded px-2 py-1 text-sm" />
                    </td>
                    <td className="px-3 py-2">
                      <input type="number" min="0" value={item.unit_cost}
                        onChange={(e) => updateItem(idx, 'unit_cost', Number(e.target.value))}
                        className="w-full border border-gray-300 rounded px-2 py-1 text-sm" />
                    </td>
                    <td className="px-3 py-2 text-right font-medium">{formatCurrency(item.quantity * item.unit_cost)}</td>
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
            <div className="flex items-center gap-2">
              <label className="text-sm text-gray-600 w-28">Tax (%)</label>
              <input type="number" min="0" value={taxPercentage} onChange={(e) => setTaxPercentage(Number(e.target.value))}
                className="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm" />
            </div>
            <div className="bg-gray-50 rounded-lg p-4 space-y-1.5 text-sm">
              <div className="flex justify-between"><span className="text-gray-500">Subtotal</span><span>{formatCurrency(totals.subtotal)}</span></div>
              <div className="flex justify-between"><span className="text-gray-500">Tax</span><span>+ {formatCurrency(totals.tax_amount)}</span></div>
              <div className="flex justify-between font-semibold text-gray-900 text-base pt-1 border-t mt-1"><span>Total</span><span>{formatCurrency(totals.total)}</span></div>
            </div>
          </div>
        </div>

        <div className="bg-white rounded-xl border border-gray-200 p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
            <select value={paymentStatus} onChange={(e) => setPaymentStatus(e.target.value)}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2">
              <option value="unpaid">Unpaid</option>
              <option value="partial">Partially paid</option>
              <option value="paid">Paid in full</option>
            </select>
          </div>
          {paymentStatus === 'partial' && (
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Amount Paid Now</label>
              <input type="number" min="0" value={paidAmount} onChange={(e) => setPaidAmount(e.target.value)}
                className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
            </div>
          )}
          <div className="sm:col-span-2">
            <label className="block text-sm font-medium text-gray-700 mb-1">Notes</label>
            <textarea rows={2} value={notes} onChange={(e) => setNotes(e.target.value)}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>
        </div>

        <div className="flex justify-end gap-3">
          <button type="button" onClick={() => navigate('/purchases')} className="px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-lg">
            Cancel
          </button>
          <button type="submit" disabled={saving} className="px-5 py-2 text-sm font-medium text-white bg-brand-600 hover:bg-brand-700 disabled:opacity-60 rounded-lg">
            {saving ? 'Saving…' : 'Record Purchase'}
          </button>
        </div>
      </form>
    </div>
  );
}
