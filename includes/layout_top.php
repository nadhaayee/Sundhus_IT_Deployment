<?php
// Expects $pageTitle to be set by the including page. Auth::require()/requireRole() must have
// already run before this is included.
$currentUser = Auth::user();
$navItems = [
    ['href' => '/pages/dashboard.php', 'label' => 'Dashboard', 'icon' => 'dashboard', 'roles' => ['admin', 'manager', 'sales']],
    ['href' => '/pages/sales.php', 'label' => 'Sales', 'icon' => 'sales', 'roles' => ['admin', 'manager', 'sales']],
    ['href' => '/pages/quotations.php', 'label' => 'Quotations', 'icon' => 'quotation', 'roles' => ['admin', 'manager', 'sales']],
    ['href' => '/pages/purchases.php', 'label' => 'Purchases', 'icon' => 'purchases', 'roles' => ['admin', 'manager', 'sales']],
    ['href' => '/pages/expenses.php', 'label' => 'Expenses', 'icon' => 'expenses', 'roles' => ['admin', 'manager', 'sales']],
    ['href' => '/pages/products.php', 'label' => 'Products & Inventory', 'icon' => 'products', 'roles' => ['admin', 'manager', 'sales']],
    ['href' => '/pages/barcode_print.php', 'label' => 'Barcode Printing', 'icon' => 'scan', 'roles' => ['admin', 'manager', 'sales']],
    ['href' => '/pages/customers.php', 'label' => 'Customers', 'icon' => 'customers', 'roles' => ['admin', 'manager', 'sales']],
    ['href' => '/pages/suppliers.php', 'label' => 'Suppliers', 'icon' => 'suppliers', 'roles' => ['admin', 'manager', 'sales']],
    ['href' => '/pages/reports.php', 'label' => 'Reports', 'icon' => 'reports', 'roles' => ['admin', 'manager']],
    ['href' => '/pages/users.php', 'label' => 'User Management', 'icon' => 'users', 'roles' => ['admin']],
    ['href' => '/pages/settings.php', 'label' => 'Settings', 'icon' => 'settings', 'roles' => ['admin']],
];
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Sundhus IT') ?> · Sundhus IT</title>
<script>tailwind = { config: { theme: { extend: {} } } }</script>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>">
<script>window.APP_BASE = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body class="bg-gray-50 text-gray-900">
<div class="flex h-screen overflow-hidden">
  <div id="sidebar-overlay" class="fixed inset-0 bg-black/40 z-30 hidden lg:hidden"></div>

  <aside id="sidebar" class="fixed lg:static inset-y-0 left-0 z-40 w-64 bg-red-900 text-white flex flex-col -translate-x-full lg:translate-x-0 transition-transform">
    <div class="flex items-center gap-2 px-4 h-16 border-b border-red-800/60 shrink-0">
      <?= icon('building', 'w-6 h-6') ?>
      <div>
        <div class="font-semibold leading-tight">Sundhus IT</div>
        <div class="text-xs text-red-200 leading-tight">Store Management</div>
      </div>
    </div>
    <nav class="flex-1 overflow-y-auto py-2">
      <?php foreach ($navItems as $item): ?>
        <?php if (!in_array($currentUser['role'], $item['roles'], true)) continue; ?>
        <?php $active = str_starts_with((string) $currentPath, url($item['href'])); ?>
        <a href="<?= e(url($item['href'])) ?>" class="flex items-center gap-3 px-4 py-2.5 text-sm <?= $active ? 'bg-red-800 text-white' : 'text-red-100 hover:bg-red-800/60' ?>">
          <?= icon($item['icon'], 'w-4 h-4 shrink-0') ?>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="p-3 border-t border-red-800/60">
      <form action="<?= e(url('/logout.php')) ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 text-sm text-red-100 hover:bg-red-800/60 rounded">
          <?= icon('logout', 'w-4 h-4') ?> Log out
        </button>
      </form>
    </div>
  </aside>

  <div class="flex-1 flex flex-col min-w-0">
    <header class="h-16 shrink-0 bg-white border-b flex items-center gap-4 px-4">
      <button id="sidebar-toggle" class="lg:hidden p-2 rounded hover:bg-gray-100"><?= icon('menu', 'w-5 h-5') ?></button>

      <div class="relative flex-1 max-w-sm">
        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"><?= icon('search', 'w-4 h-4') ?></span>
        <input id="global-search-input" type="text" placeholder="Search everything..." autocomplete="off"
               class="w-full pl-9 pr-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
        <div id="global-search-results" class="hidden absolute mt-1 w-full bg-white border rounded-lg shadow-xl max-h-96 overflow-y-auto z-50"></div>
      </div>

      <div class="ml-auto flex items-center gap-4">
        <div class="relative">
          <button id="notif-bell-btn" class="relative p-2 rounded hover:bg-gray-100">
            <?= icon('bell', 'w-5 h-5') ?>
            <span id="notif-badge" class="hidden absolute -top-1 -right-1 bg-red-600 text-white text-[10px] leading-none rounded-full px-1.5 py-1"></span>
          </button>
          <div id="notif-dropdown" class="hidden absolute right-0 mt-2 w-80 bg-white border rounded-lg shadow-xl max-h-96 overflow-y-auto z-50"></div>
        </div>
        <div class="hidden sm:block text-right">
          <div class="text-sm font-medium"><?= e($currentUser['name']) ?></div>
          <div class="text-xs text-gray-500 capitalize"><?= e($currentUser['role']) ?></div>
        </div>
        <div class="w-9 h-9 rounded-full bg-red-100 text-red-700 flex items-center justify-center font-semibold">
          <?= e(mb_strtoupper(mb_substr($currentUser['name'], 0, 1))) ?>
        </div>
      </div>
    </header>

    <main class="flex-1 overflow-y-auto p-4 lg:p-6">
      <?php foreach (get_flashes() as $f): ?>
        <div class="mb-4 px-4 py-3 rounded-lg text-sm <?= $f['type'] === 'error' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-green-50 text-green-700 border border-green-200' ?>">
          <?= e($f['message']) ?>
        </div>
      <?php endforeach; ?>
