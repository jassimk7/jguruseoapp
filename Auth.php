<?php
// File: src/Auth.php
// Authentication helper.

class Auth {
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
    }

    public static function user(): ?array {
        self::start();
        if (!empty($_SESSION['user_id'])) {
            $pdo = Db::get();
            $stmt = $pdo->prepare('SELECT id, email, plan_id, api_key, created_at FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            return $user ?: null;
        }
        return null;
    }

    public static function loginById(int $id): void {
        self::start();
        $_SESSION['user_id'] = $id;
    }

    public static function logout(): void {
        self::start();
        session_unset();
        session_destroy();
    }
}
