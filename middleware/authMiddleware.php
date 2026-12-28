<?php
class AuthMiddleware {
    public static function requireLogin(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: /washngo/public/index.php?page=login');
            exit;
        }
    }

    public static function requireRole(string $expectedRole): void {
        self::requireLogin();
        $currentRole = $_SESSION['role'] ?? '';
        if ($currentRole !== $expectedRole) {
            http_response_code(403);
            echo 'Access denied for your role.';
            exit;
        }
    }
}