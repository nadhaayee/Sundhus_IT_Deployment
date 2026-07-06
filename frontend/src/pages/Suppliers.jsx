import { useEffect, useState, useCallback } from 'react';
import { Plus, Search, Pencil, Trash2, History } from 'lucide-react';
import api from '../api/client';
import Modal from '../components/Modal';
import { formatCurrency, formatDate } from '../utils/format';
import { useAuth } from '../context/AuthContext';

const emptyForm = { name: '', contact_person: '', phone: '', email: '', address: '', opening_balance: '0', notes: '' };

export default function Suppliers() {
  const { hasRole } = useAuth();
  const canManage = hasRole('admin', 'manager');

  const [suppliers, setSuppliers] = useState([]);
  const [search, setSearch] = useState('');
  const [loading, setLoading] = useState(true);

  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(emptyForm);
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState('');

  const [history, setHistory] = useState(null);

  const load = useCallback(() => {
    setLoading(true);
    api
      .get('/suppliers', { params: search ? { search } : {} })
      .then((r) => setSuppliers(r.data.data))
      .finally(() => setLoading(false));
  }, [search]);

  useEffect(() => {
    const t = setTimeout(load, 250);
    return () => clearTimeout(t);
  }, [load]);

  const openCreate = () => {
    setEditing(null);
    setForm(emptyForm);
    setFormError('');
    setFormOpen(true);
  };

  const openEdit = (s) => {
    setEditing(s);
    setForm({
      name: s.name, contact_person: s.contact_person ?? '', phone: s.phone ?? '', email: s.email ?? '',
      address: s.address ?? '', opening_balance: s.opening_balance, notes: s.notes ?? '',
    });
    setFormError('');
    setFormOpen(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setFormError('');
    try {
      if (editing) {
        await api.put(`/suppliers/${editing.id}`, form);
      } else {
        await api.post('/suppliers', form);
      }
      setFormOpen(false);
      load();
    } catch (err) {
      setFormError(err.response?.data?.message ?? 'Could not save supplier.');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (s) => {
    if (!window.confirm(`Delete supplier "${s.name}"?`)) return;
    await api.delete(`/suppliers/${s.id}`);
    load();
  };

  const viewHistory = async (s) => {
    const { data } = await api.get(`/suppliers/${s.id}`);
    setHistory(data.data);
  };

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-xl font-semibold text-gray-900">Suppliers</h1>
        {canManage && (
          <button onClick={openCreate} className="flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            <Plus size={16} /> Add Supplier
          </button>
        )}
      </div>

      <div className="bg-white rounded-xl border border-gray-200 p-4">
        <div className="relative max-w-sm">
          <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
          <input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Search by name, phone, contact…"
            className="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"
          />
        </div>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 overflow-x-auto">
        <table className="w-full text-sm">
          <thead>
            <tr className="text-left text-gray-500 border-b bg-gray-50">
              <th className="px-4 py-3 font-medium">Supplier</th>
              <th className="px-4 py-3 font-medium">Contact</th>
              <th className="px-4 py-3 font-medium text-right">Purchases</th>
              <th className="px-4 py-3 font-medium text-right">Purchased Value</th>
              <th className="px-4 py-3 font-medium text-right">Outstanding</th>
              {canManage && <th className="px-4 py-3 font-medium text-right">Actions</th>}
            </tr>
          </thead>
          <tbody>
            {suppliers.map((s) => (
              <tr key={s.id} className="border-b last:border-0">
                <td className="px-4 py-3 font-medium text-gray-900">{s.name}</td>
                <td className="px-4 py-3 text-gray-600">{[s.contact_person, s.phone].filter(Boolean).join(' · ') || '-'}</td>
                <td className="px-4 py-3 text-right text-gray-600">{s.total_purchases}</td>
                <td className="px-4 py-3 text-right text-gray-900">{formatCurrency(s.total_purchased_value)}</td>
                <td className="px-4 py-3 text-right">
                  <span className={Number(s.outstanding_balance) > 0 ? 'text-red-600 font-semibold' : 'text-gray-800'}>
                    {formatCurrency(s.outstanding_balance)}
                  </span>
                </td>
                {canManage && (
                  <td className="px-4 py-3">
                    <div className="flex justify-end gap-2">
                      <button title="Purchase history" onClick={() => viewHistory(s)} className="text-gray-400 hover:text-brand-600"><History size={16} /></button>
                      <button title="Edit" onClick={() => openEdit(s)} className="text-gray-400 hover:text-brand-600"><Pencil size={16} /></button>
                      <button title="Delete" onClick={() => handleDelete(s)} className="text-gray-400 hover:text-red-600"><Trash2 size={16} /></button>
                    </div>
                  </td>
                )}
              </tr>
            ))}
            {!loading && suppliers.length === 0 && (
              <tr><td colSpan={6} className="px-4 py-10 text-center text-gray-400">No suppliers found.</td></tr>
            )}
          </tbody>
        </table>
      </div>

      <Modal title={editing ? 'Edit Supplier' : 'Add Supplier'} open={formOpen} onClose={() => setFormOpen(false)}>
        <form onSubmit={handleSubmit} className="space-y-4">
          {formError && <p className="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{formError}</p>}
          <Field label="Supplier Name *" value={form.name} onChange={(v) => setForm({ ...form, name: v })} required />
          <Field label="Contact Person" value={form.contact_person} onChange={(v) => setForm({ ...form, contact_person: v })} />
          <Field label="Phone" value={form.phone} onChange={(v) => setForm({ ...form, phone: v })} />
          <Field label="Email" type="email" value={form.email} onChange={(v) => setForm({ ...form, email: v })} />
          <Field label="Address" value={form.address} onChange={(v) => setForm({ ...form, address: v })} />
          <Field label="Opening Balance (LKR)" type="number" value={form.opening_balance} onChange={(v) => setForm({ ...form, opening_balance: v })} />
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Notes</label>
            <textarea rows={2} value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>
          <div className="flex justify-end gap-3 pt-2">
            <button type="button" onClick={() => setFormOpen(false)} className="px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-lg">Cancel</button>
            <button type="submit" disabled={saving} className="px-4 py-2 text-sm font-medium text-white bg-brand-600 hover:bg-brand-700 disabled:opacity-60 rounded-lg">
              {saving ? 'Saving…' : 'Save'}
            </button>
          </div>
        </form>
      </Modal>

      <Modal title={`Purchase History — ${history?.name ?? ''}`} open={!!history} onClose={() => setHistory(null)}>
        {history?.purchase_history?.length ? (
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-gray-500 border-b">
                <th className="pb-2 font-medium">Purchase #</th>
                <th className="pb-2 font-medium">Date</th>
                <th className="pb-2 font-medium text-right">Total</th>
                <th className="pb-2 font-medium text-right">Paid</th>
              </tr>
            </thead>
            <tbody>
              {history.purchase_history.map((p) => (
                <tr key={p.id} className="border-b last:border-0">
                  <td className="py-2 font-medium">{p.purchase_no}</td>
                  <td className="py-2 text-gray-600">{formatDate(p.purchase_date)}</td>
                  <td className="py-2 text-right">{formatCurrency(p.total)}</td>
                  <td className="py-2 text-right">{formatCurrency(p.paid_amount)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : (
          <p className="text-sm text-gray-500">No previous purchases.</p>
        )}
      </Modal>
    </div>
  );
}

function Field({ label, value, onChange, type = 'text', required }) {
  return (
    <div>
      <label className="block text-sm font-medium text-gray-700 mb-1">{label}</label>
      <input
        type={type}
        required={required}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
      />
    </div>
  );
}
