<?php

require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../services/CustomerService.php';
ajax_require();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) {
    ajax_json(['error' => 'Invalid request'], 422);
}

try {
    $id = CustomerService::create($_POST);
    $customer = CustomerService::get($id);
    ajax_json($customer);
} catch (RuntimeException $e) {
    ajax_json(['error' => $e->getMessage()], 422);
}
