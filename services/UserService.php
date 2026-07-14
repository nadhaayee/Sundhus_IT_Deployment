<?php

require_once __DIR__ . '/../includes/db.php';

class UserService
{
    public static function list(): array
    {
        return Database::pdo()->query(
            'SELECT id, name, email, phone, role, status, created_at FROM users ORDER BY name'
        )->fetchAll();
    }

    public static function create(array $body): int
    {
        $name = trim($body['name'] ?? '');
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';
        $role = $body['role'] ?? 'sales';
        $phone = $body['phone'] ?: null;

        if ($name === '' || $email === '' || strlen($password) < 6) {
            throw new RuntimeException('Name, email and a password of at least 6 characters are required');
        }
        if (!in_array($role, ['admin', 'manager', 'sales'], true)) {
            throw new RuntimeException('Invalid role');
        }

        try {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_BCRYPT), $role]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('A user with this email already exists');
            }
            throw $e;
        }
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $body): void
    {
        $fields = [];
        $params = [];
        foreach (['name', 'phone', 'role', 'status'] as $field) {
            if (isset($body[$field]) && $body[$field] !== '') {
                $fields[] = "$field = ?";
                $params[] = $body[$field];
            }
        }
        if (!empty($body['password'])) {
            if (strlen($body['password']) < 6) {
                throw new RuntimeException('Password must be at least 6 characters');
            }
            $fields[] = 'password_hash = ?';
            $params[] = password_hash($body['password'], PASSWORD_BCRYPT);
        }
        if (empty($fields)) {
            throw new RuntimeException('Nothing to update');
        }
        $params[] = $id;
        Database::pdo()->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
    }

    public static function setStatus(int $id, int $currentUserId, string $status): void
    {
        if ($currentUserId === $id) {
            throw new RuntimeException('You cannot change your own account status');
        }
        Database::pdo()->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $id]);
    }
}
