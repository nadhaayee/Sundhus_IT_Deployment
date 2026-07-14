<?php

require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../services/SupplierService.php';
ajax_require();

$rows = SupplierService::list(['search' => trim($_GET['search'] ?? '')]);
ajax_json(array_slice($rows, 0, 10));
