<?php

require_once __DIR__ . '/JWT.php';
require_once __DIR__ . '/Response.php';

class Auth
{
    private static ?array $user = null;

    public static function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (!$header && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strcasecmp($name, 'Authorization') === 0) {
                    $header = $value;
                    break;
                }
            }
        }
        if ($header && preg_match('/Bearer\s+(\S+)/', $header, $m)) {
            return $m[1];
        }
        return null;
    }

    // Verifies the bearer token and returns the payload (id, name, email, role). Halts request on failure.
    public static function require(): array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $token = self::bearerToken();
        if (!$token) {
            Response::error('Authentication required', 401);
        }
        $payload = JWT::decode($token);
        if (!$payload) {
            Response::error('Invalid or expired session, please log in again', 401);
        }
        self::$user = $payload;
        return $payload;
    }

    // Requires the current user to have one of the given roles.
    public static function requireRole(array $roles): array
    {
        $user = self::require();
        if (!in_array($user['role'], $roles, true)) {
            Response::error('You do not have permission to perform this action', 403);
        }
        return $user;
    }
}
