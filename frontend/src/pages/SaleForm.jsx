import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import api from '../api/client';
import ProductPicker from '../components/ProductPicker';
import CustomerPicker from '../components/CustomerPicker';
import CartLines from '../components/CartLines';
import { computeTotals } from '../utils/pricing';

export default function SaleForm() {
  const navigate = useNavigate();
  const [customer, setCustomer] = useState(null);
  const [items, setItems] = useState([]);
  const [discountType, setDiscountType] = useState('fixed');
  const [discountValue, setDiscountValue] = useState(0);
  const [taxPercentage, setTaxPercentage] = useState(0);
  const [paymentMethod, setPaymentMethod] = useState('cash');
  const [paymentStatus, setPaymentStatus] = useState('paid');
  const [paidAmount, setPaidAmount] = useState('');
  const [warrantyNote, setWarrantyNote] = useState('');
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
        product_id: product.id, product_name: product.name, quantity: 1, unit_price: Number(product.selling_price),
      }];
    });
  };

  const totals = computeTotals(items, discountType, discountValue, taxPercentage);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (items.length === 0) {
      setError('Add at least one product to the invoice.');
      return;
    }
    setSaving(true);
    setError('');
    try {
      const { data } = await api.post('/sales', {
        customer_id: customer?.id ?? null,
        items,
        discount_type: discountType,
        discount_value: discountValue,
        tax_percentage: taxPercentage,
        payment_method: paymentMethod,
        payment_status: paymentStatus,
        paid_amount: paymentStatus === 'unpaid' ? 0 : (paidAmount === '' ? totals.total : Number(paidAmount)),
        warranty_note: warrantyNote,
        notes,
      });
      navigate(`/sales/${data.data.id}`);
    } catch (err) {
      setError(err.response?.data?.message ?? 'Could not create the invoice.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="max-w-4xl mx-auto space-y-4">
      <h1 className="text-xl font-semibold text-gray-900">New Sale Invoice</h1>

      <form onSubmit={handleSubmit} className="space-y-4">
        {error && <p className="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{error}</p>}

        <div className="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Customer</label>
            <CustomerPicker customer={customer} onSelect={setCustomer} />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Add Products</label>
            <ProductPicker onAdd={addProduct} />
          </div>
        </div>

        <div className="bg-white rounded-xl border border-gray-200 p-5">
          <CartLines
            items={items} setItems={setItems}
            discountType={discountType} setDiscountType={setDiscountType}
            discountValue={discountValue} setDiscountValue={setDiscountValue}
            taxPercentage={taxPercentage} setTaxPercentage={setTaxPercentage}
          />
        </div>

        <div className="bg-white rounded-xl border border-gray-200 p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
            <select value={paymentMethod} onChange={(e) => setPaymentMethod(e.target.value)}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2">
              <option value="cash">Cash</option>
              <option value="card">Card</option>
              <option value="bank_transfer">Bank Transfer</option>
              <option value="credit">Credit</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
            <select value={paymentStatus} onChange={(e) => setPaymentStatus(e.target.value)}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2">
              <option value="paid">Paid in full</option>
              <option value="partial">Partially paid</option>
              <option value="unpaid">Unpaid (credit)</option>
            </select>
          </div>
          {paymentStatus === 'partial' && (
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Amount Paid Now</label>
              <input type="number" min="0" value={paidAmount} onChange={(e) => setPaidAmount(e.target.value)}
                className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
            </div>
          )}
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Warranty Note</label>
            <input value={warrantyNote} onChange={(e) => setWarrantyNote(e.target.value)}
              placeholder="e.g. 12 months warranty on parts"
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>
          <div className="sm:col-span-2">
            <label className="block text-sm font-medium text-gray-700 mb-1">Notes</label>
            <textarea rows={2} value={notes} onChange={(e) => setNotes(e.target.value)}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>
        </div>

        <div className="flex justify-end gap-3">
          <button type="button" onClick={() => navigate('/sales')} className="px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-lg">
            Cancel
          </button>
          <button type="submit" disabled={saving} className="px-5 py-2 text-sm font-medium text-white bg-brand-600 hover:bg-brand-700 disabled:opacity-60 rounded-lg">
            {saving ? 'Saving…' : 'Create Invoice'}
          </button>
        </div>
      </form>
    </div>
  );
}
