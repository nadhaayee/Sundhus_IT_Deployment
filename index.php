<?php

require_once __DIR__ . '/includes/bootstrap.php';
redirect(Auth::user() ? url('/pages/dashboard.php') : url('/login.php'));
