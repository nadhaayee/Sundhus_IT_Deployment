<?php

require_once __DIR__ . '/db.php';

class Auth
{
    // Returns the logged-in user's session payload ({id,name,email,role}), or null if not logged in.
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    // Requires a logged-in session; redirects to the login page (preserving the current URL) otherwise.
    public static function require(): array
    {
        $user = self::user();
        if (!$user) {
            $redirect = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: /login.php?redirect=' . urlencode($redirect));
            exit;
        }
        return $user;
    }

    // Requires the current user to have one of the given roles; redirects to the dashboard otherwise.
    public static function requireRole(array $roles): array
    {
        $user = self::require();
        if (!in_array($user['role'], $roles, true)) {
            flash('error', 'You do not have permission to perform this action.');
            header('Location: /pages/dashboard.php');
            exit;
        }
        return $user;
    }

    // Verifies credentials and, on success, starts the session. Returns the user row or null.
    public static function login(string $email, string $password): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }
        if ($user['status'] !== 'active') {
            return null;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        return $_SESSION['user'];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
