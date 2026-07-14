<?php

require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../services/ProductService.php';
$user = ajax_require();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) {
    ajax_json(['error' => 'Invalid request'], 422);
}

try {
    $result = ProductService::create($_POST, null, $user['id']);
    $product = ProductService::get($result['id']);
    ajax_json($product);
} catch (RuntimeException $e) {
    ajax_json(['error' => $e->getMessage()], 422);
}
