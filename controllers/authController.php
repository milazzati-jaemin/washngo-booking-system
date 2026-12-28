<?php
require_once __DIR__ . '/../config/csrf.php';

class AuthController {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function register(array $input): array {
        if (!verify_csrf($input['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid form token. Please refresh.'];
        }

        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';

        if ($username === '' || strlen($password) < 6) {
            return ['ok' => false, 'message' => 'Enter a username and password (min 6 chars).'];
        }

        $check = $this->pdo->prepare('SELECT user_id FROM users WHERE username = :username LIMIT 1');
        $check->execute([':username' => $username]);
        if ($check->fetch()) {
            return ['ok' => false, 'message' => 'Username already taken.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare('
            INSERT INTO users (username, role, password)
            VALUES (:username, :role, :password)
        ');
        $stmt->execute([
            ':username' => $username,
            ':role'     => 'Student',
            ':password' => $hash,
        ]);

        return ['ok' => true, 'message' => 'Account created. You can log in now.'];
    }

    public function login(array $input, string $expectedRole = 'Student'): array {
        if (!verify_csrf($input['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid form token. Please refresh.'];
        }

        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';

        $stmt = $this->pdo->prepare('
            SELECT user_id, username, role, password
            FROM users
            WHERE username = :username
            LIMIT 1
        ');
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            return ['ok' => false, 'message' => 'Wrong username or password.'];
        }

        if ($user['role'] !== $expectedRole) {
            return ['ok' => false, 'message' => 'Please use the right sign-in page for your role.'];
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);

        $_SESSION['user_id']  = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];

        $redirect = ($user['role'] === 'Laundry Manager')
            ? '/washngo/public/index.php?page=manager-dashboard'
            : '/washngo/public/index.php?page=student-dashboard';

        return ['ok' => true, 'redirect' => $redirect];
    }

    public function logout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        session_destroy();
        header('Location: /washngo/public/index.php?page=login');
        exit;
    }
}