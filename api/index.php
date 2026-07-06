<?php

require_once __DIR__ . '/config.php';

// Never let a stray PHP notice/warning get echoed into a JSON response body — log it instead.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// ---- CORS ----
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, ALLOWED_ORIGINS, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Response.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Numbering.php';

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/CategoryController.php';
require_once __DIR__ . '/controllers/BrandController.php';
require_once __DIR__ . '/controllers/ProductController.php';
require_once __DIR__ . '/controllers/CustomerController.php';
require_once __DIR__ . '/controllers/SupplierController.php';
require_once __DIR__ . '/controllers/SettingsController.php';
require_once __DIR__ . '/controllers/SaleController.php';
require_once __DIR__ . '/controllers/QuotationController.php';
require_once __DIR__ . '/controllers/PurchaseController.php';
require_once __DIR__ . '/controllers/ExpenseController.php';
require_once __DIR__ . '/controllers/ExpenseCategoryController.php';
require_once __DIR__ . '/controllers/ReportController.php';
require_once __DIR__ . '/controllers/NotificationController.php';
require_once __DIR__ . '/controllers/SearchController.php';
require_once __DIR__ . '/controllers/BackupController.php';

set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage() . "\n" . $e->getTraceAsString());
    Response::error('An unexpected server error occurred', 500);
});

// ---- Routing ----
// Path is everything after /api (this script lives at the api/ root and is
// reached via the .htaccess rewrite for any path that isn't a real file).
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$path = '/' . trim(substr($uri, strlen($scriptDir)), '/');
$method = $_SERVER['REQUEST_METHOD'];

$routes = [];
$route = function (string $method, string $pattern, callable $handler) use (&$routes) {
    $regex = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern);
    $routes[] = [$method, '#^' . $regex . '$#', $handler];
};

$route('POST', '/auth/login', ['AuthController', 'login']);
$route('GET', '/auth/me', ['AuthController', 'me']);
$route('POST', '/auth/change-password', ['AuthController', 'changePassword']);

$route('GET', '/users', ['UserController', 'index']);
$route('POST', '/users', ['UserController', 'store']);
$route('PUT', '/users/{id}', ['UserController', 'update']);
$route('DELETE', '/users/{id}', ['UserController', 'destroy']);

$route('GET', '/dashboard/summary', ['DashboardController', 'summary']);

$route('GET', '/categories', ['CategoryController', 'index']);
$route('POST', '/categories', ['CategoryController', 'store']);
$route('DELETE', '/categories/{id}', ['CategoryController', 'destroy']);

$route('GET', '/brands', ['BrandController', 'index']);
$route('POST', '/brands', ['BrandController', 'store']);
$route('DELETE', '/brands/{id}', ['BrandController', 'destroy']);

$route('GET', '/products', ['ProductController', 'index']);
$route('GET', '/products/barcode/{barcode}', ['ProductController', 'findByBarcode']);
$route('GET', '/products/{id}', ['ProductController', 'show']);
$route('POST', '/products', ['ProductController', 'store']);
$route('POST', '/products/{id}', ['ProductController', 'update']); // multipart forms can't send PUT with files
$route('POST', '/products/{id}/adjust-stock', ['ProductController', 'adjustStock']);
$route('DELETE', '/products/{id}', ['ProductController', 'destroy']);

$route('GET', '/customers', ['CustomerController', 'index']);
$route('GET', '/customers/{id}', ['CustomerController', 'show']);
$route('POST', '/customers', ['CustomerController', 'store']);
$route('PUT', '/customers/{id}', ['CustomerController', 'update']);
$route('DELETE', '/customers/{id}', ['CustomerController', 'destroy']);

$route('GET', '/suppliers', ['SupplierController', 'index']);
$route('GET', '/suppliers/{id}', ['SupplierController', 'show']);
$route('POST', '/suppliers', ['SupplierController', 'store']);
$route('PUT', '/suppliers/{id}', ['SupplierController', 'update']);
$route('DELETE', '/suppliers/{id}', ['SupplierController', 'destroy']);

$route('GET', '/settings', ['SettingsController', 'show']);
$route('POST', '/settings', ['SettingsController', 'update']); // POST, not PUT: PHP only parses multipart/form-data (logo upload) into $_POST for POST requests

$route('GET', '/sales', ['SaleController', 'index']);
$route('GET', '/sales/{id}', ['SaleController', 'show']);
$route('POST', '/sales', ['SaleController', 'store']);
$route('POST', '/sales/{id}/payment', ['SaleController', 'recordPayment']);

$route('GET', '/quotations', ['QuotationController', 'index']);
$route('GET', '/quotations/{id}', ['QuotationController', 'show']);
$route('POST', '/quotations', ['QuotationController', 'store']);
$route('PUT', '/quotations/{id}/status', ['QuotationController', 'updateStatus']);
$route('POST', '/quotations/{id}/convert', ['QuotationController', 'convert']);

$route('GET', '/purchases', ['PurchaseController', 'index']);
$route('GET', '/purchases/{id}', ['PurchaseController', 'show']);
$route('POST', '/purchases', ['PurchaseController', 'store']);
$route('POST', '/purchases/{id}/payment', ['PurchaseController', 'recordPayment']);

$route('GET', '/expenses', ['ExpenseController', 'index']);
$route('GET', '/expenses/{id}', ['ExpenseController', 'show']);
$route('POST', '/expenses', ['ExpenseController', 'store']);
$route('DELETE', '/expenses/{id}', ['ExpenseController', 'destroy']);

$route('GET', '/expense-categories', ['ExpenseCategoryController', 'index']);
$route('POST', '/expense-categories', ['ExpenseCategoryController', 'store']);

$route('GET', '/reports/sales', ['ReportController', 'sales']);
$route('GET', '/reports/profit-loss', ['ReportController', 'profitAndLoss']);
$route('GET', '/reports/expenses', ['ReportController', 'expenses']);
$route('GET', '/reports/purchases', ['ReportController', 'purchases']);
$route('GET', '/reports/inventory-valuation', ['ReportController', 'inventoryValuation']);
$route('GET', '/reports/best-sellers', ['ReportController', 'bestSellers']);
$route('GET', '/reports/customer-purchases', ['ReportController', 'customerPurchases']);
$route('GET', '/reports/suppliers', ['ReportController', 'supplierReport']);
$route('GET', '/reports/stock-movements', ['ReportController', 'stockMovements']);
$route('GET', '/reports/low-stock', ['ReportController', 'lowStock']);
$route('GET', '/reports/revenue-analysis', ['ReportController', 'revenueAnalysis']);

$route('GET', '/notifications', ['NotificationController', 'summary']);
$route('GET', '/search', ['SearchController', 'global']);

$route('GET', '/backup/export', ['BackupController', 'export']);
$route('POST', '/backup/restore', ['BackupController', 'restore']);

// ---- Dispatch ----
foreach ($routes as [$routeMethod, $regex, $handler]) {
    if ($routeMethod !== $method) {
        continue;
    }
    if (preg_match($regex, $path, $matches)) {
        $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
        [$class, $action] = $handler;

        // Cast numeric-looking route params (e.g. {id}) to int.
        $args = array_map(fn($v) => ctype_digit($v) ? (int) $v : $v, array_values($params));

        call_user_func_array([$class, $action], $args);
        exit;
    }
}

Response::error('Route not found: ' . $method . ' ' . $path, 404);
