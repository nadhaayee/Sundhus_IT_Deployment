import { useCallback, useEffect, useRef, useState } from 'react';
import { Search, ScanLine } from 'lucide-react';
import api from '../api/client';
import { formatCurrency } from '../utils/format';
import BarcodeScannerModal from './BarcodeScannerModal';

export default function ProductPicker({ onAdd }) {
  const [term, setTerm] = useState('');
  const [results, setResults] = useState([]);
  const [open, setOpen] = useState(false);
  const [scannerOpen, setScannerOpen] = useState(false);
  const [scanError, setScanError] = useState('');
  const boxRef = useRef(null);

  useEffect(() => {
    if (!term.trim()) {
      setResults([]);
      return;
    }
    const t = setTimeout(() => {
      api.get('/products', { params: { search: term } }).then((r) => {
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

  const pick = (product) => {
    onAdd(product);
    setTerm('');
    setResults([]);
    setOpen(false);
  };

  const handleScanned = useCallback((code) => {
    setScannerOpen(false);
    api
      .get(`/products/barcode/${encodeURIComponent(code)}`)
      .then((r) => {
        setScanError('');
        onAdd(r.data.data);
      })
      .catch(() => setScanError(`No active product found for barcode "${code}".`));
  }, [onAdd]);

  return (
    <div className="relative" ref={boxRef}>
      {scanError && <p className="text-xs text-red-600 mb-1">{scanError}</p>}
      <div className="flex gap-2">
        <div className="relative flex-1">
          <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
          <input
            value={term}
            onChange={(e) => setTerm(e.target.value)}
            onFocus={() => results.length && setOpen(true)}
            placeholder="Search product by name, barcode, serial number…"
            className="w-full pl-9 pr-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"
          />
        </div>
        <button type="button" onClick={() => setScannerOpen(true)} title="Scan barcode with camera"
          className="px-3 border border-gray-300 rounded-lg text-gray-500 hover:text-brand-600 hover:border-brand-300">
          <ScanLine size={16} />
        </button>
      </div>
      <BarcodeScannerModal open={scannerOpen} onClose={() => setScannerOpen(false)} onDetected={handleScanned} />
      {open && results.length > 0 && (
        <div className="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-72 overflow-y-auto">
          {results.map((p) => (
            <button
              key={p.id}
              type="button"
              onClick={() => pick(p)}
              disabled={p.stock_qty <= 0}
              className="w-full flex items-center justify-between px-4 py-2.5 text-sm text-left hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed border-b last:border-0"
            >
              <span>
                <span className="font-medium text-gray-900">{p.name}</span>
                <span className="text-gray-400 ml-2 font-mono text-xs">{p.barcode}</span>
              </span>
              <span className="text-gray-600">
                {formatCurrency(p.selling_price)} · stock {p.stock_qty}
              </span>
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
