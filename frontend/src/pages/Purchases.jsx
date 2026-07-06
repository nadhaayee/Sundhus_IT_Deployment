import { useEffect, useState, useCallback } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Plus, Search } from 'lucide-react';
import api from '../api/client';
import { formatCurrency, formatDate } from '../utils/format';

const statusStyles = {
  paid: 'bg-green-100 text-green-700',
  partial: 'bg-amber-100 text-amber-700',
  unpaid: 'bg-red-100 text-red-700',
};

export default function Purchases() {
  const navigate = useNavigate();
  const [purchases, setPurchases] = useState([]);
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [loading, setLoading] = useState(true);

  const load = useCallback(() => {
    setLoading(true);
    const params = {};
    if (search) params.search = search;
    if (status) params.payment_status = status;
    api.get('/purchases', { params }).then((r) => setPurchases(r.data.data)).finally(() => setLoading(false));
  }, [search, status]);

  useEffect(() => {
    const t = setTimeout(load, 250);
    return () => clearTimeout(t);
  }, [load]);

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-xl font-semibold text-gray-900">Purchases</h1>
        <button onClick={() => navigate('/purchases/new')} className="flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
          <Plus size={16} /> New Purchase
        </button>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 p-4 flex flex-wrap gap-3">
        <div className="relative flex-1 min-w-[220px]">
          <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
          <input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Search purchase number or supplier…"
            className="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"
          />
        </div>
        <select value={status} onChange={(e) => setStatus(e.target.value)} className="text-sm border border-gray-300 rounded-lg px-3 py-2">
          <option value="">All Statuses</option>
          <option value="paid">Paid</option>
          <option value="partial">Partial</option>
          <option value="unpaid">Unpaid</option>
        </select>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 overflow-x-auto">
        <table className="w-full text-sm">
          <thead>
            <tr className="text-left text-gray-500 border-b bg-gray-50">
              <th className="px-4 py-3 font-medium">Purchase #</th>
              <th className="px-4 py-3 font-medium">Supplier</th>
              <th className="px-4 py-3 font-medium">Date</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium text-right">Total</th>
              <th className="px-4 py-3 font-medium text-right">Paid</th>
            </tr>
          </thead>
          <tbody>
            {purchases.map((p) => (
              <tr key={p.id} className="border-b last:border-0 hover:bg-gray-50 cursor-pointer" onClick={() => navigate(`/purchases/${p.id}`)}>
                <td className="px-4 py-3 font-medium text-brand-700">
                  <Link to={`/purchases/${p.id}`} onClick={(e) => e.stopPropagation()}>{p.purchase_no}</Link>
                </td>
                <td className="px-4 py-3 text-gray-600">{p.supplier_name ?? '-'}</td>
                <td className="px-4 py-3 text-gray-600">{formatDate(p.purchase_date)}</td>
                <td className="px-4 py-3">
                  <span className={`px-2 py-0.5 rounded-full text-xs font-medium ${statusStyles[p.payment_status]}`}>{p.payment_status}</span>
                </td>
                <td className="px-4 py-3 text-right font-medium text-gray-900">{formatCurrency(p.total)}</td>
                <td className="px-4 py-3 text-right text-gray-600">{formatCurrency(p.paid_amount)}</td>
              </tr>
            ))}
            {!loading && purchases.length === 0 && (
              <tr><td colSpan={6} className="px-4 py-10 text-center text-gray-400">No purchases found.</td></tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
