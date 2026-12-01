<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';

class RBAC
{
    public static function checkAuth(string $redirectUrl = '../views/login.php'): void
    {
        if (!isset($_SESSION['user_id'])) {
            header("Location: $redirectUrl");
            exit;
        }
    }

    public static function requireRole(array $allowedRoles, string $forbiddenUrl = '../views/login.php'): void
    {
        self::checkAuth();
        $currentRole = $_SESSION['role'] ?? '';
        if (!in_array($currentRole, $allowedRoles, true)) {
            http_response_code(403);
            header("Location: $forbiddenUrl");
            exit;
        }
    }

    public static function guestOnly(string $redirectUrl = '../views/mahasiswa_dashboard.php'): void
    {
        if (isset($_SESSION['user_id'])) {
            if (($_SESSION['role'] ?? '') === 'admin') {
                header('Location: ../views/admin_dashboard.php');
            } else {
                header("Location: $redirectUrl");
            }
            exit;
        }
    }
}