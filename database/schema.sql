-- Sundhus IT Laptop Store Management System
-- Full database schema + seed data

CREATE DATABASE IF NOT EXISTS sundhus_it CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sundhus_it;

-- ============ USERS & AUTH ============
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(30) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','sales') NOT NULL DEFAULT 'sales',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============ SETTINGS ============
CREATE TABLE settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  company_name VARCHAR(150) NOT NULL DEFAULT 'Sundhus IT',
  logo_path VARCHAR(255) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  phone VARCHAR(50) DEFAULT NULL,
  phone2 VARCHAR(50) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  website VARCHAR(150) DEFAULT NULL,
  tax_percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
  currency VARCHAR(10) NOT NULL DEFAULT 'LKR',
  invoice_prefix VARCHAR(20) NOT NULL DEFAULT 'INV',
  quotation_prefix VARCHAR(20) NOT NULL DEFAULT 'QTN',
  purchase_prefix VARCHAR(20) NOT NULL DEFAULT 'PUR',
  expense_prefix VARCHAR(20) NOT NULL DEFAULT 'EXP',
  invoice_footer TEXT,
  quotation_terms TEXT,
  business_hours VARCHAR(150) DEFAULT NULL,
  low_stock_threshold INT NOT NULL DEFAULT 5,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============ NUMBERING COUNTERS ============
CREATE TABLE counters (
  name VARCHAR(30) PRIMARY KEY,
  year INT NOT NULL,
  next_value INT NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ============ CATALOG ============
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE brands (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  contact_person VARCHAR(120) DEFAULT NULL,
  phone VARCHAR(50) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  notes TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL,
  category_id INT DEFAULT NULL,
  brand_id INT DEFAULT NULL,
  model VARCHAR(120) DEFAULT NULL,
  processor VARCHAR(120) DEFAULT NULL,
  ram VARCHAR(60) DEFAULT NULL,
  storage VARCHAR(60) DEFAULT NULL,
  graphics VARCHAR(120) DEFAULT NULL,
  serial_number VARCHAR(120) DEFAULT NULL,
  imei VARCHAR(120) DEFAULT NULL,
  barcode VARCHAR(60) NOT NULL UNIQUE,
  purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  warranty_months INT NOT NULL DEFAULT 0,
  supplier_id INT DEFAULT NULL,
  stock_qty INT NOT NULL DEFAULT 0,
  min_stock_qty INT NOT NULL DEFAULT 2,
  image_path VARCHAR(255) DEFAULT NULL,
  description TEXT,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_by INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  change_qty INT NOT NULL,
  reason ENUM('purchase','sale','adjustment','sale_return','purchase_return') NOT NULL,
  reference VARCHAR(60) DEFAULT NULL,
  created_by INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============ CUSTOMERS ============
CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(50) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  company_name VARCHAR(150) DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============ SALES ============
CREATE TABLE sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_no VARCHAR(30) NOT NULL UNIQUE,
  customer_id INT DEFAULT NULL,
  sale_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'fixed',
  discount_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_method ENUM('cash','card','bank_transfer','credit') NOT NULL DEFAULT 'cash',
  payment_status ENUM('paid','partial','unpaid') NOT NULL DEFAULT 'paid',
  warranty_note VARCHAR(255) DEFAULT NULL,
  notes TEXT,
  quotation_id INT DEFAULT NULL,
  created_by INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE sale_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  product_id INT DEFAULT NULL,
  product_name VARCHAR(180) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============ QUOTATIONS ============
CREATE TABLE quotations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quotation_no VARCHAR(30) NOT NULL UNIQUE,
  customer_id INT DEFAULT NULL,
  quote_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  valid_until DATE DEFAULT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'fixed',
  discount_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('draft','sent','approved','rejected','expired','converted') NOT NULL DEFAULT 'draft',
  notes TEXT,
  terms TEXT,
  created_by INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE quotation_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quotation_id INT NOT NULL,
  product_id INT DEFAULT NULL,
  product_name VARCHAR(180) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============ PURCHASES ============
CREATE TABLE purchases (
  id INT AUTO_INCREMENT PRIMARY KEY,
  purchase_no VARCHAR(30) NOT NULL UNIQUE,
  supplier_id INT DEFAULT NULL,
  supplier_invoice_no VARCHAR(60) DEFAULT NULL,
  purchase_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_status ENUM('paid','partial','unpaid') NOT NULL DEFAULT 'unpaid',
  notes TEXT,
  created_by INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE purchase_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  purchase_id INT NOT NULL,
  product_id INT DEFAULT NULL,
  product_name VARCHAR(180) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============ EXPENSES ============
CREATE TABLE expense_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  is_custom TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE expenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  expense_no VARCHAR(30) NOT NULL UNIQUE,
  category_id INT DEFAULT NULL,
  expense_date DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_method ENUM('cash','card','bank_transfer','credit') NOT NULL DEFAULT 'cash',
  description TEXT,
  attachment_path VARCHAR(255) DEFAULT NULL,
  approved_by INT DEFAULT NULL,
  created_by INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES expense_categories(id) ON DELETE SET NULL,
  FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============ INDEXES ============
CREATE INDEX idx_products_name ON products(name);
CREATE INDEX idx_products_barcode ON products(barcode);
CREATE INDEX idx_customers_name ON customers(name);
CREATE INDEX idx_customers_phone ON customers(phone);
CREATE INDEX idx_sales_invoice ON sales(invoice_no);
CREATE INDEX idx_sales_date ON sales(sale_date);
CREATE INDEX idx_quotations_no ON quotations(quotation_no);
CREATE INDEX idx_purchases_no ON purchases(purchase_no);
CREATE INDEX idx_expenses_no ON expenses(expense_no);

-- ============ SEED DATA ============
-- Default admin user: email admin@sundhusit.com / password: Admin@123
INSERT INTO users (name, email, password_hash, role) VALUES
('Administrator', 'admin@sundhusit.com', '$2y$10$K/0DJPN2wjvXKkk.ja5KVOpWaGHdfNopT.0sDOZwbwls7/CvBFnhC', 'admin');

INSERT INTO settings (company_name, address, phone, email, currency, tax_percentage, invoice_footer, quotation_terms, business_hours)
VALUES ('Sundhus IT', 'No. 123, Main Street, Colombo, Sri Lanka', '+94 11 234 5678', 'info@sundhusit.com', 'LKR', 0,
        'Thank you for your business! Goods once sold are covered under the warranty terms stated above.',
        'This quotation is valid for the period stated above. Prices are subject to change without prior notice.',
        'Mon - Sat: 9.00 AM - 7.00 PM');

INSERT INTO counters (name, year, next_value) VALUES
('invoice', YEAR(CURDATE()), 1),
('quotation', YEAR(CURDATE()), 1),
('purchase', YEAR(CURDATE()), 1),
('expense', YEAR(CURDATE()), 1);

INSERT INTO categories (name) VALUES ('Laptop'),('Desktop'),('Monitor'),('Printer'),('Accessories'),('Components');

INSERT INTO expense_categories (name, is_custom) VALUES
('Rent',0),('Electricity',0),('Water',0),('Internet',0),('Telephone',0),
('Salaries',0),('Transportation',0),('Marketing',0),('Repairs',0),('Office Supplies',0),('Other',0);
