import { Routes, Route, Navigate } from 'react-router-dom';
import Login from './pages/Login';
import Dashboard from './pages/Dashboard';
import Products from './pages/Products';
import Customers from './pages/Customers';
import Suppliers from './pages/Suppliers';
import Sales from './pages/Sales';
import SaleForm from './pages/SaleForm';
import SaleInvoice from './pages/SaleInvoice';
import Quotations from './pages/Quotations';
import QuotationForm from './pages/QuotationForm';
import QuotationView from './pages/QuotationView';
import Purchases from './pages/Purchases';
import PurchaseForm from './pages/PurchaseForm';
import PurchaseView from './pages/PurchaseView';
import Expenses from './pages/Expenses';
import ExpenseVoucher from './pages/ExpenseVoucher';
import Reports from './pages/Reports';
import Users from './pages/Users';
import Settings from './pages/Settings';
import Layout from './components/Layout';
import ProtectedRoute from './components/ProtectedRoute';

function Page({ children, roles }) {
  return (
    <ProtectedRoute roles={roles}>
      <Layout>{children}</Layout>
    </ProtectedRoute>
  );
}

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<Login />} />
      <Route path="/dashboard" element={<Page><Dashboard /></Page>} />
      <Route path="/products" element={<Page><Products /></Page>} />
      <Route path="/customers" element={<Page><Customers /></Page>} />
      <Route path="/suppliers" element={<Page roles={['admin', 'manager']}><Suppliers /></Page>} />
      <Route path="/sales" element={<Page><Sales /></Page>} />
      <Route path="/sales/new" element={<Page><SaleForm /></Page>} />
      <Route path="/sales/:id" element={<Page><SaleInvoice /></Page>} />
      <Route path="/quotations" element={<Page><Quotations /></Page>} />
      <Route path="/quotations/new" element={<Page><QuotationForm /></Page>} />
      <Route path="/quotations/:id" element={<Page><QuotationView /></Page>} />
      <Route path="/purchases" element={<Page roles={['admin', 'manager']}><Purchases /></Page>} />
      <Route path="/purchases/new" element={<Page roles={['admin', 'manager']}><PurchaseForm /></Page>} />
      <Route path="/purchases/:id" element={<Page roles={['admin', 'manager']}><PurchaseView /></Page>} />
      <Route path="/expenses" element={<Page roles={['admin', 'manager']}><Expenses /></Page>} />
      <Route path="/expenses/:id" element={<Page roles={['admin', 'manager']}><ExpenseVoucher /></Page>} />
      <Route path="/reports" element={<Page roles={['admin', 'manager']}><Reports /></Page>} />
      <Route path="/users" element={<Page roles={['admin']}><Users /></Page>} />
      <Route path="/settings" element={<Page roles={['admin']}><Settings /></Page>} />
      <Route path="/" element={<Navigate to="/dashboard" replace />} />
      <Route path="*" element={<Navigate to="/dashboard" replace />} />
    </Routes>
  );
}
