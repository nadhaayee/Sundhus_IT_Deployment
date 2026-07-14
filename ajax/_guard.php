<?php

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

function ajax_json($data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function ajax_require(): array
{
    $user = Auth::user();
    if (!$user) {
        ajax_json(['error' => 'Authentication required'], 401);
    }
    return $user;
}

function ajax_require_role(array $roles): array
{
    $user = ajax_require();
    if (!in_array($user['role'], $roles, true)) {
        ajax_json(['error' => 'You do not have permission to perform this action'], 403);
    }
    return $user;
}
