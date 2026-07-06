<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Auth.php';

class UserController
{
    public static function index(): void
    {
        Auth::requireRole(['admin']);
        $rows = Database::pdo()->query(
            'SELECT id, name, email, phone, role, status, created_at FROM users ORDER BY name'
        )->fetchAll();
        Response::ok($rows);
    }

    public static function store(): void
    {
        Auth::requireRole(['admin']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $name = trim($body['name'] ?? '');
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';
        $role = $body['role'] ?? 'sales';
        $phone = $body['phone'] ?? null;

        if ($name === '' || $email === '' || strlen($password) < 6) {
            Response::error('Name, email and a password of at least 6 characters are required', 422);
        }
        if (!in_array($role, ['admin', 'manager', 'sales'], true)) {
            Response::error('Invalid role', 422);
        }

        try {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_BCRYPT), $role]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::error('A user with this email already exists', 409);
            }
            throw $e;
        }

        Response::ok(['id' => (int) Database::pdo()->lastInsertId()], 201);
    }

    public static function update(int $id): void
    {
        Auth::requireRole(['admin']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $fields = [];
        $params = [];
        foreach (['name', 'phone', 'role', 'status'] as $field) {
            if (isset($body[$field])) {
                $fields[] = "$field = ?";
                $params[] = $body[$field];
            }
        }
        if (!empty($body['password'])) {
            if (strlen($body['password']) < 6) {
                Response::error('Password must be at least 6 characters', 422);
            }
            $fields[] = 'password_hash = ?';
            $params[] = password_hash($body['password'], PASSWORD_BCRYPT);
        }
        if (empty($fields)) {
            Response::error('Nothing to update', 422);
        }
        $params[] = $id;
        Database::pdo()->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);

        Response::ok(['message' => 'User updated']);
    }

    public static function destroy(int $id): void
    {
        $auth = Auth::requireRole(['admin']);
        if ((int) $auth['id'] === $id) {
            Response::error('You cannot delete your own account', 422);
        }
        Database::pdo()->prepare('UPDATE users SET status = "inactive" WHERE id = ?')->execute([$id]);
        Response::ok(['message' => 'User deactivated']);
    }
}
