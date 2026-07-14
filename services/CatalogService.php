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
}
