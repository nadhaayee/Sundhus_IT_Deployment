import { useEffect, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Search } from 'lucide-react';
import api from '../api/client';

const GROUPS = [
  { key: 'products', label: 'Products', to: (r) => '/products' },
  { key: 'customers', label: 'Customers', to: (r) => '/customers' },
  { key: 'suppliers', label: 'Suppliers', to: (r) => '/suppliers' },
  { key: 'sales', label: 'Invoices', to: (r) => `/sales/${r.id}` },
  { key: 'quotations', label: 'Quotations', to: (r) => `/quotations/${r.id}` },
  { key: 'expenses', label: 'Expenses', to: (r) => `/expenses/${r.id}` },
];

function labelFor(group, row) {
  if (group === 'products') return `${row.name} (${row.barcode})`;
  if (group === 'customers' || group === 'suppliers') return `${row.name} — ${row.phone ?? ''}`;
  if (group === 'sales') return `${row.invoice_no} — ${row.customer_name}`;
  if (group === 'quotations') return `${row.quotation_no} — ${row.customer_name}`;
  if (group === 'expenses') return `${row.expense_no} — ${row.description ?? ''}`;
  return JSON.stringify(row);
}

export default function GlobalSearch() {
  const navigate = useNavigate();
  const [term, setTerm] = useState('');
  const [results, setResults] = useState(null);
  const [open, setOpen] = useState(false);
  const boxRef = useRef(null);

  useEffect(() => {
    if (!term.trim()) {
      setResults(null);
      return;
    }
    const t = setTimeout(() => {
      api.get('/search', { params: { q: term } }).then((r) => {
        setResults(r.data.data);
        setOpen(true);
      });
    }, 250);
    return () => clearTimeout(t);
  }, [term]);

  useEffect(() => {
    const handler = (e) => {
      if (boxRef.current && !boxRef.current.contains(e.target)) setOpen(false);
    };
    document.addEventListener('mousedown', handler);
    return () => document.removeEventListener('mousedown', handler);
  }, []);

  const hasResults = results && GROUPS.some((g) => results[g.key]?.length > 0);

  return (
    <div className="relative w-full max-w-sm" ref={boxRef}>
      <div className="relative">
        <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
        <input
          value={term}
          onChange={(e) => setTerm(e.target.value)}
          onFocus={() => results && setOpen(true)}
          placeholder="Search invoices, products, customers…"
          className="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"
        />
      </div>
      {open && results && (
        <div className="absolute z-30 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-96 overflow-y-auto">
          {!hasResults && <p className="px-4 py-3 text-sm text-gray-400">No matches found.</p>}
          {GROUPS.map((g) => (
            results[g.key]?.length > 0 && (
              <div key={g.key} className="border-b last:border-0">
                <p className="px-4 pt-2 text-xs font-semibold text-gray-400 uppercase">{g.label}</p>
                {results[g.key].map((row) => (
                  <button
                    key={row.id}
                    type="button"
                    onClick={() => { navigate(g.to(row)); setOpen(false); setTerm(''); }}
                    className="w-full text-left px-4 py-2 text-sm hover:bg-gray-50"
                  >
                    {labelFor(g.key, row)}
                  </button>
                ))}
              </div>
            )
          ))}
        </div>
      )}
    </div>
  );
}
