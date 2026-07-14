<?php

require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../services/CatalogService.php';
ajax_require_role(['admin', 'manager']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) {
    ajax_json(['error' => 'Invalid request'], 422);
}

try {
    $id = CatalogService::createCategory($_POST['name'] ?? '');
    ajax_json(['id' => $id, 'name' => trim($_POST['name'])]);
} catch (RuntimeException $e) {
    ajax_json(['error' => $e->getMessage()], 422);
}
