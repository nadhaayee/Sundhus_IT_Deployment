<?php

require_once __DIR__ . '/includes/bootstrap.php';
redirect(Auth::user() ? '/pages/dashboard.php' : '/login.php');
