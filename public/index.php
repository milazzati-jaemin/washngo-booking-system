<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/AuthController.php';

$page = $_GET['page'] ?? 'home';

switch ($page) {
    case 'login':
        require __DIR__ . '/../views/auth/login.php';
        break;

    case 'register':
        require __DIR__ . '/../views/auth/register.php';
        break;

    case 'manager-login':
        require __DIR__ . '/../views/auth/manager_login.php';
        break;

    case 'logout':
        $auth = new AuthController($pdo);
        $auth->logout();
        break;

    case 'student-dashboard':
        AuthMiddleware::requireRole('Student');
        require __DIR__ . '/../views/student/dashboard.php';
        break;

    case 'manager-dashboard':
        AuthMiddleware::requireRole('Laundry Manager');
        require __DIR__ . '/../views/manager/dashboard.php';
        break;

    case 'home':
    default:
        if (empty($_SESSION['user_id'])) {
            header('Location: /washngo/public/index.php?page=login');
            exit;
        }

        $role = $_SESSION['role'] ?? 'Student';
        if ($role === 'Laundry Manager') {
            header('Location: /washngo/public/index.php?page=manager-dashboard');
        } else {
            header('Location: /washngo/public/index.php?page=student-dashboard');
        }
        exit;
}