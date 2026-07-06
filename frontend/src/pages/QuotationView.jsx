import { useEffect, useRef, useState } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import { ArrowLeft, CheckCircle2 } from 'lucide-react';
import api from '../api/client';
import ExportButtons from '../components/ExportButtons';
import { formatCurrency, formatDate, formatDateTime } from '../utils/format';
import { assetUrl } from '../utils/url';

const statusOptions = ['draft', 'sent', 'approved', 'rejected', 'expired'];

export default function QuotationView() {
  const { id } = useParams();
  const navigate = useNavigate();
  const [quotation, setQuotation] = useState(null);
  const [settings, setSettings] = useState(null);
  const [converting, setConverting] = useState(false);
  const [error, setError] = useState('');
  const printRef = useRef(null);

  const load = () => api.get(`/quotations/${id}`).then((r) => setQuotation(r.data.data));

  useEffect(() => {
    load();
    api.get('/settings').then((r) => setSettings(r.data.data));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id]);

  const changeStatus = async (status) => {
    await api.put(`/quotations/${id}/status`, { status });
    load();
  };

  const convert = async () => {
    if (!window.confirm('Convert this quotation into a sales invoice? Stock will be deducted.')) return;
    setConverting(true);
    setError('');
    try {
      const { data } = await api.post(`/quotations/${id}/convert`, { payment_status: 'paid' });
      navigate(`/sales/${data.data.id}`);
    } catch (err) {
      setError(err.response?.data?.message ?? 'Could not convert this quotation.');
    } finally {
      setConverting(false);
    }
  };

  if (!quotation || !settings) return <p className="text-gray-500">Loading quotation…</p>;

  const currency = settings.currency ?? 'LKR';
  const canConvert = quotation.status !== 'converted';

  return (
    <div className="max-w-3xl mx-auto space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3 no-print">
        <Link to="/quotations" className="flex items-center gap-2 text-sm text-gray-500 hover:text-gray-800">
          <ArrowLeft size={16} /> Back to Quotations
        </Link>
        <div className="flex flex-wrap items-center gap-2">
          {quotation.status !== 'converted' && (
            <select value={quotation.status} onChange={(e) => changeStatus(e.target.value)}
              className="text-sm border border-gray-300 rounded-lg px-3 py-2 capitalize">
              {statusOptions.map((s) => <option key={s} value={s}>{s}</option>)}
            </select>
          )}
          {canConvert && (
            <button onClick={convert} disabled={converting}
              className="flex items-center gap-2 text-sm font-medium px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg disabled:opacity-60">
              <CheckCircle2 size={16} /> {converting ? 'Converting…' : 'Convert to Invoice'}
            </button>
          )}
          <ExportButtons targetRef={printRef} filename={quotation.quotation_no} />
        </div>
      </div>

      {error && <p className="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2 no-print">{error}</p>}

      <div ref={printRef} className="bg-white border border-gray-200 rounded-xl p-4 sm:p-8 print:border-0 print:rounded-none">
        <div className="flex items-start justify-between border-b pb-6 mb-6">
          <div className="flex items-center gap-3">
            {settings.logo_path && <img src={assetUrl(settings.logo_path)} alt="" className="w-14 h-14 object-contain" />}
            <div>
              <h2 className="text-lg font-bold text-gray-900">{settings.company_name}</h2>
              <p className="text-xs text-gray-500 max-w-xs">{settings.address}</p>
              <p className="text-xs text-gray-500">{[settings.phone, settings.email].filter(Boolean).join(' · ')}</p>
            </div>
          </div>
          <div className="text-right">
            <h1 className="text-2xl font-bold text-brand-700">QUOTATION</h1>
            <p className="text-sm text-gray-600 font-mono">{quotation.quotation_no}</p>
            <p className="text-xs text-gray-500 mt-1">{formatDateTime(quotation.quote_date)}</p>
          </div>
        </div>

        <div className="grid grid-cols-2 gap-6 mb-6">
          <div>
            <p className="text-xs font-semibold text-gray-400 uppercase mb-1">Prepared For</p>
            <p className="font-medium text-gray-900">{quotation.customer_name ?? 'Walk-in Customer'}</p>
            {quotation.customer_phone && <p className="text-sm text-gray-600">{quotation.customer_phone}</p>}
            {quotation.customer_address && <p className="text-sm text-gray-600">{quotation.customer_address}</p>}
          </div>
          <div className="text-right">
            <p className="text-xs font-semibold text-gray-400 uppercase mb-1">Details</p>
            <p className="text-sm text-gray-600">Prepared by: {quotation.created_by_name}</p>
            <p className="text-sm text-gray-600">Valid Until: {formatDate(quotation.valid_until)}</p>
            <p className="text-sm font-medium capitalize">{quotation.status}</p>
          </div>
        </div>

        <table className="w-full text-sm mb-6">
          <thead>
            <tr className="text-left text-gray-500 border-b">
              <th className="py-2 font-medium">#</th>
              <th className="py-2 font-medium">Product</th>
              <th className="py-2 font-medium text-right">Qty</th>
              <th className="py-2 font-medium text-right">Unit Price</th>
              <th className="py-2 font-medium text-right">Total</th>
            </tr>
          </thead>
          <tbody>
            {quotation.items.map((item, idx) => (
              <tr key={item.id} className="border-b last:border-0">
                <td className="py-2 text-gray-500">{idx + 1}</td>
                <td className="py-2 text-gray-800">{item.product_name}</td>
                <td className="py-2 text-right">{item.quantity}</td>
                <td className="py-2 text-right">{formatCurrency(item.unit_price, currency)}</td>
                <td className="py-2 text-right font-medium">{formatCurrency(item.line_total, currency)}</td>
              </tr>
            ))}
          </tbody>
        </table>

        <div className="flex justify-end mb-6">
          <div className="w-64 space-y-1.5 text-sm">
            <div className="flex justify-between"><span className="text-gray-500">Subtotal</span><span>{formatCurrency(quotation.subtotal, currency)}</span></div>
            <div className="flex justify-between"><span className="text-gray-500">Discount</span><span>- {formatCurrency(quotation.discount_amount, currency)}</span></div>
            <div className="flex justify-between"><span className="text-gray-500">Tax ({quotation.tax_percentage}%)</span><span>+ {formatCurrency(quotation.tax_amount, currency)}</span></div>
            <div className="flex justify-between font-semibold text-gray-900 text-base pt-1 border-t"><span>Total</span><span>{formatCurrency(quotation.total, currency)}</span></div>
          </div>
        </div>

        {quotation.notes && (
          <div className="mb-4 text-sm">
            <p className="font-semibold text-gray-700">Notes</p>
            <p className="text-gray-600">{quotation.notes}</p>
          </div>
        )}

        <div className="border-t pt-4 text-xs text-gray-500">
          <p className="font-semibold text-gray-700 mb-1">Terms & Conditions</p>
          {quotation.terms || settings.quotation_terms}
        </div>
      </div>
    </div>
  );
}
