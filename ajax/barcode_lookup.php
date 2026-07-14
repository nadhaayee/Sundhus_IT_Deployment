<?php

require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../services/ProductService.php';
ajax_require();

$barcode = trim($_GET['barcode'] ?? '');
$product = $barcode !== '' ? ProductService::findByBarcode($barcode) : null;
if (!$product) {
    ajax_json(['error' => 'No active product found for barcode "' . $barcode . '".'], 404);
}
ajax_json($product);
