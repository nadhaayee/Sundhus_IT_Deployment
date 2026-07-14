<?php

require_once __DIR__ . '/../includes/db.php';

class ProductService
{
    private const SELECT = "
        SELECT p.*, c.name AS category_name, b.name AS brand_name, s.name AS supplier_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN brands b ON b.id = p.brand_id
        LEFT JOIN suppliers s ON s.id = p.supplier_id
    ";

    public static function list(array $filters): array
    {
        $pdo = Database::pdo();
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE ? OR p.barcode LIKE ? OR p.serial_number LIKE ? OR p.imei LIKE ? OR p.model LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            array_push($params, $term, $term, $term, $term, $term);
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = $filters['category_id'];
        }
        if (!empty($filters['brand_id'])) {
            $where[] = 'p.brand_id = ?';
            $params[] = $filters['brand_id'];
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = 'p.supplier_id = ?';
            $params[] = $filters['supplier_id'];
        }
        if (($filters['status'] ?? 'active') !== 'all') {
            $where[] = 'p.status = ?';
            $params[] = $filters['status'] ?? 'active';
        }
        if (!empty($filters['low_stock'])) {
            $where[] = 'p.stock_qty <= p.min_stock_qty';
        }

        $sql = self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY p.name';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function get(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(self::SELECT . ' WHERE p.id = ?');
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if (!$product) {
            return null;
        }

        $movements = Database::pdo()->prepare(
            'SELECT sm.*, u.name AS created_by_name FROM stock_movements sm
             LEFT JOIN users u ON u.id = sm.created_by
             WHERE sm.product_id = ? ORDER BY sm.created_at DESC LIMIT 50'
        );
        $movements->execute([$id]);
        $product['stock_movements'] = $movements->fetchAll();
        return $product;
    }

    public static function findByBarcode(string $barcode): ?array
    {
        $stmt = Database::pdo()->prepare(self::SELECT . ' WHERE p.barcode = ? AND p.status = "active"');
        $stmt->execute([$barcode]);
        $product = $stmt->fetch();
        return $product ?: null;
    }

    // Returns ['id' => int, 'barcode' => string] on success, or throws RuntimeException with a user-facing message.
    public static function create(array $body, ?array $file, int $userId): array
    {
        $name = trim($body['name'] ?? '');
        if ($name === '') {
            throw new RuntimeException('Product name is required');
        }

        $pdo = Database::pdo();
        $barcode = trim($body['barcode'] ?? '');
        if ($barcode === '') {
            // Prefer generating the barcode from the product's own serial number (many laptops
            // already have one printed on the unit, so the barcode can match it) rather than an
            // arbitrary random code; only fall back to a random code if no serial was given.
            $serial = trim($body['serial_number'] ?? '');
            $barcode = $serial !== '' ? self::barcodeFromSerial($serial) : self::generateBarcode($pdo);
        }

        $imagePath = self::handleImageUpload($file);

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO products (
                    name, category_id, brand_id, model, processor, ram, storage, graphics,
                    serial_number, imei, barcode, purchase_price, selling_price, warranty_months,
                    supplier_id, stock_qty, min_stock_qty, image_path, description, created_by
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $name,
                empty($body['category_id']) ? null : $body['category_id'],
                empty($body['brand_id']) ? null : $body['brand_id'],
                $body['model'] ?: null,
                $body['processor'] ?: null,
                $body['ram'] ?: null,
                $body['storage'] ?: null,
                $body['graphics'] ?: null,
                $body['serial_number'] ?: null,
                $body['imei'] ?: null,
                $barcode,
                (float) ($body['purchase_price'] ?? 0),
                (float) ($body['selling_price'] ?? 0),
                (int) ($body['warranty_months'] ?? 0),
                empty($body['supplier_id']) ? null : $body['supplier_id'],
                (int) ($body['stock_qty'] ?? 0),
                (int) ($body['min_stock_qty'] ?? 2),
                $imagePath,
                $body['description'] ?: null,
                $userId,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('A product with this barcode/serial number already exists');
            }
            throw $e;
        }

        $productId = (int) $pdo->lastInsertId();
        $initialQty = (int) ($body['stock_qty'] ?? 0);
        if ($initialQty > 0) {
            self::logMovement($productId, $initialQty, 'adjustment', 'Initial stock', $userId);
        }

        return ['id' => $productId, 'barcode' => $barcode];
    }

    public static function update(int $id, array $body, ?array $file): void
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            throw new RuntimeException('Product not found');
        }

        $imagePath = self::handleImageUpload($file) ?? $existing['image_path'];

        $fieldsMap = [
            'name' => $body['name'] !== '' ? $body['name'] : $existing['name'],
            'category_id' => empty($body['category_id']) ? null : $body['category_id'],
            'brand_id' => empty($body['brand_id']) ? null : $body['brand_id'],
            'model' => $body['model'] ?: $existing['model'],
            'processor' => $body['processor'] ?: $existing['processor'],
            'ram' => $body['ram'] ?: $existing['ram'],
            'storage' => $body['storage'] ?: $existing['storage'],
            'graphics' => $body['graphics'] ?: $existing['graphics'],
            'serial_number' => $body['serial_number'] ?: $existing['serial_number'],
            'imei' => $body['imei'] ?: $existing['imei'],
            'barcode' => !empty($body['barcode']) ? $body['barcode'] : $existing['barcode'],
            'purchase_price' => isset($body['purchase_price']) && $body['purchase_price'] !== '' ? (float) $body['purchase_price'] : $existing['purchase_price'],
            'selling_price' => isset($body['selling_price']) && $body['selling_price'] !== '' ? (float) $body['selling_price'] : $existing['selling_price'],
            'warranty_months' => isset($body['warranty_months']) && $body['warranty_months'] !== '' ? (int) $body['warranty_months'] : $existing['warranty_months'],
            'supplier_id' => empty($body['supplier_id']) ? null : $body['supplier_id'],
            'min_stock_qty' => isset($body['min_stock_qty']) && $body['min_stock_qty'] !== '' ? (int) $body['min_stock_qty'] : $existing['min_stock_qty'],
            'image_path' => $imagePath,
            'description' => $body['description'] ?: $existing['description'],
            'status' => $body['status'] ?: $existing['status'],
        ];

        try {
            Database::pdo()->prepare(
                'UPDATE products SET name=?, category_id=?, brand_id=?, model=?, processor=?, ram=?, storage=?,
                 graphics=?, serial_number=?, imei=?, barcode=?, purchase_price=?, selling_price=?, warranty_months=?,
                 supplier_id=?, min_stock_qty=?, image_path=?, description=?, status=? WHERE id=?'
            )->execute([...array_values($fieldsMap), $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('A product with this barcode/serial number already exists');
            }
            throw $e;
        }
        // Direct stock quantity correction is done via adjustStock(), not through this general
        // update, so stock movements always stay auditable.
    }

    public static function adjustStock(int $id, int $change, string $reason, int $userId): void
    {
        if ($change === 0) {
            throw new RuntimeException('Change quantity must be non-zero');
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?')->execute([$change, $id]);
            self::logMovement($id, $change, 'adjustment', $reason, $userId);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function deactivate(int $id): void
    {
        Database::pdo()->prepare('UPDATE products SET status = "inactive" WHERE id = ?')->execute([$id]);
    }

    public static function logMovement(int $productId, int $changeQty, string $reason, ?string $reference, int $userId): void
    {
        Database::pdo()->prepare(
            'INSERT INTO stock_movements (product_id, change_qty, reason, reference, created_by) VALUES (?,?,?,?,?)'
        )->execute([$productId, $changeQty, $reason, $reference, $userId]);
    }

    // Derives a barcode value from a product's serial number (uppercased, non-alphanumeric
    // characters stripped) so the printed/scanned barcode matches what's on the physical unit.
    private static function barcodeFromSerial(string $serial): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $serial));
        return $clean !== '' ? $clean : $serial;
    }

    private static function generateBarcode(PDO $pdo): string
    {
        do {
            $code = 'SIT' . str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE barcode = ?');
            $stmt->execute([$code]);
        } while ((int) $stmt->fetchColumn() > 0);
        return $code;
    }

    private static function handleImageUpload(?array $file): ?string
    {
        if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = mime_content_type($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Product image must be a JPG, PNG or WEBP file');
        }
        $filename = uniqid('prod_', true) . '.' . $allowed[$mime];
        $destDir = UPLOADS_DIR . '/products';
        if (!is_dir($destDir)) {
            mkdir($destDir, 0777, true);
        }
        move_uploaded_file($file['tmp_name'], $destDir . '/' . $filename);
        return UPLOADS_URL_BASE . '/products/' . $filename;
    }
}
