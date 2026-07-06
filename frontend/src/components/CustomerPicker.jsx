import { useEffect, useRef, useState } from 'react';
import { Search, X, UserPlus } from 'lucide-react';
import api from '../api/client';

export default function CustomerPicker({ customer, onSelect }) {
  const [term, setTerm] = useState('');
  const [results, setResults] = useState([]);
  const [open, setOpen] = useState(false);
  const [showNewForm, setShowNewForm] = useState(false);
  const [newCustomer, setNewCustomer] = useState({ name: '', phone: '', email: '' });
  const boxRef = useRef(null);

  useEffect(() => {
    if (!term.trim()) {
      setResults([]);
      return;
    }
    const t = setTimeout(() => {
      api.get('/customers', { params: { search: term } }).then((r) => {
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

  const createCustomer = async (e) => {
    e.preventDefault();
    const { data } = await api.post('/customers', newCustomer);
    onSelect({ id: data.data.id, name: newCustomer.name, phone: newCustomer.phone });
    setShowNewForm(false);
    setNewCustomer({ name: '', phone: '', email: '' });
  };

  if (customer) {
    return (
      <div className="flex items-center justify-between border border-gray-300 rounded-lg px-3 py-2.5 text-sm">
        <div>
          <p className="font-medium text-gray-900">{customer.name}</p>
          {customer.phone && <p className="text-xs text-gray-500">{customer.phone}</p>}
        </div>
        <button type="button" onClick={() => onSelect(null)} className="text-gray-400 hover:text-red-600">
          <X size={16} />
        </button>
      </div>
    );
  }

  if (showNewForm) {
    return (
      <form onSubmit={createCustomer} className="border border-gray-300 rounded-lg p-3 space-y-2">
        <input required placeholder="Customer name" value={newCustomer.name}
          onChange={(e) => setNewCustomer({ ...newCustomer, name: e.target.value })}
          className="w-full text-sm border border-gray-300 rounded px-2 py-1.5" />
        <input placeholder="Phone" value={newCustomer.phone}
          onChange={(e) => setNewCustomer({ ...newCustomer, phone: e.target.value })}
          className="w-full text-sm border border-gray-300 rounded px-2 py-1.5" />
        <div className="flex justify-end gap-2">
          <button type="button" onClick={() => setShowNewForm(false)} className="text-xs text-gray-500 px-2 py-1">Cancel</button>
          <button type="submit" className="text-xs bg-brand-600 text-white rounded px-3 py-1.5">Add & Select</button>
        </div>
      </form>
    );
  }

  return (
    <div className="relative" ref={boxRef}>
      <div className="flex gap-2">
        <div className="relative flex-1">
          <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
          <input
            value={term}
            onChange={(e) => setTerm(e.target.value)}
            onFocus={() => results.length && setOpen(true)}
            placeholder="Search customer, or leave blank for walk-in"
            className="w-full pl-9 pr-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"
          />
        </div>
        <button type="button" onClick={() => setShowNewForm(true)} title="Add new customer"
          className="px-3 border border-gray-300 rounded-lg text-gray-500 hover:text-brand-600 hover:border-brand-300">
          <UserPlus size={16} />
        </button>
      </div>
      {open && results.length > 0 && (
        <div className="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-60 overflow-y-auto">
          {results.map((c) => (
            <button
              key={c.id}
              type="button"
              onClick={() => { onSelect(c); setTerm(''); setResults([]); setOpen(false); }}
              className="w-full flex items-center justify-between px-4 py-2.5 text-sm text-left hover:bg-gray-50 border-b last:border-0"
            >
              <span className="font-medium text-gray-900">{c.name}</span>
              <span className="text-gray-500">{c.phone}</span>
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
