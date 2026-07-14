<?php

require_once __DIR__ . '/../includes/db.php';

class ExpenseCategoryService
{
    public static function list(): array
    {
        return Database::pdo()->query('SELECT * FROM expense_categories ORDER BY name')->fetchAll();
    }

    public static function create(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            throw new RuntimeException('Name is required');
        }
        try {
            Database::pdo()->prepare('INSERT INTO expense_categories (name, is_custom) VALUES (?, 1)')->execute([$name]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('This category already exists');
            }
            throw $e;
        }
        return (int) Database::pdo()->lastInsertId();
    }
}
