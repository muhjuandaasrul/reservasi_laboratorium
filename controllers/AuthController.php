<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/session.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/validator.php';
require_once __DIR__ . '/../security/audit.php';

$pdo = Database::getConnection();
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::verify($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Token CSRF tidak valid.');
    }

    if ($action === 'register') {
        $errors = Validator::validateRegister($_POST);
        if (!empty($errors)) {
            $_SESSION['error'] = implode('<br>', $errors);
            header('Location: ../views/register.php');
            exit;
        }

        $nama = Validator::sanitize((string)$_POST['nama']);
        $email = strtolower(trim((string)$_POST['email']));
        $passwordHash = password_hash((string)$_POST['password'], PASSWORD_DEFAULT);
        $role = 'mahasiswa';

        $stmt = $pdo->prepare('SELECT id FROM user WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = 'Email sudah terdaftar.';
            header('Location: ../views/register.php');
            exit;
        }

        $insert = $pdo->prepare('INSERT INTO user (nama, email, password, role) VALUES (?, ?, ?, ?)');
        $insert->execute([$nama, $email, $passwordHash, $role]);
        $newUserId = (int)$pdo->lastInsertId();

        AuditLog::record($newUserId, 'REGISTER', 'user', $newUserId, "Registrasi akun mahasiswa: {$email}");

        $_SESSION['success'] = 'Registrasi berhasil. Silakan login.';
        header('Location: ../views/login.php');
        exit;
    }

    if ($action === 'login') {
        $errors = Validator::validateLogin($_POST);
        if (!empty($errors)) {
            $_SESSION['error'] = implode('<br>', $errors);
            header('Location: ../views/login.php');
            exit;
        }

        $email = strtolower(trim((string)$_POST['email']));
        $password = (string)$_POST['password'];

        $stmt = $pdo->prepare('SELECT id, nama, email, password, role FROM user WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string)$user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['nama'] = (string)$user['nama'];
            $_SESSION['email'] = (string)$user['email'];
            $_SESSION['role'] = (string)$user['role'];

            AuditLog::record((int)$user['id'], 'LOGIN', 'user', (int)$user['id'], "Login berhasil sebagai {$user['role']}");

            if ($user['role'] === 'admin') {
                header('Location: ../views/admin_dashboard.php');
            } else {
                header('Location: ../views/mahasiswa_dashboard.php');
            }
            exit;
        }

        $_SESSION['error'] = 'Email atau password salah.';
        header('Location: ../views/login.php');
        exit;
    }
}

if ($action === 'logout') {
    $currentUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    if ($currentUserId !== null) {
        AuditLog::record($currentUserId, 'LOGOUT', 'user', $currentUserId, 'Logout dari sistem');
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }
    session_destroy();
    header('Location: ../views/login.php');
    exit;
}