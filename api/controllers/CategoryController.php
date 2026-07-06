<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class CategoryController
{
    public static function index(): void
    {
        Auth::require();
        Response::ok(Database::pdo()->query('SELECT * FROM categories ORDER BY name')->fetchAll());
    }

    public static function store(): void
    {
        Auth::requireRole(['admin', 'manager']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($body['name'] ?? '');
        if ($name === '') {
            Response::error('Name is required', 422);
        }
        try {
            Database::pdo()->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::error('This category already exists', 409);
            }
            throw $e;
        }
        Response::ok(['id' => (int) Database::pdo()->lastInsertId()], 201);
    }

    public static function destroy(int $id): void
    {
        Auth::requireRole(['admin', 'manager']);
        Database::pdo()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        Response::ok(['message' => 'Category deleted']);
    }
}
