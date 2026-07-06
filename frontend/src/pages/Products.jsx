import { useEffect, useState, useCallback } from 'react';
import { Plus, Search, Pencil, Trash2, PackagePlus, ImageOff, ScanLine } from 'lucide-react';
import api from '../api/client';
import Modal from '../components/Modal';
import Barcode from '../components/Barcode';
import BarcodeScannerModal from '../components/BarcodeScannerModal';
import { formatCurrency } from '../utils/format';
import { assetUrl } from '../utils/url';
import { useAuth } from '../context/AuthContext';

const emptyForm = {
  name: '', category_id: '', brand_id: '', model: '', processor: '', ram: '', storage: '',
  graphics: '', serial_number: '', imei: '', barcode: '', purchase_price: '', selling_price: '',
  warranty_months: '', supplier_id: '', stock_qty: '', min_stock_qty: '2', description: '',
};

export default function Products() {
  const { hasRole } = useAuth();
  const canManage = hasRole('admin', 'manager');

  const [products, setProducts] = useState([]);
  const [categories, setCategories] = useState([]);
  const [brands, setBrands] = useState([]);
  const [suppliers, setSuppliers] = useState([]);
  const [search, setSearch] = useState('');
  const [categoryFilter, setCategoryFilter] = useState('');
  const [lowStockOnly, setLowStockOnly] = useState(false);
  const [loading, setLoading] = useState(true);
  const [scannerOpen, setScannerOpen] = useState(false);

  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(emptyForm);
  const [imageFile, setImageFile] = useState(null);
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState('');

  const [adjustProduct, setAdjustProduct] = useState(null);
  const [adjustQty, setAdjustQty] = useState('');
  const [adjustReason, setAdjustReason] = useState('');

  const loadLookups = useCallback(() => {
    api.get('/categories').then((r) => setCategories(r.data.data));
    api.get('/brands').then((r) => setBrands(r.data.data));
    api.get('/suppliers').then((r) => setSuppliers(r.data.data));
  }, []);

  const loadProducts = useCallback(() => {
    setLoading(true);
    const params = {};
    if (search) params.search = search;
    if (categoryFilter) params.category_id = categoryFilter;
    if (lowStockOnly) params.low_stock = 1;
    api
      .get('/products', { params })
      .then((r) => setProducts(r.data.data))
      .finally(() => setLoading(false));
  }, [search, categoryFilter, lowStockOnly]);

  useEffect(loadLookups, [loadLookups]);
  useEffect(() => {
    const t = setTimeout(loadProducts, 250);
    return () => clearTimeout(t);
  }, [loadProducts]);

  const openCreate = () => {
    setEditing(null);
    setForm(emptyForm);
    setImageFile(null);
    setFormError('');
    setFormOpen(true);
  };

  const openEdit = (p) => {
    setEditing(p);
    setForm({
      name: p.name, category_id: p.category_id ?? '', brand_id: p.brand_id ?? '', model: p.model ?? '',
      processor: p.processor ?? '', ram: p.ram ?? '', storage: p.storage ?? '', graphics: p.graphics ?? '',
      serial_number: p.serial_number ?? '', imei: p.imei ?? '', barcode: p.barcode ?? '',
      purchase_price: p.purchase_price, selling_price: p.selling_price, warranty_months: p.warranty_months,
      supplier_id: p.supplier_id ?? '', stock_qty: p.stock_qty, min_stock_qty: p.min_stock_qty,
      description: p.description ?? '',
    });
    setImageFile(null);
    setFormError('');
    setFormOpen(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setFormError('');
    try {
      const fd = new FormData();
      Object.entries(form).forEach(([k, v]) => fd.append(k, v ?? ''));
      if (imageFile) fd.append('image', imageFile);

      if (editing) {
        await api.post(`/products/${editing.id}`, fd);
      } else {
        await api.post('/products', fd);
      }
      setFormOpen(false);
      loadProducts();
    } catch (err) {
      setFormError(err.response?.data?.message ?? 'Could not save product.');
    } finally {
      setSaving(false);
    }
  };

  const handleDeactivate = async (p) => {
    if (!window.confirm(`Deactivate "${p.name}"? It will be hidden from active listings.`)) return;
    await api.delete(`/products/${p.id}`);
    loadProducts();
  };

  const submitAdjust = async (e) => {
    e.preventDefault();
    if (!adjustQty) return;
    await api.post(`/products/${adjustProduct.id}/adjust-stock`, {
      change_qty: Number(adjustQty),
      reason: adjustReason || 'Manual adjustment',
    });
    setAdjustProduct(null);
    setAdjustQty('');
    setAdjustReason('');
    loadProducts();
  };

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-xl font-semibold text-gray-900">Products & Inventory</h1>
        {canManage && (
          <button
            onClick={openCreate}
            className="flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium px-4 py-2 rounded-lg"
          >
            <Plus size={16} /> Add Product
          </button>
        )}
      </div>

      <div className="bg-white rounded-xl border border-gray-200 p-4 flex flex-wrap gap-3 items-center">
        <div className="relative flex-1 min-w-[220px]">
          <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
          <input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Search by name, barcode, serial, IMEI…"
            className="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"
          />
        </div>
        <button type="button" onClick={() => setScannerOpen(true)} title="Scan barcode with camera"
          className="px-3 py-2 border border-gray-300 rounded-lg text-gray-500 hover:text-brand-600 hover:border-brand-300">
          <ScanLine size={16} />
        </button>
        <select
          value={categoryFilter}
          onChange={(e) => setCategoryFilter(e.target.value)}
          className="text-sm border border-gray-300 rounded-lg px-3 py-2"
        >
          <option value="">All Categories</option>
          {categories.map((c) => (
            <option key={c.id} value={c.id}>{c.name}</option>
          ))}
        </select>
        <label className="flex items-center gap-2 text-sm text-gray-600">
          <input type="checkbox" checked={lowStockOnly} onChange={(e) => setLowStockOnly(e.target.checked)} />
          Low stock only
        </label>
      </div>

      <BarcodeScannerModal
        open={scannerOpen}
        onClose={() => setScannerOpen(false)}
        onDetected={(code) => { setSearch(code); setScannerOpen(false); }}
      />

      <div className="bg-white rounded-xl border border-gray-200 overflow-x-auto">
        <table className="w-full text-sm">
          <thead>
            <tr className="text-left text-gray-500 border-b bg-gray-50">
              <th className="px-4 py-3 font-medium">Product</th>
              <th className="px-4 py-3 font-medium">Category / Brand</th>
              <th className="px-4 py-3 font-medium">Barcode</th>
              <th className="px-4 py-3 font-medium text-right">Cost</th>
              <th className="px-4 py-3 font-medium text-right">Price</th>
              <th className="px-4 py-3 font-medium text-right">Stock</th>
              {canManage && <th className="px-4 py-3 font-medium text-right">Actions</th>}
            </tr>
          </thead>
          <tbody>
            {products.map((p) => (
              <tr key={p.id} className="border-b last:border-0 align-middle">
                <td className="px-4 py-3">
                  <div className="flex items-center gap-3">
                    {p.image_path ? (
                      <img src={assetUrl(p.image_path)} alt="" className="w-10 h-10 rounded-lg object-cover border" />
                    ) : (
                      <div className="w-10 h-10 rounded-lg border flex items-center justify-center text-gray-300">
                        <ImageOff size={16} />
                      </div>
                    )}
                    <div>
                      <p className="font-medium text-gray-900">{p.name}</p>
                      <p className="text-xs text-gray-500">{[p.model, p.ram, p.storage].filter(Boolean).join(' · ')}</p>
                    </div>
                  </div>
                </td>
                <td className="px-4 py-3 text-gray-600">{[p.category_name, p.brand_name].filter(Boolean).join(' / ') || '-'}</td>
                <td className="px-4 py-3 text-gray-600 font-mono text-xs">{p.barcode}</td>
                <td className="px-4 py-3 text-right text-gray-600">{formatCurrency(p.purchase_price)}</td>
                <td className="px-4 py-3 text-right font-medium text-gray-900">{formatCurrency(p.selling_price)}</td>
                <td className="px-4 py-3 text-right">
                  <span className={p.stock_qty <= p.min_stock_qty ? 'text-red-600 font-semibold' : 'text-gray-800'}>
                    {p.stock_qty}
                  </span>
                </td>
                {canManage && (
                  <td className="px-4 py-3">
                    <div className="flex justify-end gap-2">
                      <button title="Adjust stock" onClick={() => setAdjustProduct(p)} className="text-gray-400 hover:text-brand-600">
                        <PackagePlus size={16} />
                      </button>
                      <button title="Edit" onClick={() => openEdit(p)} className="text-gray-400 hover:text-brand-600">
                        <Pencil size={16} />
                      </button>
                      <button title="Deactivate" onClick={() => handleDeactivate(p)} className="text-gray-400 hover:text-red-600">
                        <Trash2 size={16} />
                      </button>
                    </div>
                  </td>
                )}
              </tr>
            ))}
            {!loading && products.length === 0 && (
              <tr>
                <td colSpan={7} className="px-4 py-10 text-center text-gray-400">No products found.</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      <Modal title={editing ? 'Edit Product' : 'Add Product'} open={formOpen} onClose={() => setFormOpen(false)} width="max-w-3xl">
        <form onSubmit={handleSubmit} className="space-y-4">
          {formError && <p className="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{formError}</p>}

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Field label="Product Name *" value={form.name} onChange={(v) => setForm({ ...form, name: v })} required full />
            <SelectField label="Category" value={form.category_id} onChange={(v) => setForm({ ...form, category_id: v })}
              options={categories.map((c) => ({ value: c.id, label: c.name }))} />
            <SelectField label="Brand" value={form.brand_id} onChange={(v) => setForm({ ...form, brand_id: v })}
              options={brands.map((b) => ({ value: b.id, label: b.name }))} />
            <Field label="Model" value={form.model} onChange={(v) => setForm({ ...form, model: v })} />
            <Field label="Processor" value={form.processor} onChange={(v) => setForm({ ...form, processor: v })} />
            <Field label="RAM" value={form.ram} onChange={(v) => setForm({ ...form, ram: v })} />
            <Field label="Storage" value={form.storage} onChange={(v) => setForm({ ...form, storage: v })} />
            <Field label="Graphics" value={form.graphics} onChange={(v) => setForm({ ...form, graphics: v })} />
            <Field label="Serial Number" value={form.serial_number} onChange={(v) => setForm({ ...form, serial_number: v })} />
            <Field label="IMEI / Service Tag" value={form.imei} onChange={(v) => setForm({ ...form, imei: v })} />
            <Field label="Barcode (auto if blank)" value={form.barcode} onChange={(v) => setForm({ ...form, barcode: v })} />
            <SelectField label="Supplier" value={form.supplier_id} onChange={(v) => setForm({ ...form, supplier_id: v })}
              options={suppliers.map((s) => ({ value: s.id, label: s.name }))} />
            <Field label="Purchase Price (LKR)" type="number" value={form.purchase_price} onChange={(v) => setForm({ ...form, purchase_price: v })} />
            <Field label="Selling Price (LKR) *" type="number" value={form.selling_price} onChange={(v) => setForm({ ...form, selling_price: v })} required />
            <Field label="Warranty (months)" type="number" value={form.warranty_months} onChange={(v) => setForm({ ...form, warranty_months: v })} />
            {!editing && <Field label="Opening Stock Qty" type="number" value={form.stock_qty} onChange={(v) => setForm({ ...form, stock_qty: v })} />}
            <Field label="Minimum Stock Level" type="number" value={form.min_stock_qty} onChange={(v) => setForm({ ...form, min_stock_qty: v })} />
            <div className="sm:col-span-2">
              <label className="block text-sm font-medium text-gray-700 mb-1">Product Image</label>
              <input type="file" accept="image/*" onChange={(e) => setImageFile(e.target.files?.[0] ?? null)}
                className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
            </div>
            <div className="sm:col-span-2">
              <label className="block text-sm font-medium text-gray-700 mb-1">Description</label>
              <textarea rows={3} value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })}
                className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
            </div>
          </div>

          {editing?.barcode && (
            <div className="border rounded-lg p-3 flex justify-center bg-gray-50">
              <Barcode value={editing.barcode} />
            </div>
          )}

          <div className="flex justify-end gap-3 pt-2">
            <button type="button" onClick={() => setFormOpen(false)} className="px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-lg">
              Cancel
            </button>
            <button type="submit" disabled={saving} className="px-4 py-2 text-sm font-medium text-white bg-brand-600 hover:bg-brand-700 disabled:opacity-60 rounded-lg">
              {saving ? 'Saving…' : 'Save Product'}
            </button>
          </div>
        </form>
      </Modal>

      <Modal title={`Adjust Stock — ${adjustProduct?.name ?? ''}`} open={!!adjustProduct} onClose={() => setAdjustProduct(null)}>
        <form onSubmit={submitAdjust} className="space-y-4">
          <p className="text-sm text-gray-500">Current stock: <strong>{adjustProduct?.stock_qty}</strong></p>
          <Field label="Change quantity (use negative to decrease)" type="number" value={adjustQty} onChange={setAdjustQty} required />
          <Field label="Reason" value={adjustReason} onChange={setAdjustReason} placeholder="e.g. Stock count correction" />
          <div className="flex justify-end gap-3">
            <button type="button" onClick={() => setAdjustProduct(null)} className="px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-lg">
              Cancel
            </button>
            <button type="submit" className="px-4 py-2 text-sm font-medium text-white bg-brand-600 hover:bg-brand-700 rounded-lg">
              Apply
            </button>
          </div>
        </form>
      </Modal>
    </div>
  );
}

function Field({ label, value, onChange, type = 'text', required, full, placeholder }) {
  return (
    <div className={full ? 'sm:col-span-2' : ''}>
      <label className="block text-sm font-medium text-gray-700 mb-1">{label}</label>
      <input
        type={type}
        required={required}
        value={value}
        placeholder={placeholder}
        onChange={(e) => onChange(e.target.value)}
        className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
      />
    </div>
  );
}

function SelectField({ label, value, onChange, options }) {
  return (
    <div>
      <label className="block text-sm font-medium text-gray-700 mb-1">{label}</label>
      <select
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
      >
        <option value="">—</option>
        {options.map((o) => (
          <option key={o.value} value={o.value}>{o.label}</option>
        ))}
      </select>
    </div>
  );
}
