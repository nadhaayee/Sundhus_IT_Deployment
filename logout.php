<?php

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
}
Auth::logout();
redirect(url('/login.php'));
