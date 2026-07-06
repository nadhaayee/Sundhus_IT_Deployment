import { useEffect, useRef, useState } from 'react';
import { Search, X } from 'lucide-react';
import api from '../api/client';

export default function SupplierPicker({ supplier, onSelect }) {
  const [term, setTerm] = useState('');
  const [results, setResults] = useState([]);
  const [open, setOpen] = useState(false);
  const boxRef = useRef(null);

  useEffect(() => {
    if (!term.trim()) {
      setResults([]);
      return;
    }
    const t = setTimeout(() => {
      api.get('/suppliers', { params: { search: term } }).then((r) => {
        setResults(r.data.data);
        setOpen(true);
      });
    }, 200);
    return () => clearTimeout(t);
  }, [term]);

  useEffect(() => {
    const handler = (e) => {
      if (boxRef.current && !boxRef.current.contains(e.target)) setOpen(false);
    };
    document.addEventListener('mousedown', handler);
    return () => document.removeEventListener('mousedown', handler);
  }, []);

  if (supplier) {
    return (
      <div className="flex items-center justify-between border border-gray-300 rounded-lg px-3 py-2.5 text-sm">
        <div>
          <p className="font-medium text-gray-900">{supplier.name}</p>
          {supplier.phone && <p className="text-xs text-gray-500">{supplier.phone}</p>}
        </div>
        <button type="button" onClick={() => onSelect(null)} className="text-gray-400 hover:text-red-600">
          <X size={16} />
        </button>
      </div>
    );
  }

  return (
    <div className="relative" ref={boxRef}>
      <div className="relative">
        <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
        <input
          value={term}
          onChange={(e) => setTerm(e.target.value)}
          onFocus={() => results.length && setOpen(true)}
          placeholder="Search supplier…"
          className="w-full pl-9 pr-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"
        />
      </div>
      {open && results.length > 0 && (
        <div className="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-60 overflow-y-auto">
          {results.map((s) => (
            <button
              key={s.id}
              type="button"
              onClick={() => { onSelect(s); setTerm(''); setResults([]); setOpen(false); }}
              className="w-full flex items-center justify-between px-4 py-2.5 text-sm text-left hover:bg-gray-50 border-b last:border-0"
            >
              <span className="font-medium text-gray-900">{s.name}</span>
              <span className="text-gray-500">{s.phone}</span>
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
