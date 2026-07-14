<?php

require_once __DIR__ . '/db.php';

class Auth
{
    private static ?array $current = null;
    private static bool $checked = false;

    // Returns the logged-in user ({id,name,email,role}), or null if not logged in. Re-validates
    // role/status against the DB once per request (cached in $current) so a role change or
    // deactivation made by an admin takes effect immediately, instead of waiting for the
    // affected user's existing session to expire.
    public static function user(): ?array
    {
        if (self::$checked) {
            return self::$current;
        }
        self::$checked = true;

        if (empty($_SESSION['user']['id'])) {
            return self::$current = null;
        }

        $stmt = Database::pdo()->prepare('SELECT id, name, email, role, status FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user']['id']]);
        $row = $stmt->fetch();
        if (!$row || $row['status'] !== 'active') {
            self::logout();
            return self::$current = null;
        }

        self::$current = ['id' => (int) $row['id'], 'name' => $row['name'], 'email' => $row['email'], 'role' => $row['role']];
        $_SESSION['user'] = self::$current;
        return self::$current;
    }

    // Requires a logged-in session; redirects to the login page (preserving the current URL) otherwise.
    public static function require(): array
    {
        $user = self::user();
        if (!$user) {
            $redirect = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: ' . url('/login.php') . '?redirect=' . urlencode($redirect));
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
            header('Location: ' . url('/pages/dashboard.php'));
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
