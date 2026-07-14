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
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · Sundhus IT</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
  <div class="w-full max-w-sm bg-white border rounded-2xl shadow-sm p-8">
    <div class="text-center mb-6">
      <div class="text-lg font-semibold">Sundhus IT</div>
      <div class="text-sm text-gray-500">Store Management</div>
    </div>

    <?php if ($error): ?>
      <div class="mb-4 px-4 py-3 rounded-lg text-sm bg-red-50 text-red-700 border border-red-200"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="space-y-4">
      <?= csrf_field() ?>
      <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">
      <div>
        <label class="block text-sm font-medium mb-1">Email</label>
        <input type="email" name="email" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Password</label>
        <input type="password" name="password" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
      </div>
      <button type="submit" class="w-full py-2.5 rounded-lg bg-red-600 hover:bg-red-700 text-white font-medium">Sign in</button>
    </form>
  </div>
</body>
</html>
