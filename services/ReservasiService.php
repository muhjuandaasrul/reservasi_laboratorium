<?php
declare(strict_types=1);

class ReservasiService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Cek apakah ada bentrok jadwal pada laboratorium & tanggal tertentu.
     * Bentrok terjadi jika: jam_mulai_baru < jam_selesai_lama AND jam_selesai_baru > jam_mulai_lama.
     */
    public function hasScheduleConflict(
        int $laboratoriumId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $excludeReservasiId = null
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM reservasi
                WHERE laboratorium_id = :laboratorium_id
                  AND tanggal = :tanggal
                  AND status IN ('pending', 'approved', 'digunakan', 'in_use')
                  AND (:jam_mulai < jam_selesai AND :jam_selesai > jam_mulai)";

        if ($excludeReservasiId !== null) {
            $sql .= " AND id != :exclude_id";
        }

        $stmt = $this->pdo->prepare($sql);
        $params = [
            ':laboratorium_id' => $laboratoriumId,
            ':tanggal'         => $tanggal,
            ':jam_mulai'       => $jamMulai,
            ':jam_selesai'     => $jamSelesai,
        ];

        if ($excludeReservasiId !== null) {
            $params[':exclude_id'] = $excludeReservasiId;
        }

        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Proses bisnis pengajuan reservasi laboratorium oleh mahasiswa.
     *
     * @return array{ok: bool, message: string, data?: array<string, mixed>}
     */
    public function ajukanReservasi(
        int $userId,
        int $laboratoriumId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        string $keperluan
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
                'message' => 'Keperluan penggunaan laboratorium wajib diisi.'
            ];
        }

        try {
            $this->pdo->beginTransaction();

            $stmtLab = $this->pdo->prepare("SELECT id FROM laboratorium WHERE id = :id LIMIT 1");
            $stmtLab->execute([':id' => $laboratoriumId]);
            if (!$stmtLab->fetch()) {
                $this->pdo->rollBack();
                return [
                    'ok' => false,
                    'message' => 'Laboratorium tidak ditemukan.'
                ];
            }

            if ($this->hasScheduleConflict($laboratoriumId, $tanggal, $jamMulai, $jamSelesai)) {
                $this->pdo->rollBack();
                return [
                    'ok' => false,
                    'message' => 'Jadwal bentrok dengan reservasi lain pada laboratorium tersebut.'
                ];
            }

            $sql = "INSERT INTO reservasi (
                        user_id,
                        laboratorium_id,
                        tanggal,
                        jam_mulai,
                        jam_selesai,
                        keperluan,
                        status,
                        created_at
                    ) VALUES (
                        :user_id,
                        :laboratorium_id,
                        :tanggal,
                        :jam_mulai,
                        :jam_selesai,
                        :keperluan,
                        'pending',
                        NOW()
                    )";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':user_id'         => $userId,
                ':laboratorium_id' => $laboratoriumId,
                ':tanggal'         => $tanggal,
                ':jam_mulai'       => $jamMulai,
                ':jam_selesai'     => $jamSelesai,
                ':keperluan'       => $keperluanClean,
            ]);

            $reservasiId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            return [
                'ok' => true,
                'message' => 'Reservasi berhasil diajukan dan menunggu persetujuan admin.',
                'data' => [
                    'id'     => $reservasiId,
                    'status' => 'pending',
                ]
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'ok' => false,
                'message' => 'Gagal memproses pengajuan reservasi: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Proses bisnis verifikasi/persetujuan/penolakan reservasi oleh admin.
     *
     * @return array{ok: bool, message: string}
     */
    public function prosesPersetujuan(
        int $reservasiId,
        string $statusBaru,
        ?string $catatanAdmin = null
    ): array {
        $allowed = ['approved', 'rejected', 'cancelled'];
        if (!in_array($statusBaru, $allowed, true)) {
            return [
                'ok' => false,
                'message' => 'Status persetujuan tidak valid.'
            ];
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare("SELECT * FROM reservasi WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $reservasiId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $this->pdo->rollBack();
                return [
                    'ok' => false,
                    'message' => 'Data reservasi tidak ditemukan.'
                ];
            }

            if ($statusBaru === 'approved') {
                $conflict = $this->hasScheduleConflict(
                    (int) $row['laboratorium_id'],
                    (string) $row['tanggal'],
                    (string) $row['jam_mulai'],
                    (string) $row['jam_selesai'],
                    $reservasiId
                );

                if ($conflict) {
                    $this->pdo->rollBack();
                    return [
                        'ok' => false,
                        'message' => 'Reservasi tidak dapat disetujui karena jadwal bentrok.'
                    ];
                }
            }

            $upd = $this->pdo->prepare(
                "UPDATE reservasi
                 SET status = :status,
                     catatan_admin = :catatan_admin,
                     updated_at = NOW()
                 WHERE id = :id"
            );
            $upd->execute([
                ':status'        => $statusBaru,
                ':catatan_admin' => $catatanAdmin !== null ? trim($catatanAdmin) : null,
                ':id'            => $reservasiId,
            ]);

            $this->pdo->commit();

            return [
                'ok' => true,
                'message' => "Status reservasi berhasil diubah menjadi '{$statusBaru}'."
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'ok' => false,
                'message' => 'Gagal memperbarui status reservasi: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Pembatalan reservasi milik mahasiswa saat status masih 'pending'.
     *
     * @return array{ok: bool, message: string}
     */
    public function batalkanReservasi(int $reservasiId, int $userId): array
    {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                "SELECT id, user_id, status FROM reservasi WHERE id = :id FOR UPDATE"
            );
            $stmt->execute([':id' => $reservasiId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Reservasi tidak ditemukan.'];
            }

            if ((int) $row['user_id'] !== $userId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Tidak berhak membatalkan reservasi milik pengguna lain.'];
            }

            if ($row['status'] !== 'pending') {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Reservasi hanya bisa dibatalkan selama berstatus pending.'];
            }

            $upd = $this->pdo->prepare(
                "UPDATE reservasi SET status = 'cancelled', updated_at = NOW() WHERE id = :id"
            );
            $upd->execute([':id' => $reservasiId]);

            $this->pdo->commit();
            return ['ok' => true, 'message' => 'Reservasi berhasil dibatalkan.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => 'Gagal membatalkan reservasi: ' . $e->getMessage()];
        }
    }

    /**
     * Mengambil daftar reservasi (difilter per user jika bukan admin/daftar pribadi).
     *
     * @return array<int, array<string, mixed>>
     */
    public function daftarReservasi(?int $userId = null, ?string $status = null): array
    {
        $sql = "SELECT r.*,
                       u.nama AS nama_user,
                       l.nama_lab
                FROM reservasi r
                LEFT JOIN users u ON r.user_id = u.id
                LEFT JOIN laboratorium l ON r.laboratorium_id = l.id
                WHERE 1=1";
        $params = [];

        if ($userId !== null) {
            $sql .= " AND r.user_id = :user_id";
            $params[':user_id'] = $userId;
        }

        if ($status !== null && $status !== '') {
            $sql .= " AND r.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY r.tanggal DESC, r.jam_mulai DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}