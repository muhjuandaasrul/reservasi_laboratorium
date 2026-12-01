<?php
declare(strict_types=1);

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");

require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$data = json_decode(file_get_contents("php://input"), true) ?? [];
$allowedStatus = ['tersedia', 'perawatan', 'tidak_aktif'];

$pdo = Database::getConnection();

switch ($method) {
    case 'GET':
        if ($id !== null) {
            $stmt = $pdo->prepare("SELECT * FROM lab WHERE id = ?");
            $stmt->execute([$id]);
            $lab = $stmt->fetch();
            if ($lab) {
                echo json_encode(['status' => 'success', 'data' => $lab]);
            } else {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'Lab tidak ditemukan']);
            }
        } else {
            $stmt = $pdo->query("SELECT * FROM lab ORDER BY id ASC");
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
        }
        break;

    case 'POST':
        if (empty($data['kode_lab']) || empty($data['nama_lab']) || !isset($data['kapasitas'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'kode_lab, nama_lab, dan kapasitas wajib diisi']);
            exit;
        }

        $status = $data['status'] ?? 'tersedia';
        if (!in_array($status, $allowedStatus, true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Status harus tersedia, perawatan, atau tidak_aktif']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO lab (kode_lab, nama_lab, kapasitas, status) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                strtoupper(trim((string) $data['kode_lab'])),
                trim((string) $data['nama_lab']),
                max(0, (int) $data['kapasitas']),
                $status
            ]);
            http_response_code(201);
            echo json_encode([
                'status' => 'success',
                'message' => 'Data lab berhasil ditambahkan',
                'id' => (int) $pdo->lastInsertId()
            ]);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Kode lab sudah digunakan atau input tidak valid']);
        }
        break;

    case 'PUT':
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Parameter ID wajib disertakan di URL (?id=1)']);
            exit;
        }

        $cek = $pdo->prepare("SELECT * FROM lab WHERE id = ?");
        $cek->execute([$id]);
        $existing = $cek->fetch();
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Lab tidak ditemukan']);
            exit;
        }

        $kodeLab = isset($data['kode_lab']) ? strtoupper(trim((string) $data['kode_lab'])) : $existing['kode_lab'];
        $namaLab = isset($data['nama_lab']) ? trim((string) $data['nama_lab']) : $existing['nama_lab'];
        $kapasitas = isset($data['kapasitas']) ? max(0, (int) $data['kapasitas']) : (int) $existing['kapasitas'];
        $status = $data['status'] ?? $existing['status'];

        if (!in_array($status, $allowedStatus, true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Status harus tersedia, perawatan, atau tidak_aktif']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("UPDATE lab SET kode_lab = ?, nama_lab = ?, kapasitas = ?, status = ? WHERE id = ?");
            $stmt->execute([$kodeLab, $namaLab, $kapasitas, $status, $id]);
            echo json_encode(['status' => 'success', 'message' => 'Data lab berhasil diperbarui']);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui data lab (kemungkinan kode_lab duplikat)']);
        }
        break;

    case 'DELETE':
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Parameter ID wajib disertakan di URL (?id=1)']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM lab WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'Lab tidak ditemukan']);
                exit;
            }
            echo json_encode(['status' => 'success', 'message' => 'Data lab berhasil dihapus']);
        } catch (PDOException $e) {
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => 'Lab tidak dapat dihapus karena masih memiliki data peminjaman']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method tidak didukung']);
        break;
}