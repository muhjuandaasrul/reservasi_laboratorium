<?php
declare(strict_types=1);

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");

require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$data = json_decode(file_get_contents("php://input"), true) ?? [];
$allowedStatus = ['pending', 'disetujui', 'ditolak', 'selesai', 'dibatalkan'];

$pdo = Database::getConnection();

switch ($method) {
    case 'GET':
        $sql = "SELECT p.*, u.nama AS nama_peminjam, l.kode_lab, l.nama_lab, a.nama AS nama_approver
                FROM peminjaman p
                JOIN user u ON p.user_id = u.id
                JOIN lab l ON p.lab_id = l.id
                LEFT JOIN user a ON p.approved_by = a.id";
        if ($id !== null) {
            $stmt = $pdo->prepare($sql . " WHERE p.id = ?");
            $stmt->execute([$id]);
            $res = $stmt->fetch();
            if ($res) {
                echo json_encode(['status' => 'success', 'data' => $res]);
            } else {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'Data peminjaman tidak ditemukan']);
            }
        } else {
            $stmt = $pdo->query($sql . " ORDER BY p.tanggal DESC, p.jam_mulai ASC");
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
        }
        break;

    case 'POST':
        $required = ['user_id', 'lab_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'keperluan', 'jumlah_peserta'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => "Field {$field} wajib diisi"]);
                exit;
            }
        }

        if ($data['jam_selesai'] <= $data['jam_mulai']) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'jam_selesai harus lebih besar dari jam_mulai']);
            exit;
        }

        $cek = $pdo->prepare("SELECT COUNT(*) FROM peminjaman
                              WHERE lab_id = ? AND tanggal = ? AND status IN ('pending', 'disetujui')
                              AND (jam_mulai < ? AND jam_selesai > ?)");
        $cek->execute([
            (int) $data['lab_id'],
            (string) $data['tanggal'],
            (string) $data['jam_selesai'],
            (string) $data['jam_mulai']
        ]);
        if ((int) $cek->fetchColumn() > 0) {
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => 'Jadwal bentrok! Lab sudah dipesan pada rentang waktu tersebut.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO peminjaman
                                   (user_id, lab_id, tanggal, jam_mulai, jam_selesai, keperluan, jumlah_peserta, status)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([
                (int) $data['user_id'],
                (int) $data['lab_id'],
                (string) $data['tanggal'],
                (string) $data['jam_mulai'],
                (string) $data['jam_selesai'],
                trim((string) $data['keperluan']),
                max(1, (int) $data['jumlah_peserta'])
            ]);

            http_response_code(201);
            echo json_encode([
                'status' => 'success',
                'message' => 'Pengajuan reservasi berhasil dikirim',
                'id' => (int) $pdo->lastInsertId()
            ]);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan peminjaman. Pastikan user_id dan lab_id valid.']);
        }
        break;

    case 'PUT':
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Parameter ID peminjaman wajib diisi (?id=1)']);
            exit;
        }

        $cek = $pdo->prepare("SELECT * FROM peminjaman WHERE id = ?");
        $cek->execute([$id]);
        $existing = $cek->fetch();
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Data peminjaman tidak ditemukan']);
            exit;
        }

        $status = $data['status'] ?? $existing['status'];
        if (!in_array($status, $allowedStatus, true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Status tidak valid']);
            exit;
        }

        $catatanAdmin = array_key_exists('catatan_admin', $data) ? $data['catatan_admin'] : $existing['catatan_admin'];
        $approvedBy = array_key_exists('approved_by', $data)
            ? ($data['approved_by'] !== null ? (int) $data['approved_by'] : null)
            : $existing['approved_by'];

        try {
            $stmt = $pdo->prepare("UPDATE peminjaman SET status = ?, catatan_admin = ?, approved_by = ? WHERE id = ?");
            $stmt->execute([$status, $catatanAdmin, $approvedBy, $id]);
            echo json_encode(['status' => 'success', 'message' => 'Status peminjaman berhasil diperbarui']);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui peminjaman. Periksa approved_by.']);
        }
        break;

    case 'DELETE':
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Parameter ID wajib disertakan di URL (?id=1)']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM peminjaman WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Data peminjaman tidak ditemukan']);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Data peminjaman berhasil dihapus']);
        break;

    default:
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method tidak didukung']);
        break;
}