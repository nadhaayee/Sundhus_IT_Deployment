import { useEffect, useState } from 'react';
import { AreaChart, Area, XAxis, YAxis, Tooltip, ResponsiveContainer, CartesianGrid } from 'recharts';
import {
  Wallet, TrendingUp, Receipt, PackageSearch, AlertTriangle, ArrowUpRight,
} from 'lucide-react';
import api from '../api/client';
import { formatCurrency, formatDate, formatDateTime } from '../utils/format';

function StatCard({ label, value, icon: Icon, tint }) {
  return (
    <div className="bg-white rounded-xl border border-gray-200 p-5 flex items-start justify-between">
      <div>
        <p className="text-sm text-gray-500">{label}</p>
        <p className="text-2xl font-semibold text-gray-900 mt-1">{value}</p>
      </div>
      <div className={`w-11 h-11 rounded-lg flex items-center justify-center ${tint}`}>
        <Icon size={20} />
      </div>
    </div>
  );
}

const paymentStatusStyles = {
  paid: 'bg-green-100 text-green-700',
  partial: 'bg-amber-100 text-amber-700',
  unpaid: 'bg-red-100 text-red-700',
};

export default function Dashboard() {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');

  useEffect(() => {
    api
      .get('/dashboard/summary')
      .then((res) => setData(res.data.data))
      .catch(() => setError('Could not load dashboard data.'));
  }, []);

  if (error) {
    return <p className="text-red-600">{error}</p>;
  }
  if (!data) {
    return <p className="text-gray-500">Loading dashboard…</p>;
  }

  const trend = data.revenue_trend.map((row) => ({
    day: formatDate(row.day),
    revenue: Number(row.revenue),
  }));

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-xl font-semibold text-gray-900">Dashboard</h1>
        <p className="text-sm text-gray-500">Today, {formatDate(new Date())}</p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <StatCard
          label="Today's Sales"
          value={`${formatCurrency(data.today_sales)} (${data.today_count})`}
          icon={Wallet}
          tint="bg-brand-50 text-brand-700"
        />
        <StatCard
          label="Monthly Revenue"
          value={formatCurrency(data.month_revenue)}
          icon={TrendingUp}
          tint="bg-green-50 text-green-700"
        />
        <StatCard
          label="Monthly Expenses"
          value={formatCurrency(data.month_expenses)}
          icon={Receipt}
          tint="bg-red-50 text-red-700"
        />
        <StatCard
          label="Stock Value (Cost)"
          value={formatCurrency(data.stock_value_cost)}
          icon={PackageSearch}
          tint="bg-purple-50 text-purple-700"
        />
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div className="xl:col-span-2 bg-white rounded-xl border border-gray-200 p-5">
          <h2 className="font-semibold text-gray-900 mb-4">Revenue Trend (14 days)</h2>
          <ResponsiveContainer width="100%" height={260}>
            <AreaChart data={trend}>
              <defs>
                <linearGradient id="rev" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="5%" stopColor="#dc2626" stopOpacity={0.35} />
                  <stop offset="95%" stopColor="#dc2626" stopOpacity={0} />
                </linearGradient>
              </defs>
              <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#eee" />
              <XAxis dataKey="day" tick={{ fontSize: 12 }} />
              <YAxis tick={{ fontSize: 12 }} width={40} />
              <Tooltip formatter={(v) => formatCurrency(v)} />
              <Area type="monotone" dataKey="revenue" stroke="#dc2626" fill="url(#rev)" strokeWidth={2} />
            </AreaChart>
          </ResponsiveContainer>
        </div>

        <div className="bg-white rounded-xl border border-gray-200 p-5">
          <div className="flex items-center gap-2 mb-4">
            <AlertTriangle size={18} className="text-amber-600" />
            <h2 className="font-semibold text-gray-900">Low Stock ({data.low_stock_count})</h2>
          </div>
          {data.low_stock_products.length === 0 ? (
            <p className="text-sm text-gray-500">All products are sufficiently stocked.</p>
          ) : (
            <ul className="space-y-3">
              {data.low_stock_products.map((p) => (
                <li key={p.id} className="flex items-center justify-between text-sm">
                  <span className="text-gray-800">{p.name}</span>
                  <span className="text-amber-700 font-medium">
                    {p.stock_qty} / {p.min_stock_qty}
                  </span>
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div className="xl:col-span-2 bg-white rounded-xl border border-gray-200 p-5 overflow-x-auto">
          <h2 className="font-semibold text-gray-900 mb-4">Recent Transactions</h2>
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-gray-500 border-b">
                <th className="pb-2 font-medium">Invoice</th>
                <th className="pb-2 font-medium">Customer</th>
                <th className="pb-2 font-medium">Date</th>
                <th className="pb-2 font-medium">Status</th>
                <th className="pb-2 font-medium text-right">Total</th>
              </tr>
            </thead>
            <tbody>
              {data.recent_sales.map((s) => (
                <tr key={s.id} className="border-b last:border-0">
                  <td className="py-2 font-medium text-gray-800">{s.invoice_no}</td>
                  <td className="py-2 text-gray-600">{s.customer_name}</td>
                  <td className="py-2 text-gray-600">{formatDateTime(s.sale_date)}</td>
                  <td className="py-2">
                    <span className={`px-2 py-0.5 rounded-full text-xs font-medium ${paymentStatusStyles[s.payment_status]}`}>
                      {s.payment_status}
                    </span>
                  </td>
                  <td className="py-2 text-right font-medium text-gray-900">{formatCurrency(s.total)}</td>
                </tr>
              ))}
              {data.recent_sales.length === 0 && (
                <tr>
                  <td colSpan={5} className="py-6 text-center text-gray-400">
                    No sales recorded yet.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>

        <div className="bg-white rounded-xl border border-gray-200 p-5">
          <div className="flex items-center gap-2 mb-4">
            <ArrowUpRight size={18} className="text-brand-600" />
            <h2 className="font-semibold text-gray-900">Top Products (30d)</h2>
          </div>
          {data.top_products.length === 0 ? (
            <p className="text-sm text-gray-500">No sales in the last 30 days.</p>
          ) : (
            <ul className="space-y-3">
              {data.top_products.map((p, i) => (
                <li key={i} className="flex items-center justify-between text-sm">
                  <span className="text-gray-800">{p.product_name}</span>
                  <span className="text-gray-500">{p.qty_sold} sold</span>
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </div>
  );
}
