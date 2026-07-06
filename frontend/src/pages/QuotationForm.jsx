import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import api from '../api/client';
import ProductPicker from '../components/ProductPicker';
import CustomerPicker from '../components/CustomerPicker';
import CartLines from '../components/CartLines';

const defaultValidUntil = () => {
  const d = new Date();
  d.setDate(d.getDate() + 14);
  return d.toISOString().slice(0, 10);
};

export default function QuotationForm() {
  const navigate = useNavigate();
  const [customer, setCustomer] = useState(null);
  const [items, setItems] = useState([]);
  const [discountType, setDiscountType] = useState('fixed');
  const [discountValue, setDiscountValue] = useState(0);
  const [taxPercentage, setTaxPercentage] = useState(0);
  const [validUntil, setValidUntil] = useState(defaultValidUntil());
  const [notes, setNotes] = useState('');
  const [terms, setTerms] = useState('');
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

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (items.length === 0) {
      setError('Add at least one product to the quotation.');
      return;
    }
    setSaving(true);
    setError('');
    try {
      const { data } = await api.post('/quotations', {
        customer_id: customer?.id ?? null,
        items,
        discount_type: discountType,
        discount_value: discountValue,
        tax_percentage: taxPercentage,
        valid_until: validUntil,
        status: 'draft',
        notes,
        terms,
      });
      navigate(`/quotations/${data.data.id}`);
    } catch (err) {
      setError(err.response?.data?.message ?? 'Could not create the quotation.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="max-w-4xl mx-auto space-y-4">
      <h1 className="text-xl font-semibold text-gray-900">New Quotation</h1>

      <form onSubmit={handleSubmit} className="space-y-4">
        {error && <p className="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{error}</p>}

        <div className="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Customer</label>
            <CustomerPicker customer={customer} onSelect={setCustomer} />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Valid Until</label>
            <input type="date" value={validUntil} onChange={(e) => setValidUntil(e.target.value)}
              className="w-full sm:w-56 text-sm border border-gray-300 rounded-lg px-3 py-2" />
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

        <div className="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Notes</label>
            <textarea rows={2} value={notes} onChange={(e) => setNotes(e.target.value)}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Terms & Conditions</label>
            <textarea rows={2} value={terms} onChange={(e) => setTerms(e.target.value)}
              placeholder="Leave blank to use the default quotation terms from Settings"
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>
        </div>

        <div className="flex justify-end gap-3">
          <button type="button" onClick={() => navigate('/quotations')} className="px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-lg">
            Cancel
          </button>
          <button type="submit" disabled={saving} className="px-5 py-2 text-sm font-medium text-white bg-brand-600 hover:bg-brand-700 disabled:opacity-60 rounded-lg">
            {saving ? 'Saving…' : 'Create Quotation'}
          </button>
        </div>
      </form>
    </div>
  );
}
