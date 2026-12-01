<?php
declare(strict_types=1);

class PeminjamanService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Cek bentrok jadwal peminjaman pada lab & tanggal tertentu.
     * Status 'ditolak' dan 'dibatalkan' tidak memblokir jadwal.
     */
    public function cekBentrokJadwal(
        int $labId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $excludePeminjamanId = null
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM peminjaman
                WHERE lab_id = :lab_id
                  AND tanggal = :tanggal
                  AND status IN ('pending', 'disetujui', 'selesai')
                  AND (:jam_mulai < jam_selesai AND :jam_selesai > jam_mulai)";

        if ($excludePeminjamanId !== null) {
            $sql .= " AND id != :exclude_id";
        }

        $stmt = $this->pdo->prepare($sql);
        $params = [
            ':lab_id'       => $labId,
            ':tanggal'      => $tanggal,
            ':jam_mulai'    => $jamMulai,
            ':jam_selesai'  => $jamSelesai,
        ];

        if ($excludePeminjamanId !== null) {
            $params[':exclude_id'] = $excludePeminjamanId;
        }

        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Proses bisnis pengajuan peminjaman laboratorium oleh mahasiswa.
     *
     * @return array{ok: bool, message: string, data?: array<string, mixed>}
     */
    public function ajukanPeminjaman(
        int $userId,
        int $labId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        string $keperluan,
        int $jumlahPeserta = 1
    ): array {
        $keperluanClean = trim($keperluan);

        if ($tanggal === '' || $jamMulai === '' || $jamSelesai === '') {
            return [
                'ok' => false,
                'message' => 'Tanggal, jam mulai, dan jam selesai wajib diisi.'
            ];
        }

        if (strtotime($jamSelesai) <= strtotime($jamMulai)) {
            return [
                'ok' => false,
                'message' => 'Jam selesai harus lebih besar dari jam mulai.'
            ];
        }

        if ($keperluanClean === '') {
            return [
                'ok' => false,
                'message' => 'Keperluan peminjaman laboratorium wajib diisi.'
            ];
        }

        if ($jumlahPeserta < 1) {
            return [
                'ok' => false,
                'message' => 'Jumlah peserta minimal 1 orang.'
            ];
        }

        try {
            $this->pdo->beginTransaction();

            $stmtLab = $this->pdo->prepare(
                "SELECT id, nama_lab, kapasitas, status FROM lab WHERE id = :id LIMIT 1"
            );
            $stmtLab->execute([':id' => $labId]);
            $lab = $stmtLab->fetch(PDO::FETCH_ASSOC);

            if (!$lab) {
                $this->pdo->rollBack();
                return [
                    'ok' => false,
                    'message' => 'Data laboratorium tidak ditemukan.'
                ];
            }

            if ($lab['status'] !== 'tersedia') {
                $this->pdo->rollBack();
                return [
                    'ok' => false,
                    'message' => "Laboratorium '{$lab['nama_lab']}' sedang berstatus '{$lab['status']}' dan tidak dapat dipinjam."
                ];
            }

            if ($jumlahPeserta > (int) $lab['kapasitas']) {
                $this->pdo->rollBack();
                return [
                    'ok' => false,
                    'message' => "Jumlah peserta ({$jumlahPeserta}) melebihi kapasitas lab ({$lab['kapasitas']})."
                ];
            }

            if ($this->cekBentrokJadwal($labId, $tanggal, $jamMulai, $jamSelesai)) {
                $this->pdo->rollBack();
                return [
                    'ok' => false,
                    'message' => 'Jadwal bentrok dengan peminjaman lain pada laboratorium dan jam tersebut.'
                ];
            }

            $sql = "INSERT INTO peminjaman (
                        user_id,
                        lab_id,
                        tanggal,
                        jam_mulai,
                        jam_selesai,
                        keperluan,
                        jumlah_peserta,
                        status
                    ) VALUES (
                        :user_id,
                        :lab_id,
                        :tanggal,
                        :jam_mulai,
                        :jam_selesai,
                        :keperluan,
                        :jumlah_peserta,
                        'pending'
                    )";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':user_id'         => $userId,
                ':lab_id'          => $labId,
                ':tanggal'         => $tanggal,
                ':jam_mulai'       => $jamMulai,
                ':jam_selesai'     => $jamSelesai,
                ':keperluan'       => $keperluanClean,
                ':jumlah_peserta'  => $jumlahPeserta,
            ]);

            $peminjamanId = (int) $this->pdo->lastInsertId();
            $this->catatLog($userId, 'ajukan_peminjaman', 'peminjaman', $peminjamanId, "Mengajukan peminjaman lab ID {$labId} pada {$tanggal}");

            $this->pdo->commit();

            return [
                'ok' => true,
                'message' => 'Peminjaman berhasil diajukan dan menunggu persetujuan admin.',
                'data' => [
                    'id'     => $peminjamanId,
                    'status' => 'pending',
                ]
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'ok' => false,
                'message' => 'Gagal memproses pengajuan peminjaman: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Proses bisnis persetujuan / penolakan peminjaman oleh admin.
     *
     * @return array{ok: bool, message: string}
     */
    public function prosesKeputusanAdmin(
        int $peminjamanId,
        int $adminUserId,
        string $statusBaru,
        ?string $catatanAdmin = null
    ): array {
        $allowed = ['disetujui', 'ditolak'];
        if (!in_array($statusBaru, $allowed, true)) {
            return [
                'ok' => false,
                'message' => 'Status keputusan admin tidak valid (gunakan disetujui atau ditolak).'
            ];
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare("SELECT * FROM peminjaman WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $peminjamanId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $this->pdo->rollBack();
                return [
                    'ok' => false,
                    'message' => 'Data peminjaman tidak ditemukan.'
                ];
            }

            if ($statusBaru === 'disetujui') {
                $bentrok = $this->cekBentrokJadwal(
                    (int) $row['lab_id'],
                    (string) $row['tanggal'],
                    (string) $row['jam_mulai'],
                    (string) $row['jam_selesai'],
                    $peminjamanId
                );

                if ($bentrok) {
                    $this->pdo->rollBack();
                    return [
                        'ok' => false,
                        'message' => 'Peminjaman tidak dapat disetujui karena jadwal bentrok dengan jadwal lain.'
                    ];
                }
            }

            $upd = $this->pdo->prepare(
                "UPDATE peminjaman
                 SET status = :status,
                     catatan_admin = :catatan_admin,
                     approved_by = :approved_by
                 WHERE id = :id"
            );
            $upd->execute([
                ':status'        => $statusBaru,
                ':catatan_admin' => $catatanAdmin !== null ? trim($catatanAdmin) : null,
                ':approved_by'   => $adminUserId,
                ':id'            => $peminjamanId,
            ]);

            $this->catatLog(
                $adminUserId,
                $statusBaru === 'disetujui' ? 'setujui_peminjaman' : 'tolak_peminjaman',
                'peminjaman',
                $peminjamanId,
                "Status diubah menjadi '{$statusBaru}'"
            );

            $this->pdo->commit();

            return [
                'ok' => true,
                'message' => "Peminjaman berhasil diubah menjadi '{$statusBaru}'."
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'ok' => false,
                'message' => 'Gagal memperbarui keputusan peminjaman: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Pembatalan peminjaman milik mahasiswa sendiri selama status masih 'pending'.
     *
     * @return array{ok: bool, message: string}
     */
    public function batalkanPeminjaman(int $peminjamanId, int $userId): array
    {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                "SELECT id, user_id, status FROM peminjaman WHERE id = :id FOR UPDATE"
            );
            $stmt->execute([':id' => $peminjamanId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Data peminjaman tidak ditemukan.'];
            }

            if ((int) $row['user_id'] !== $userId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Tidak berhak membatalkan peminjaman milik pengguna lain.'];
            }

            if ($row['status'] !== 'pending') {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Peminjaman hanya dapat dibatalkan saat berstatus pending.'];
            }

            $upd = $this->pdo->prepare("UPDATE peminjaman SET status = 'dibatalkan' WHERE id = :id");
            $upd->execute([':id' => $peminjamanId]);

            $this->catatLog($userId, 'batalkan_peminjaman', 'peminjaman', $peminjamanId, 'Dibatalkan oleh peminjam');

            $this->pdo->commit();
            return ['ok' => true, 'message' => 'Peminjaman berhasil dibatalkan.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => 'Gagal membatalkan peminjaman: ' . $e->getMessage()];
        }
    }

    /**
     * Mengambil daftar peminjaman beserta nama peminjam dan data lab.
     *
     * @return array<int, array<string, mixed>>
     */
    public function daftarPeminjaman(?int $userId = null, ?string $status = null): array
    {
        $sql = "SELECT p.*,
                       u.nama AS nama_peminjam,
                       l.kode_lab,
                       l.nama_lab
                FROM peminjaman p
                INNER JOIN user u ON p.user_id = u.id
                INNER JOIN lab l ON p.lab_id = l.id
                WHERE 1=1";
        $params = [];

        if ($userId !== null) {
            $sql .= " AND p.user_id = :user_id";
            $params[':user_id'] = $userId;
        }

        if ($status !== null && $status !== '') {
            $sql .= " AND p.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY p.tanggal DESC, p.jam_mulai DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function catatLog(
        ?int $userId,
        string $aksi,
        string $targetTabel,
        ?int $targetId,
        ?string $keterangan = null
    ): void {
        $stmt = $this->pdo->prepare(
            "INSERT INTO log_aktivitas (user_id, aksi, target_tabel, target_id, keterangan)
             VALUES (:user_id, :aksi, :target_tabel, :target_id, :keterangan)"
        );
        $stmt->execute([
            ':user_id'      => $userId,
            ':aksi'         => $aksi,
            ':target_tabel' => $targetTabel,
            ':target_id'    => $targetId,
            ':keterangan'   => $keterangan,
        ]);
    }
}