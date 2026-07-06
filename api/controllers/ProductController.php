<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class ProductController
{
    private const SELECT = "
        SELECT p.*, c.name AS category_name, b.name AS brand_name, s.name AS supplier_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN brands b ON b.id = p.brand_id
        LEFT JOIN suppliers s ON s.id = p.supplier_id
    ";

    public static function index(): void
    {
        Auth::require();
        $pdo = Database::pdo();

        $where = ['1=1'];
        $params = [];

        if (!empty($_GET['search'])) {
            $where[] = '(p.name LIKE ? OR p.barcode LIKE ? OR p.serial_number LIKE ? OR p.imei LIKE ? OR p.model LIKE ?)';
            $term = '%' . $_GET['search'] . '%';
            array_push($params, $term, $term, $term, $term, $term);
        }
        if (!empty($_GET['category_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = $_GET['category_id'];
        }
        if (!empty($_GET['brand_id'])) {
            $where[] = 'p.brand_id = ?';
            $params[] = $_GET['brand_id'];
        }
        if (!empty($_GET['supplier_id'])) {
            $where[] = 'p.supplier_id = ?';
            $params[] = $_GET['supplier_id'];
        }
        if (($_GET['status'] ?? 'active') !== 'all') {
            $where[] = 'p.status = ?';
            $params[] = $_GET['status'] ?? 'active';
        }
        if (!empty($_GET['low_stock'])) {
            $where[] = 'p.stock_qty <= p.min_stock_qty';
        }

        $sql = self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY p.name';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        Response::ok($stmt->fetchAll());
    }

    public static function show(int $id): void
    {
        Auth::require();
        $stmt = Database::pdo()->prepare(self::SELECT . ' WHERE p.id = ?');
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if (!$product) {
            Response::error('Product not found', 404);
        }

        $movements = Database::pdo()->prepare(
            'SELECT sm.*, u.name AS created_by_name FROM stock_movements sm
             LEFT JOIN users u ON u.id = sm.created_by
             WHERE sm.product_id = ? ORDER BY sm.created_at DESC LIMIT 50'
        );
        $movements->execute([$id]);
        $product['stock_movements'] = $movements->fetchAll();

        Response::ok($product);
    }

    public static function findByBarcode(string $barcode): void
    {
        Auth::require();
        $stmt = Database::pdo()->prepare(self::SELECT . ' WHERE p.barcode = ? AND p.status = "active"');
        $stmt->execute([$barcode]);
        $product = $stmt->fetch();
        if (!$product) {
            Response::error('No product found for this barcode', 404);
        }
        Response::ok($product);
    }

    public static function store(): void
    {
        $auth = Auth::requireRole(['admin', 'manager']);
        $body = self::readBody();

        $name = trim($body['name'] ?? '');
        if ($name === '') {
            Response::error('Product name is required', 422);
        }

        $pdo = Database::pdo();
        $barcode = trim($body['barcode'] ?? '');
        if ($barcode === '') {
            $barcode = self::generateBarcode($pdo);
        }

        $imagePath = self::handleImageUpload();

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
                $body['model'] ?? null,
                $body['processor'] ?? null,
                $body['ram'] ?? null,
                $body['storage'] ?? null,
                $body['graphics'] ?? null,
                $body['serial_number'] ?? null,
                $body['imei'] ?? null,
                $barcode,
                (float) ($body['purchase_price'] ?? 0),
                (float) ($body['selling_price'] ?? 0),
                (int) ($body['warranty_months'] ?? 0),
                empty($body['supplier_id']) ? null : $body['supplier_id'],
                (int) ($body['stock_qty'] ?? 0),
                (int) ($body['min_stock_qty'] ?? 2),
                $imagePath,
                $body['description'] ?? null,
                $auth['id'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::error('A product with this barcode/serial number already exists', 409);
            }
            throw $e;
        }

        $productId = (int) $pdo->lastInsertId();
        $initialQty = (int) ($body['stock_qty'] ?? 0);
        if ($initialQty > 0) {
            self::logMovement($productId, $initialQty, 'adjustment', 'Initial stock', $auth['id']);
        }

        Response::ok(['id' => $productId, 'barcode' => $barcode], 201);
    }

    public static function update(int $id): void
    {
        $auth = Auth::requireRole(['admin', 'manager']);
        $body = self::readBody();

        $stmt = Database::pdo()->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            Response::error('Product not found', 404);
        }

        $imagePath = self::handleImageUpload() ?? $existing['image_path'];

        $fieldsMap = [
            'name' => $body['name'] ?? $existing['name'],
            'category_id' => $body['category_id'] ?? $existing['category_id'],
            'brand_id' => $body['brand_id'] ?? $existing['brand_id'],
            'model' => $body['model'] ?? $existing['model'],
            'processor' => $body['processor'] ?? $existing['processor'],
            'ram' => $body['ram'] ?? $existing['ram'],
            'storage' => $body['storage'] ?? $existing['storage'],
            'graphics' => $body['graphics'] ?? $existing['graphics'],
            'serial_number' => $body['serial_number'] ?? $existing['serial_number'],
            'imei' => $body['imei'] ?? $existing['imei'],
            'barcode' => !empty($body['barcode']) ? $body['barcode'] : $existing['barcode'],
            'purchase_price' => isset($body['purchase_price']) ? (float) $body['purchase_price'] : $existing['purchase_price'],
            'selling_price' => isset($body['selling_price']) ? (float) $body['selling_price'] : $existing['selling_price'],
            'warranty_months' => isset($body['warranty_months']) ? (int) $body['warranty_months'] : $existing['warranty_months'],
            'supplier_id' => $body['supplier_id'] ?? $existing['supplier_id'],
            'min_stock_qty' => isset($body['min_stock_qty']) ? (int) $body['min_stock_qty'] : $existing['min_stock_qty'],
            'image_path' => $imagePath,
            'description' => $body['description'] ?? $existing['description'],
            'status' => $body['status'] ?? $existing['status'],
        ];

        try {
            Database::pdo()->prepare(
                'UPDATE products SET name=?, category_id=?, brand_id=?, model=?, processor=?, ram=?, storage=?,
                 graphics=?, serial_number=?, imei=?, barcode=?, purchase_price=?, selling_price=?, warranty_months=?,
                 supplier_id=?, min_stock_qty=?, image_path=?, description=?, status=? WHERE id=?'
            )->execute([...array_values($fieldsMap), $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::error('A product with this barcode/serial number already exists', 409);
            }
            throw $e;
        }

        // Direct stock quantity correction is done via the dedicated adjust-stock endpoint,
        // not through this general update, so stock movements always stay auditable.

        Response::ok(['message' => 'Product updated']);
    }

    public static function adjustStock(int $id): void
    {
        $auth = Auth::requireRole(['admin', 'manager']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $change = (int) ($body['change_qty'] ?? 0);
        $reason = $body['reason'] ?? 'Manual adjustment';

        if ($change === 0) {
            Response::error('change_qty must be non-zero', 422);
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?')->execute([$change, $id]);
            self::logMovement($id, $change, 'adjustment', $reason, $auth['id']);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        Response::ok(['message' => 'Stock adjusted']);
    }

    public static function destroy(int $id): void
    {
        Auth::requireRole(['admin', 'manager']);
        Database::pdo()->prepare('UPDATE products SET status = "inactive" WHERE id = ?')->execute([$id]);
        Response::ok(['message' => 'Product deactivated']);
    }

    // ---- helpers ----

    public static function logMovement(int $productId, int $changeQty, string $reason, ?string $reference, int $userId): void
    {
        Database::pdo()->prepare(
            'INSERT INTO stock_movements (product_id, change_qty, reason, reference, created_by) VALUES (?,?,?,?,?)'
        )->execute([$productId, $changeQty, $reason, $reference, $userId]);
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

    // Reads either JSON body or multipart/form-data ($_POST), since product create/update
    // may include an image file. Vue/React sends FormData with a _method override for PUT.
    private static function readBody(): array
    {
        if (!empty($_POST) || !empty($_FILES)) {
            return $_POST;
        }
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    private static function handleImageUpload(): ?string
    {
        if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $file = $_FILES['image'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = mime_content_type($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            Response::error('Product image must be a JPG, PNG or WEBP file', 422);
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
