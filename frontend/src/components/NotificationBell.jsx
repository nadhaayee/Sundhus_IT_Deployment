import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { Bell, PackageX, Wallet, FileClock, ShieldAlert } from 'lucide-react';
import api from '../api/client';

export default function NotificationBell() {
  const [data, setData] = useState(null);
  const [open, setOpen] = useState(false);
  const boxRef = useRef(null);

  useEffect(() => {
    const load = () => api.get('/notifications').then((r) => setData(r.data.data)).catch(() => {});
    load();
    const interval = setInterval(load, 60000);
    return () => clearInterval(interval);
  }, []);

  useEffect(() => {
    const handler = (e) => {
      if (boxRef.current && !boxRef.current.contains(e.target)) setOpen(false);
    };
    document.addEventListener('mousedown', handler);
    return () => document.removeEventListener('mousedown', handler);
  }, []);

  const count = data?.total_count ?? 0;

  return (
    <div className="relative" ref={boxRef}>
      <button onClick={() => setOpen((o) => !o)} className="relative text-gray-500 hover:text-gray-800">
        <Bell size={20} />
        {count > 0 && (
          <span className="absolute -top-1.5 -right-1.5 bg-red-600 text-white text-[10px] font-semibold rounded-full w-4 h-4 flex items-center justify-center">
            {count > 9 ? '9+' : count}
          </span>
        )}
      </button>
      {open && data && (
        <div className="absolute right-0 mt-2 w-80 max-w-[90vw] max-h-96 overflow-y-auto bg-white border border-gray-200 rounded-xl shadow-lg z-30">
          <div className="p-3 border-b">
            <p className="text-sm font-semibold text-gray-900">Notifications</p>
            <p className="text-xs text-gray-500">Today: {data.daily_summary.count} sales · LKR {Number(data.daily_summary.total).toLocaleString()}</p>
          </div>
          <Section icon={PackageX} title="Low Stock" items={data.low_stock} empty="No low stock items."
            render={(p) => `${p.name} — ${p.stock_qty}/${p.min_stock_qty}`} link="/products" />
          <Section icon={Wallet} title="Unpaid Invoices" items={data.unpaid_invoices} empty="No unpaid invoices."
            render={(s) => `${s.invoice_no} — ${s.customer_name}`} link="/sales" />
          <Section icon={FileClock} title="Overdue Quotations" items={data.overdue_quotations} empty="No overdue quotations."
            render={(q) => `${q.quotation_no} — ${q.customer_name}`} link="/quotations" />
          <Section icon={ShieldAlert} title="Warranty Expiring Soon" items={data.warranty_expiring} empty="No warranties expiring soon."
            render={(w) => `${w.product_name} (${w.invoice_no})`} link="/sales" />
        </div>
      )}
    </div>
  );
}

function Section({ icon: Icon, title, items, empty, render, link }) {
  return (
    <div className="p-3 border-b last:border-0">
      <div className="flex items-center gap-2 mb-2">
        <Icon size={14} className="text-gray-400" />
        <p className="text-xs font-semibold text-gray-500 uppercase">{title}</p>
      </div>
      {items.length === 0 ? (
        <p className="text-xs text-gray-400">{empty}</p>
      ) : (
        <ul className="space-y-1">
          {items.map((item, idx) => (
            <li key={idx} className="text-sm text-gray-700">
              <Link to={link} className="hover:text-brand-600">{render(item)}</Link>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
