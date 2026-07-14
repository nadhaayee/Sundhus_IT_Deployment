<?php

require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../services/ProductService.php';
ajax_require();

$rows = ProductService::list(['search' => trim($_GET['search'] ?? ''), 'status' => 'active']);
ajax_json(array_slice($rows, 0, 10));
