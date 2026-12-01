<?php
declare(strict_types=1);

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';
$data = json_decode(file_get_contents("php://input"), true) ?? [];

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method tidak diizinkan. Gunakan POST.']);
    exit;
}

$pdo = Database::getConnection();

if ($action === 'register') {
    if (empty($data['nama']) || empty($data['email']) || empty($data['password'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Nama, email, dan password wajib diisi.']);
        exit;
    }

    $email = strtolower(trim((string) $data['email']));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Format email tidak valid.']);
        exit;
    }

    $role = in_array($data['role'] ?? '', ['admin', 'mahasiswa'], true) ? $data['role'] : 'mahasiswa';
    $hashedPassword = password_hash((string) $data['password'], PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare("INSERT INTO user (nama, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([trim((string) $data['nama']), $email, $hashedPassword, $role]);
        http_response_code(201);
        echo json_encode([
            'status' => 'success',
            'message' => 'Registrasi berhasil',
            'id' => (int) $pdo->lastInsertId()
        ]);
    } catch (PDOException $e) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Email sudah terdaftar atau input tidak valid.']);
    }
} elseif ($action === 'login') {
    if (empty($data['email']) || empty($data['password'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Email dan password wajib diisi.']);
        exit;
    }

    $email = strtolower(trim((string) $data['email']));
    $stmt = $pdo->prepare("SELECT id, nama, email, password, role FROM user WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify((string) $data['password'], (string) $user['password'])) {
        unset($user['password']);
        echo json_encode([
            'status' => 'success',
            'message' => 'Login berhasil',
            'data' => $user
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Email atau password salah.']);
    }
} else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Parameter ?action=register atau ?action=login diperlukan.']);
}