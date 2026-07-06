<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class ExpenseCategoryController
{
    public static function index(): void
    {
        Auth::require();
        Response::ok(Database::pdo()->query('SELECT * FROM expense_categories ORDER BY name')->fetchAll());
    }

    public static function store(): void
    {
        Auth::require();
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($body['name'] ?? '');
        if ($name === '') {
            Response::error('Name is required', 422);
        }
        try {
            Database::pdo()->prepare('INSERT INTO expense_categories (name, is_custom) VALUES (?, 1)')->execute([$name]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::error('This category already exists', 409);
            }
            throw $e;
        }
        Response::ok(['id' => (int) Database::pdo()->lastInsertId()], 201);
    }
}
