import { useEffect, useState, useCallback } from 'react';
import { useNavigate } from 'react-router-dom';
import { Plus, Search, Trash2, Receipt as ReceiptIcon } from 'lucide-react';
import api from '../api/client';
import Modal from '../components/Modal';
import { formatCurrency, formatDate } from '../utils/format';
import { useAuth } from '../context/AuthContext';

export default function Expenses() {
  const navigate = useNavigate();
  const { hasRole } = useAuth();
  const canDelete = hasRole('admin', 'manager');

  const [expenses, setExpenses] = useState([]);
  const [categories, setCategories] = useState([]);
  const [search, setSearch] = useState('');
  const [categoryId, setCategoryId] = useState('');
  const [loading, setLoading] = useState(true);

  const [formOpen, setFormOpen] = useState(false);
  const [form, setForm] = useState({
    category_id: '', expense_date: new Date().toISOString().slice(0, 10), amount: '',
    payment_method: 'cash', description: '',
  });
  const [newCategoryName, setNewCategoryName] = useState('');
  const [attachment, setAttachment] = useState(null);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const loadCategories = useCallback(() => {
    api.get('/expense-categories').then((r) => setCategories(r.data.data));
  }, []);

  const load = useCallback(() => {
    setLoading(true);
    const params = {};
    if (search) params.search = search;
    if (categoryId) params.category_id = categoryId;
    api.get('/expenses', { params }).then((r) => setExpenses(r.data.data)).finally(() => setLoading(false));
  }, [search, categoryId]);

  useEffect(loadCategories, [loadCategories]);
  useEffect(() => {
    const t = setTimeout(load, 250);
    return () => clearTimeout(t);
  }, [load]);

  const openCreate = () => {
    setForm({ category_id: '', expense_date: new Date().toISOString().slice(0, 10), amount: '', payment_method: 'cash', description: '' });
    setAttachment(null);
    setNewCategoryName('');
    setError('');
    setFormOpen(true);
  };

  const addCategory = async () => {
    if (!newCategoryName.trim()) return;
    const { data } = await api.post('/expense-categories', { name: newCategoryName.trim() });
    await loadCategories();
    setForm((f) => ({ ...f, category_id: data.data.id }));
    setNewCategoryName('');
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    try {
      const fd = new FormData();
      Object.entries(form).forEach(([k, v]) => fd.append(k, v ?? ''));
      if (attachment) fd.append('attachment', attachment);
      const { data } = await api.post('/expenses', fd);
      setFormOpen(false);
      load();
      navigate(`/expenses/${data.data.id}`);
    } catch (err) {
      setError(err.response?.data?.message ?? 'Could not save expense.');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (exp) => {
    if (!window.confirm(`Delete expense ${exp.expense_no}?`)) return;
    await api.delete(`/expenses/${exp.id}`);
    load();
  };

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-xl font-semibold text-gray-900">Expenses</h1>
        <button onClick={openCreate} className="flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
          <Plus size={16} /> Add Expense
        </button>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 p-4 flex flex-wrap gap-3">
        <div className="relative flex-1 min-w-[220px]">
          <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
          <input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Search expense number or description…"
            className="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"
          />
        </div>
        <select value={categoryId} onChange={(e) => setCategoryId(e.target.value)} className="text-sm border border-gray-300 rounded-lg px-3 py-2">
          <option value="">All Categories</option>
          {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
        </select>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 overflow-x-auto">
        <table className="w-full text-sm">
          <thead>
            <tr className="text-left text-gray-500 border-b bg-gray-50">
              <th className="px-4 py-3 font-medium">Voucher #</th>
              <th className="px-4 py-3 font-medium">Category</th>
              <th className="px-4 py-3 font-medium">Date</th>
              <th className="px-4 py-3 font-medium">Description</th>
              <th className="px-4 py-3 font-medium">Method</th>
              <th className="px-4 py-3 font-medium text-right">Amount</th>
              <th className="px-4 py-3 font-medium text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            {expenses.map((exp) => (
              <tr key={exp.id} className="border-b last:border-0 hover:bg-gray-50">
                <td className="px-4 py-3 font-medium text-brand-700 cursor-pointer" onClick={() => navigate(`/expenses/${exp.id}`)}>{exp.expense_no}</td>
                <td className="px-4 py-3 text-gray-600">{exp.category_name ?? '-'}</td>
                <td className="px-4 py-3 text-gray-600">{formatDate(exp.expense_date)}</td>
                <td className="px-4 py-3 text-gray-600 max-w-xs truncate">{exp.description ?? '-'}</td>
                <td className="px-4 py-3 text-gray-600 capitalize">{exp.payment_method.replace('_', ' ')}</td>
                <td className="px-4 py-3 text-right font-medium text-gray-900">{formatCurrency(exp.amount)}</td>
                <td className="px-4 py-3">
                  <div className="flex justify-end gap-2">
                    <button title="View voucher" onClick={() => navigate(`/expenses/${exp.id}`)} className="text-gray-400 hover:text-brand-600"><ReceiptIcon size={16} /></button>
                    {canDelete && (
                      <button title="Delete" onClick={() => handleDelete(exp)} className="text-gray-400 hover:text-red-600"><Trash2 size={16} /></button>
                    )}
                  </div>
                </td>
              </tr>
            ))}
            {!loading && expenses.length === 0 && (
              <tr><td colSpan={7} className="px-4 py-10 text-center text-gray-400">No expenses recorded yet.</td></tr>
            )}
          </tbody>
        </table>
      </div>

      <Modal title="Add Expense" open={formOpen} onClose={() => setFormOpen(false)}>
        <form onSubmit={handleSubmit} className="space-y-4">
          {error && <p className="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{error}</p>}

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Category</label>
            <div className="flex gap-2">
              <select value={form.category_id} onChange={(e) => setForm({ ...form, category_id: e.target.value })}
                className="flex-1 text-sm border border-gray-300 rounded-lg px-3 py-2">
                <option value="">Select category</option>
                {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
              </select>
            </div>
            <div className="flex gap-2 mt-2">
              <input value={newCategoryName} onChange={(e) => setNewCategoryName(e.target.value)}
                placeholder="Or add a custom category"
                className="flex-1 text-sm border border-gray-300 rounded-lg px-3 py-2" />
              <button type="button" onClick={addCategory} className="text-sm px-3 py-2 border border-gray-300 rounded-lg text-gray-600 hover:bg-gray-50">Add</button>
            </div>
          </div>

          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Date</label>
              <input type="date" required value={form.expense_date} onChange={(e) => setForm({ ...form, expense_date: e.target.value })}
                className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Amount (LKR)</label>
              <input type="number" min="0" required value={form.amount} onChange={(e) => setForm({ ...form, amount: e.target.value })}
                className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
            </div>
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
            <select value={form.payment_method} onChange={(e) => setForm({ ...form, payment_method: e.target.value })}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2">
              <option value="cash">Cash</option>
              <option value="card">Card</option>
              <option value="bank_transfer">Bank Transfer</option>
              <option value="credit">Credit</option>
            </select>
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <textarea rows={2} value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Receipt Attachment</label>
            <input type="file" accept="image/*,application/pdf" onChange={(e) => setAttachment(e.target.files?.[0] ?? null)}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>

          <div className="flex justify-end gap-3 pt-2">
            <button type="button" onClick={() => setFormOpen(false)} className="px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-lg">Cancel</button>
            <button type="submit" disabled={saving} className="px-4 py-2 text-sm font-medium text-white bg-brand-600 hover:bg-brand-700 disabled:opacity-60 rounded-lg">
              {saving ? 'Saving…' : 'Save Expense'}
            </button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
