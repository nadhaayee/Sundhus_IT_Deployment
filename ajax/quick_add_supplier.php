<?php

require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../services/SupplierService.php';
ajax_require();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) {
    ajax_json(['error' => 'Invalid request'], 422);
}

try {
    $id = SupplierService::create($_POST);
    $supplier = SupplierService::get($id);
    ajax_json($supplier);
} catch (RuntimeException $e) {
    ajax_json(['error' => $e->getMessage()], 422);
}
