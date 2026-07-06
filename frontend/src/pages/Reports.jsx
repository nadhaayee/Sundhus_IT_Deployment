import { useEffect, useRef, useState } from 'react';
import { FileDown } from 'lucide-react';
import api from '../api/client';
import ProductPicker from '../components/ProductPicker';
import { formatCurrency, formatDate, formatDateTime } from '../utils/format';
import { exportToCsv } from '../utils/csv';
import ExportButtons from '../components/ExportButtons';

const REPORT_TYPES = [
  { value: 'sales', label: 'Sales Report' },
  { value: 'profit_loss', label: 'Profit & Loss' },
  { value: 'expenses', label: 'Expense Report' },
  { value: 'purchases', label: 'Purchase Report' },
  { value: 'inventory', label: 'Inventory Valuation' },
  { value: 'best_sellers', label: 'Best Selling Products' },
  { value: 'customers', label: 'Customer Purchase Report' },
  { value: 'suppliers', label: 'Supplier Report' },
  { value: 'stock_movements', label: 'Stock Movement Report' },
  { value: 'low_stock', label: 'Low Stock Report' },
  { value: 'revenue_analysis', label: 'Revenue Analysis' },
];

const defaultFrom = () => {
  const d = new Date();
  d.setDate(1);
  return d.toISOString().slice(0, 10);
};

export default function Reports() {
  const [reportType, setReportType] = useState('sales');
  const [dateFrom, setDateFrom] = useState(defaultFrom());
  const [dateTo, setDateTo] = useState(new Date().toISOString().slice(0, 10));
  const [product, setProduct] = useState(null);
  const [categories, setCategories] = useState([]);
  const [categoryId, setCategoryId] = useState('');
  const [result, setResult] = useState(null);
  const [loading, setLoading] = useState(false);
  const printRef = useRef(null);

  useEffect(() => {
    api.get('/categories').then((r) => setCategories(r.data.data));
  }, []);

  useEffect(() => {
    setLoading(true);
    const params = { date_from: dateFrom, date_to: dateTo };
    if (product) params.product_id = product.id;

    const endpoints = {
      sales: '/reports/sales',
      profit_loss: '/reports/profit-loss',
      expenses: '/reports/expenses',
      purchases: '/reports/purchases',
      inventory: '/reports/inventory-valuation',
      best_sellers: '/reports/best-sellers',
      customers: '/reports/customer-purchases',
      suppliers: '/reports/suppliers',
      stock_movements: '/reports/stock-movements',
      low_stock: '/reports/low-stock',
      revenue_analysis: '/reports/revenue-analysis',
    };

    api.get(endpoints[reportType], { params }).then((r) => setResult(r.data.data)).finally(() => setLoading(false));
  }, [reportType, dateFrom, dateTo, product]);

  const rowsFor = () => {
    if (!result) return [];
    if (Array.isArray(result)) return result;
    return result.rows ?? [];
  };

  const csvFilename = `${reportType}-${dateFrom}-to-${dateTo}`;
  const showDateRange = reportType !== 'inventory' && reportType !== 'low_stock';
  const showProductFilter = reportType === 'sales' || reportType === 'stock_movements';
  const showCategoryFilter = reportType === 'inventory';

  const filteredInventoryRows = showCategoryFilter && categoryId
    ? rowsFor().filter((r) => String(r.category_name) === categories.find((c) => String(c.id) === categoryId)?.name)
    : rowsFor();

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-xl font-semibold text-gray-900">Reports</h1>
        <div className="flex gap-2">
          <button
            onClick={() => exportToCsv(csvFilename, filteredInventoryRows)}
            className="flex items-center gap-2 text-sm font-medium px-3 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50"
          >
            <FileDown size={16} /> Export CSV
          </button>
        </div>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 p-4 flex flex-wrap gap-3 items-end">
        <div>
          <label className="block text-xs font-medium text-gray-500 mb-1">Report</label>
          <select value={reportType} onChange={(e) => setReportType(e.target.value)}
            className="text-sm border border-gray-300 rounded-lg px-3 py-2 min-w-[220px]">
            {REPORT_TYPES.map((r) => <option key={r.value} value={r.value}>{r.label}</option>)}
          </select>
        </div>
        {showDateRange && (
          <>
            <div>
              <label className="block text-xs font-medium text-gray-500 mb-1">From</label>
              <input type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)}
                className="text-sm border border-gray-300 rounded-lg px-3 py-2" />
            </div>
            <div>
              <label className="block text-xs font-medium text-gray-500 mb-1">To</label>
              <input type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)}
                className="text-sm border border-gray-300 rounded-lg px-3 py-2" />
            </div>
          </>
        )}
        {showProductFilter && (
          <div className="min-w-[240px]">
            <label className="block text-xs font-medium text-gray-500 mb-1">Product</label>
            {product ? (
              <button onClick={() => setProduct(null)} className="text-sm border border-gray-300 rounded-lg px-3 py-2 w-full text-left">
                {product.name} ✕
              </button>
            ) : (
              <ProductPicker onAdd={setProduct} />
            )}
          </div>
        )}
        {showCategoryFilter && (
          <div>
            <label className="block text-xs font-medium text-gray-500 mb-1">Category</label>
            <select value={categoryId} onChange={(e) => setCategoryId(e.target.value)}
              className="text-sm border border-gray-300 rounded-lg px-3 py-2">
              <option value="">All Categories</option>
              {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
          </div>
        )}
      </div>

      <div ref={printRef} className="bg-white rounded-xl border border-gray-200 p-5">
        {loading && <p className="text-gray-500 text-sm">Loading report…</p>}
        {!loading && reportType === 'profit_loss' && result && <ProfitLossView data={result} />}
        {!loading && reportType !== 'profit_loss' && (
          <ReportTable reportType={reportType} rows={filteredInventoryRows} summary={result?.summary} />
        )}
      </div>

      {reportType !== 'profit_loss' && (
        <div className="flex justify-end">
          <ExportButtons targetRef={printRef} filename={csvFilename} />
        </div>
      )}
    </div>
  );
}

function ProfitLossView({ data }) {
  return (
    <div className="max-w-md space-y-2 text-sm">
      <h2 className="font-semibold text-gray-900 mb-3">Profit &amp; Loss — {formatDate(data.date_from)} to {formatDate(data.date_to)}</h2>
      <Row label="Revenue" value={data.revenue} />
      <Row label="Cost of Goods Sold" value={-data.cost_of_goods_sold} />
      <Row label="Gross Profit" value={data.gross_profit} bold />
      <Row label="Operating Expenses" value={-data.expenses} />
      <Row label="Net Profit" value={data.net_profit} bold border />
    </div>
  );
}

function Row({ label, value, bold, border }) {
  return (
    <div className={`flex justify-between ${border ? 'border-t pt-2 mt-1' : ''} ${bold ? 'font-semibold text-gray-900' : 'text-gray-600'}`}>
      <span>{label}</span>
      <span>{formatCurrency(value)}</span>
    </div>
  );
}

const columnsFor = {
  sales: [
    { key: 'invoice_no', label: 'Invoice #' },
    { key: 'customer_name', label: 'Customer' },
    { key: 'sale_date', label: 'Date', fmt: formatDateTime },
    { key: 'total', label: 'Total', fmt: formatCurrency, right: true },
    { key: 'payment_status', label: 'Status' },
  ],
  expenses: [
    { key: 'expense_no', label: 'Voucher #' },
    { key: 'category_name', label: 'Category' },
    { key: 'expense_date', label: 'Date', fmt: formatDate },
    { key: 'amount', label: 'Amount', fmt: formatCurrency, right: true },
    { key: 'description', label: 'Description' },
  ],
  purchases: [
    { key: 'purchase_no', label: 'Purchase #' },
    { key: 'supplier_name', label: 'Supplier' },
    { key: 'purchase_date', label: 'Date', fmt: formatDateTime },
    { key: 'total', label: 'Total', fmt: formatCurrency, right: true },
    { key: 'payment_status', label: 'Status' },
  ],
  inventory: [
    { key: 'name', label: 'Product' },
    { key: 'category_name', label: 'Category' },
    { key: 'stock_qty', label: 'Stock', right: true },
    { key: 'cost_value', label: 'Cost Value', fmt: formatCurrency, right: true },
    { key: 'retail_value', label: 'Retail Value', fmt: formatCurrency, right: true },
  ],
  best_sellers: [
    { key: 'product_name', label: 'Product' },
    { key: 'qty_sold', label: 'Qty Sold', right: true },
    { key: 'revenue', label: 'Revenue', fmt: formatCurrency, right: true },
  ],
  customers: [
    { key: 'name', label: 'Customer' },
    { key: 'phone', label: 'Phone' },
    { key: 'order_count', label: 'Orders', right: true },
    { key: 'total_spent', label: 'Total Spent', fmt: formatCurrency, right: true },
  ],
  suppliers: [
    { key: 'name', label: 'Supplier' },
    { key: 'purchase_count', label: 'Purchases', right: true },
    { key: 'total_value', label: 'Total Value', fmt: formatCurrency, right: true },
    { key: 'outstanding_balance', label: 'Outstanding', fmt: formatCurrency, right: true },
  ],
  stock_movements: [
    { key: 'product_name', label: 'Product' },
    { key: 'change_qty', label: 'Change', right: true },
    { key: 'reason', label: 'Reason' },
    { key: 'reference', label: 'Reference' },
    { key: 'created_at', label: 'Date', fmt: formatDateTime },
  ],
  low_stock: [
    { key: 'name', label: 'Product' },
    { key: 'category_name', label: 'Category' },
    { key: 'stock_qty', label: 'Stock', right: true },
    { key: 'min_stock_qty', label: 'Min Level', right: true },
    { key: 'supplier_name', label: 'Supplier' },
  ],
  revenue_analysis: [
    { key: 'period', label: 'Period' },
    { key: 'revenue', label: 'Revenue', fmt: formatCurrency, right: true },
    { key: 'expenses', label: 'Expenses', fmt: formatCurrency, right: true },
  ],
};

function ReportTable({ reportType, rows, summary }) {
  const columns = columnsFor[reportType] ?? [];
  return (
    <div className="space-y-4">
      {summary && (
        <div className="flex flex-wrap gap-4 text-sm bg-gray-50 rounded-lg p-3">
          {Object.entries(summary).filter(([k]) => k !== 'by_category').map(([key, value]) => (
            <div key={key}>
              <span className="text-gray-500 capitalize">{key.replace('_', ' ')}: </span>
              <span className="font-medium text-gray-900">{typeof value === 'number' ? formatCurrency(value) : value}</span>
            </div>
          ))}
        </div>
      )}
      <div className="overflow-x-auto">
        <table className="w-full text-sm">
          <thead>
            <tr className="text-left text-gray-500 border-b bg-gray-50">
              {columns.map((c) => <th key={c.key} className={`px-3 py-2 font-medium ${c.right ? 'text-right' : ''}`}>{c.label}</th>)}
            </tr>
          </thead>
          <tbody>
            {rows.map((row, idx) => (
              <tr key={idx} className="border-b last:border-0">
                {columns.map((c) => (
                  <td key={c.key} className={`px-3 py-2 ${c.right ? 'text-right' : ''}`}>
                    {c.fmt ? c.fmt(row[c.key]) : (row[c.key] ?? '-')}
                  </td>
                ))}
              </tr>
            ))}
            {rows.length === 0 && (
              <tr><td colSpan={columns.length || 1} className="px-3 py-8 text-center text-gray-400">No data for this period.</td></tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
