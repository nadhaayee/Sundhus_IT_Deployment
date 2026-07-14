<?php

require_once __DIR__ . '/includes/bootstrap.php';

if (Auth::user()) {
    redirect(url('/pages/dashboard.php'));
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } else {
        $user = Auth::login($email, $password);
        if (!$user) {
            $error = 'Invalid email or password.';
        } else {
            $redirect = $_POST['redirect'] ?? url('/pages/dashboard.php');
            if (!str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
                $redirect = url('/pages/dashboard.php');
            }
            redirect($redirect);
        }
    }
}

$redirectTarget = $_GET['redirect'] ?? url('/pages/dashboard.php');
$settings = app_settings();
$companyName = $settings['company_name'] ?? 'Sundhus IT';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · Sundhus IT</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-red-900 via-red-800 to-red-950">
  <div class="w-full max-w-sm">
    <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
      <div class="bg-red-900 px-8 pt-10 pb-8 text-center">
        <?php if (!empty($settings['logo_path'])): ?>
          <img src="<?= e(url($settings['logo_path'])) ?>" alt="<?= e($companyName) ?>" class="h-16 mx-auto mb-3 rounded-xl bg-white p-1.5 object-contain shadow">
        <?php else: ?>
          <div class="w-16 h-16 mx-auto mb-3 rounded-2xl bg-white flex items-center justify-center text-red-700 shadow">
            <?= icon('building', 'w-8 h-8') ?>
          </div>
        <?php endif; ?>
        <div class="text-white text-xl font-semibold"><?= e($companyName) ?></div>
        <div class="text-red-200 text-xs mt-1 tracking-wide uppercase">Store Management</div>
      </div>

      <div class="p-8">
        <?php if ($error): ?>
          <div class="mb-4 px-4 py-3 rounded-lg text-sm bg-red-50 text-red-700 border border-red-200"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="space-y-4">
          <?= csrf_field() ?>
          <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">
          <div>
            <label class="block text-sm font-medium mb-1 text-gray-700">Email</label>
            <div class="relative">
              <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"><?= icon('mail', 'w-4 h-4') ?></span>
              <input type="email" name="email" required autofocus autocomplete="username" class="w-full pl-9 pr-3 py-2.5 border rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 transition">
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium mb-1 text-gray-700">Password</label>
            <div class="relative">
              <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"><?= icon('lock', 'w-4 h-4') ?></span>
              <input type="password" name="password" required autocomplete="current-password" class="w-full pl-9 pr-3 py-2.5 border rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 transition">
            </div>
          </div>
          <button type="submit" class="w-full py-2.5 rounded-lg bg-red-600 hover:bg-red-700 active:bg-red-800 text-white font-medium shadow-sm transition">Sign in</button>
        </form>
      </div>
    </div>
    <p class="text-center text-red-200 text-xs mt-6">&copy; <?= date('Y') ?> <?= e($companyName) ?>. All rights reserved.</p>
  </div>
</body>
</html>
