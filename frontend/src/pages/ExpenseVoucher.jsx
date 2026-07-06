import { useEffect, useRef, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { ArrowLeft } from 'lucide-react';
import api from '../api/client';
import ExportButtons from '../components/ExportButtons';
import { formatCurrency, formatDate } from '../utils/format';
import { assetUrl } from '../utils/url';

export default function ExpenseVoucher() {
  const { id } = useParams();
  const [expense, setExpense] = useState(null);
  const [settings, setSettings] = useState(null);
  const printRef = useRef(null);

  useEffect(() => {
    api.get(`/expenses/${id}`).then((r) => setExpense(r.data.data));
    api.get('/settings').then((r) => setSettings(r.data.data));
  }, [id]);

  if (!expense || !settings) return <p className="text-gray-500">Loading voucher…</p>;

  const currency = settings.currency ?? 'LKR';

  return (
    <div className="max-w-2xl mx-auto space-y-4">
      <div className="flex items-center justify-between no-print">
        <Link to="/expenses" className="flex items-center gap-2 text-sm text-gray-500 hover:text-gray-800">
          <ArrowLeft size={16} /> Back to Expenses
        </Link>
        <ExportButtons targetRef={printRef} filename={expense.expense_no} />
      </div>

      <div ref={printRef} className="bg-white border border-gray-200 rounded-xl p-4 sm:p-8 print:border-0 print:rounded-none">
        <div className="flex items-start justify-between border-b pb-6 mb-6">
          <div>
            <h2 className="text-lg font-bold text-gray-900">{settings.company_name}</h2>
            <p className="text-xs text-gray-500 max-w-xs">{settings.address}</p>
          </div>
          <div className="text-right">
            <h1 className="text-2xl font-bold text-brand-700">EXPENSE VOUCHER</h1>
            <p className="text-sm text-gray-600 font-mono">{expense.expense_no}</p>
            <p className="text-xs text-gray-500 mt-1">{formatDate(expense.expense_date)}</p>
          </div>
        </div>

        <div className="grid grid-cols-2 gap-6 mb-6 text-sm">
          <div>
            <p className="text-xs font-semibold text-gray-400 uppercase mb-1">Category</p>
            <p className="font-medium text-gray-900">{expense.category_name ?? '-'}</p>
          </div>
          <div className="text-right">
            <p className="text-xs font-semibold text-gray-400 uppercase mb-1">Payment Method</p>
            <p className="font-medium text-gray-900 capitalize">{expense.payment_method.replace('_', ' ')}</p>
          </div>
          <div>
            <p className="text-xs font-semibold text-gray-400 uppercase mb-1">Prepared By</p>
            <p className="text-gray-800">{expense.created_by_name}</p>
          </div>
          <div className="text-right">
            <p className="text-xs font-semibold text-gray-400 uppercase mb-1">Approved By</p>
            <p className="text-gray-800">{expense.approved_by_name ?? '-'}</p>
          </div>
        </div>

        <div className="border rounded-lg p-4 mb-6">
          <p className="text-xs font-semibold text-gray-400 uppercase mb-1">Description</p>
          <p className="text-gray-800 text-sm">{expense.description || '-'}</p>
        </div>

        <div className="flex justify-end mb-6">
          <div className="w-64 flex justify-between text-base font-semibold text-gray-900 border-t pt-2">
            <span>Amount</span><span>{formatCurrency(expense.amount, currency)}</span>
          </div>
        </div>

        {expense.attachment_path && (
          <div className="mb-4">
            <p className="text-xs font-semibold text-gray-400 uppercase mb-2">Receipt</p>
            {expense.attachment_path.endsWith('.pdf') ? (
              <a href={assetUrl(expense.attachment_path)} target="_blank" rel="noreferrer" className="text-sm text-brand-600 underline no-print">
                View attached PDF receipt
              </a>
            ) : (
              <img src={assetUrl(expense.attachment_path)} alt="Receipt" className="max-h-64 rounded-lg border" />
            )}
          </div>
        )}
      </div>
    </div>
  );
}
