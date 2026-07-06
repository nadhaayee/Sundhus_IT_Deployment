import { useEffect, useState } from 'react';
import { Download, Upload, Save } from 'lucide-react';
import api from '../api/client';
import { assetUrl } from '../utils/url';

export default function Settings() {
  const [form, setForm] = useState(null);
  const [logoFile, setLogoFile] = useState(null);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [restoring, setRestoring] = useState(false);
  const [restoreFile, setRestoreFile] = useState(null);

  useEffect(() => {
    api.get('/settings').then((r) => setForm(r.data.data));
  }, []);

  const set = (field, value) => setForm((f) => ({ ...f, [field]: value }));

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setMessage('');
    setError('');
    try {
      const fd = new FormData();
      Object.entries(form).forEach(([k, v]) => {
        if (['id', 'logo_path', 'updated_at'].includes(k)) return;
        fd.append(k, v ?? '');
      });
      if (logoFile) fd.append('logo', logoFile);
      await api.post('/settings', fd);
      setMessage('Settings saved successfully.');
      const { data } = await api.get('/settings');
      setForm(data.data);
      setLogoFile(null);
    } catch (err) {
      setError(err.response?.data?.message ?? 'Could not save settings.');
    } finally {
      setSaving(false);
    }
  };

  const downloadBackup = async () => {
    const res = await api.get('/backup/export', { responseType: 'blob' });
    const url = URL.createObjectURL(res.data);
    const link = document.createElement('a');
    link.href = url;
    link.download = `sundhus_it_backup_${new Date().toISOString().slice(0, 10)}.sql`;
    link.click();
    URL.revokeObjectURL(url);
  };

  const restoreBackup = async (e) => {
    e.preventDefault();
    if (!restoreFile) return;
    if (!window.confirm('This will overwrite all current data with the uploaded backup. Continue?')) return;
    setRestoring(true);
    setError('');
    try {
      const fd = new FormData();
      fd.append('backup', restoreFile);
      await api.post('/backup/restore', fd);
      setMessage('Database restored successfully. Please refresh the page.');
    } catch (err) {
      setError(err.response?.data?.message ?? 'Restore failed.');
    } finally {
      setRestoring(false);
    }
  };

  if (!form) return <p className="text-gray-500">Loading settings…</p>;

  return (
    <div className="max-w-3xl mx-auto space-y-4">
      <h1 className="text-xl font-semibold text-gray-900">Settings</h1>

      {message && <p className="text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-3 py-2">{message}</p>}
      {error && <p className="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{error}</p>}

      <form onSubmit={handleSubmit} className="space-y-4">
        <section className="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
          <h2 className="font-semibold text-gray-900">Company Information</h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Field label="Company Name" value={form.company_name} onChange={(v) => set('company_name', v)} full />
            <Field label="Address" value={form.address ?? ''} onChange={(v) => set('address', v)} full />
            <Field label="Phone" value={form.phone ?? ''} onChange={(v) => set('phone', v)} />
            <Field label="Phone 2" value={form.phone2 ?? ''} onChange={(v) => set('phone2', v)} />
            <Field label="Email" type="email" value={form.email ?? ''} onChange={(v) => set('email', v)} />
            <Field label="Website" value={form.website ?? ''} onChange={(v) => set('website', v)} />
            <Field label="Business Hours" value={form.business_hours ?? ''} onChange={(v) => set('business_hours', v)} full />
            <div className="sm:col-span-2">
              <label className="block text-sm font-medium text-gray-700 mb-1">Logo</label>
              <div className="flex items-center gap-3">
                {form.logo_path && <img src={assetUrl(form.logo_path)} alt="Logo" className="w-12 h-12 object-contain border rounded" />}
                <input type="file" accept="image/*" onChange={(e) => setLogoFile(e.target.files?.[0] ?? null)}
                  className="text-sm border border-gray-300 rounded-lg px-3 py-2" />
              </div>
            </div>
          </div>
        </section>

        <section className="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
          <h2 className="font-semibold text-gray-900">Finance & Numbering</h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Field label="Currency" value={form.currency} onChange={(v) => set('currency', v)} />
            <Field label="Default Tax (%)" type="number" value={form.tax_percentage} onChange={(v) => set('tax_percentage', v)} />
            <Field label="Low Stock Threshold" type="number" value={form.low_stock_threshold} onChange={(v) => set('low_stock_threshold', v)} />
            <Field label="Invoice Prefix" value={form.invoice_prefix} onChange={(v) => set('invoice_prefix', v)} />
            <Field label="Quotation Prefix" value={form.quotation_prefix} onChange={(v) => set('quotation_prefix', v)} />
            <Field label="Purchase Prefix" value={form.purchase_prefix} onChange={(v) => set('purchase_prefix', v)} />
            <Field label="Expense Prefix" value={form.expense_prefix} onChange={(v) => set('expense_prefix', v)} />
          </div>
        </section>

        <section className="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
          <h2 className="font-semibold text-gray-900">Document Text</h2>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Invoice Footer</label>
            <textarea rows={2} value={form.invoice_footer ?? ''} onChange={(e) => set('invoice_footer', e.target.value)}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Quotation Terms & Conditions</label>
            <textarea rows={2} value={form.quotation_terms ?? ''} onChange={(e) => set('quotation_terms', e.target.value)}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>
        </section>

        <div className="flex justify-end">
          <button type="submit" disabled={saving} className="flex items-center gap-2 px-5 py-2 text-sm font-medium text-white bg-brand-600 hover:bg-brand-700 disabled:opacity-60 rounded-lg">
            <Save size={16} /> {saving ? 'Saving…' : 'Save Settings'}
          </button>
        </div>
      </form>

      <section className="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
        <h2 className="font-semibold text-gray-900">Backup & Restore</h2>
        <div className="flex flex-wrap gap-3 items-center">
          <button onClick={downloadBackup} className="flex items-center gap-2 text-sm font-medium px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
            <Download size={16} /> Download Backup (.sql)
          </button>
        </div>
        <form onSubmit={restoreBackup} className="flex flex-wrap gap-3 items-center pt-2 border-t">
          <input type="file" accept=".sql" onChange={(e) => setRestoreFile(e.target.files?.[0] ?? null)}
            className="text-sm border border-gray-300 rounded-lg px-3 py-2" />
          <button type="submit" disabled={!restoreFile || restoring}
            className="flex items-center gap-2 text-sm font-medium px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg disabled:opacity-50">
            <Upload size={16} /> {restoring ? 'Restoring…' : 'Restore from Backup'}
          </button>
          <p className="text-xs text-gray-400 w-full">Warning: restoring will overwrite all current data.</p>
        </form>
      </section>
    </div>
  );
}

function Field({ label, value, onChange, type = 'text', full }) {
  return (
    <div className={full ? 'sm:col-span-2' : ''}>
      <label className="block text-sm font-medium text-gray-700 mb-1">{label}</label>
      <input
        type={type}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
      />
    </div>
  );
}
