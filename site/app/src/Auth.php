<?php
declare(strict_types=1);

namespace App;

final class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $email = strtolower(trim($email));
        if (self::tooManyAttempts($email)) {
            return false;
        }
        $admin = Database::one('SELECT * FROM administrators WHERE email = ? AND is_active = 1', [$email]);
        $ok = $admin && password_verify($password, $admin['password_hash']);
        Database::insert(
            'INSERT INTO login_attempts (email, ip_address, succeeded, attempted_at) VALUES (?, ?, ?, NOW())',
            [$email, client_ip(), $ok ? 1 : 0]
        );
        if (!$ok) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        Database::exec('UPDATE administrators SET last_login_at = NOW() WHERE id = ?', [$admin['id']]);
        log_activity('admin_login', $email, 'admin', (int) $admin['id']);
        return true;
    }

    public static function tooManyAttempts(string $email): bool
    {
        $row = Database::one(
            'SELECT COUNT(*) AS n FROM login_attempts
             WHERE succeeded = 0 AND attempted_at > (NOW() - INTERVAL 15 MINUTE)
               AND (email = ? OR ip_address = ?)',
            [$email, client_ip()]
        );
        return ((int) ($row['n'] ?? 0)) >= 8;
    }

    public static function check(): bool
    {
        return !empty($_SESSION['admin_id']);
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return Database::one('SELECT id, email, name FROM administrators WHERE id = ? AND is_active = 1', [$_SESSION['admin_id']]);
    }

    public static function requireAdmin(): array
    {
        $user = self::user();
        if (!$user) {
            redirect('/admin/login');
        }
        return $user;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
