import { useEffect, useRef, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { ArrowLeft, Wallet } from 'lucide-react';
import api from '../api/client';
import Modal from '../components/Modal';
import ExportButtons from '../components/ExportButtons';
import { formatCurrency, formatDateTime } from '../utils/format';
import { assetUrl } from '../utils/url';

export default function SaleInvoice() {
  const { id } = useParams();
  const [sale, setSale] = useState(null);
  const [settings, setSettings] = useState(null);
  const [payOpen, setPayOpen] = useState(false);
  const [payAmount, setPayAmount] = useState('');
  const printRef = useRef(null);

  const load = () => {
    api.get(`/sales/${id}`).then((r) => setSale(r.data.data));
  };

  useEffect(() => {
    load();
    api.get('/settings').then((r) => setSettings(r.data.data));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id]);

  const submitPayment = async (e) => {
    e.preventDefault();
    await api.post(`/sales/${id}/payment`, { amount: Number(payAmount) });
    setPayOpen(false);
    setPayAmount('');
    load();
  };

  if (!sale || !settings) return <p className="text-gray-500">Loading invoice…</p>;

  const currency = settings.currency ?? 'LKR';
  const balanceDue = Number(sale.total) - Number(sale.paid_amount);

  return (
    <div className="max-w-3xl mx-auto space-y-4">
      <div className="flex items-center justify-between no-print">
        <Link to="/sales" className="flex items-center gap-2 text-sm text-gray-500 hover:text-gray-800">
          <ArrowLeft size={16} /> Back to Sales
        </Link>
        <div className="flex items-center gap-2">
          {sale.payment_status !== 'paid' && (
            <button onClick={() => setPayOpen(true)} className="flex items-center gap-2 text-sm font-medium px-3 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
              <Wallet size={16} /> Record Payment
            </button>
          )}
          <ExportButtons targetRef={printRef} filename={sale.invoice_no} />
        </div>
      </div>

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
            <h1 className="text-2xl font-bold text-brand-700">INVOICE</h1>
            <p className="text-sm text-gray-600 font-mono">{sale.invoice_no}</p>
            <p className="text-xs text-gray-500 mt-1">{formatDateTime(sale.sale_date)}</p>
          </div>
        </div>

        <div className="grid grid-cols-2 gap-6 mb-6">
          <div>
            <p className="text-xs font-semibold text-gray-400 uppercase mb-1">Bill To</p>
            <p className="font-medium text-gray-900">{sale.customer_name ?? 'Walk-in Customer'}</p>
            {sale.customer_phone && <p className="text-sm text-gray-600">{sale.customer_phone}</p>}
            {sale.customer_address && <p className="text-sm text-gray-600">{sale.customer_address}</p>}
          </div>
          <div className="text-right">
            <p className="text-xs font-semibold text-gray-400 uppercase mb-1">Details</p>
            <p className="text-sm text-gray-600">Salesperson: {sale.salesperson_name}</p>
            <p className="text-sm text-gray-600">Payment: {sale.payment_method.replace('_', ' ')}</p>
            <p className="text-sm font-medium capitalize">{sale.payment_status}</p>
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
            {sale.items.map((item, idx) => (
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
            <div className="flex justify-between"><span className="text-gray-500">Subtotal</span><span>{formatCurrency(sale.subtotal, currency)}</span></div>
            <div className="flex justify-between"><span className="text-gray-500">Discount</span><span>- {formatCurrency(sale.discount_amount, currency)}</span></div>
            <div className="flex justify-between"><span className="text-gray-500">Tax ({sale.tax_percentage}%)</span><span>+ {formatCurrency(sale.tax_amount, currency)}</span></div>
            <div className="flex justify-between font-semibold text-gray-900 text-base pt-1 border-t"><span>Total</span><span>{formatCurrency(sale.total, currency)}</span></div>
            <div className="flex justify-between text-gray-600"><span>Paid</span><span>{formatCurrency(sale.paid_amount, currency)}</span></div>
            {balanceDue > 0 && (
              <div className="flex justify-between text-red-600 font-medium"><span>Balance Due</span><span>{formatCurrency(balanceDue, currency)}</span></div>
            )}
          </div>
        </div>

        {sale.warranty_note && (
          <div className="mb-4 text-sm">
            <p className="font-semibold text-gray-700">Warranty</p>
            <p className="text-gray-600">{sale.warranty_note}</p>
          </div>
        )}
        {sale.notes && (
          <div className="mb-4 text-sm">
            <p className="font-semibold text-gray-700">Notes</p>
            <p className="text-gray-600">{sale.notes}</p>
          </div>
        )}

        <div className="border-t pt-4 text-xs text-gray-500 text-center">
          {settings.invoice_footer}
        </div>
      </div>

      <Modal title="Record Payment" open={payOpen} onClose={() => setPayOpen(false)}>
        <form onSubmit={submitPayment} className="space-y-4">
          <p className="text-sm text-gray-500">Balance due: <strong>{formatCurrency(balanceDue, currency)}</strong></p>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Payment Amount</label>
            <input type="number" min="0" max={balanceDue} required value={payAmount} onChange={(e) => setPayAmount(e.target.value)}
              className="w-full text-sm border border-gray-300 rounded-lg px-3 py-2" />
          </div>
          <div className="flex justify-end gap-3">
            <button type="button" onClick={() => setPayOpen(false)} className="px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-lg">Cancel</button>
            <button type="submit" className="px-4 py-2 text-sm font-medium text-white bg-brand-600 hover:bg-brand-700 rounded-lg">Save Payment</button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
