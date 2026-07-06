<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/JWT.php';
require_once __DIR__ . '/../core/Auth.php';

class AuthController
{
    public static function login(): void
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        if ($email === '' || $password === '') {
            Response::error('Email and password are required', 422);
        }

        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::error('Invalid email or password', 401);
        }
        if ($user['status'] !== 'active') {
            Response::error('This account has been deactivated', 403);
        }

        $token = JWT::encode([
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);

        Response::ok([
            'token' => $token,
            'user' => [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ],
        ]);
    }

    public static function me(): void
    {
        $auth = Auth::require();
        $stmt = Database::pdo()->prepare('SELECT id, name, email, phone, role, status FROM users WHERE id = ?');
        $stmt->execute([$auth['id']]);
        $user = $stmt->fetch();
        if (!$user) {
            Response::error('User not found', 404);
        }
        Response::ok($user);
    }

    public static function changePassword(): void
    {
        $auth = Auth::require();
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $current = $body['current_password'] ?? '';
        $new = $body['new_password'] ?? '';

        if (strlen($new) < 6) {
            Response::error('New password must be at least 6 characters', 422);
        }

        $stmt = Database::pdo()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$auth['id']]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($current, $row['password_hash'])) {
            Response::error('Current password is incorrect', 401);
        }

        $newHash = password_hash($new, PASSWORD_BCRYPT);
        Database::pdo()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([$newHash, $auth['id']]);

        Response::ok(['message' => 'Password updated']);
    }
}
