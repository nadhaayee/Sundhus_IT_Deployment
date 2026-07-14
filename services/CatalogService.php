<?php

require_once __DIR__ . '/../includes/db.php';

// Categories/brands are simple lookup tables, pre-seeded (see database/schema.sql) — no
// dedicated management screen exists in this app, only read access for dropdowns/filters.
class CatalogService
{
    public static function categories(): array
    {
        return Database::pdo()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
    }

    public static function brands(): array
    {
        return Database::pdo()->query('SELECT * FROM brands ORDER BY name')->fetchAll();
    }

    public static function createCategory(string $name): int
    {
        return self::createLookup('categories', $name, 'This category already exists');
    }

    public static function createBrand(string $name): int
    {
        return self::createLookup('brands', $name, 'This brand already exists');
    }

    private static function createLookup(string $table, string $name, string $duplicateMessage): int
    {
        $name = trim($name);
        if ($name === '') {
            throw new RuntimeException('Name is required');
        }
        $pdo = Database::pdo();
        try {
            $pdo->prepare("INSERT INTO $table (name) VALUES (?)")->execute([$name]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException($duplicateMessage);
            }
            throw $e;
        }
        return (int) $pdo->lastInsertId();
    }
}
