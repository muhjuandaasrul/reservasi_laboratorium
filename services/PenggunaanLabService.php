<?php
declare(strict_types=1);

class PenggunaanLabService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Mencatat waktu mulai penggunaan aktual lab untuk peminjaman berstatus 'disetujui'.
     *
     * @return array{ok: bool, message: string}
     */
    public function mulaiPenggunaan(int $peminjamanId, int $actorUserId, string $role): array
    {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare("SELECT * FROM peminjaman WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $peminjamanId]);
            $peminjaman = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$peminjaman) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Data peminjaman tidak ditemukan.'];
            }

            if ($role !== 'admin' && (int) $peminjaman['user_id'] !== $actorUserId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Akses ditolak untuk memulai penggunaan lab ini.'];
            }

            if ($peminjaman['status'] !== 'disetujui') {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Penggunaan lab hanya dapat dimulai jika peminjaman berstatus disetujui.'];
            }

            $sql = "INSERT INTO penggunaan_lab (
                        peminjaman_id,
                        waktu_mulai_aktual,
                        dicatat_oleh
                    ) VALUES (
                        :peminjaman_id,
                        NOW(),
                        :dicatat_oleh
                    )
                    ON DUPLICATE KEY UPDATE
                        waktu_mulai_aktual = COALESCE(waktu_mulai_aktual, NOW()),
                        dicatat_oleh = VALUES(dicatat_oleh)";

            $stmtIns = $this->pdo->prepare($sql);
            $stmtIns->execute([
                ':peminjaman_id' => $peminjamanId,
                ':dicatat_oleh'  => $actorUserId,
            ]);

            $stmtLog = $this->pdo->prepare(
                "INSERT INTO log_aktivitas (user_id, aksi, target_tabel, target_id, keterangan)
                 VALUES (:user_id, 'mulai_penggunaan_lab', 'penggunaan_lab', :target_id, 'Waktu mulai aktual dicatat')"
            );
            $stmtLog->execute([
                ':user_id'   => $actorUserId,
                ':target_id' => $peminjamanId,
            ]);

            $this->pdo->commit();
            return ['ok' => true, 'message' => 'Waktu mulai penggunaan laboratorium berhasil dicatat.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => 'Gagal mencatat mulai penggunaan lab: ' . $e->getMessage()];
        }
    }

    /**
     * Menyelesaikan penggunaan lab, menyimpan kondisi & catatan, serta mengubah status peminjaman menjadi 'selesai'.
     *
     * @return array{ok: bool, message: string}
     */
    public function selesaiPenggunaan(
        int $peminjamanId,
        int $actorUserId,
        string $role,
        string $kondisiLab = 'baik',
        ?string $catatanPenggunaan = null
    ): array {
        $allowedKondisi = ['baik', 'ada_kendala', 'perlu_perbaikan'];
        if (!in_array($kondisiLab, $allowedKondisi, true)) {
            return ['ok' => false, 'message' => 'Kondisi laboratorium tidak valid.'];
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare("SELECT * FROM peminjaman WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $peminjamanId]);
            $peminjaman = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$peminjaman) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Data peminjaman tidak ditemukan.'];
            }

            if ($role !== 'admin' && (int) $peminjaman['user_id'] !== $actorUserId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Akses ditolak untuk menyelesaikan penggunaan lab ini.'];
            }

            if (!in_array($peminjaman['status'], ['disetujui', 'selesai'], true)) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Status peminjaman tidak valid untuk dicatat selesai.'];
            }

            $sqlPenggunaan = "INSERT INTO penggunaan_lab (
                                peminjaman_id,
                                waktu_mulai_aktual,
                                waktu_selesai_aktual,
                                kondisi_lab,
                                catatan_penggunaan,
                                dicatat_oleh
                              ) VALUES (
                                :peminjaman_id,
                                NOW(),
                                NOW(),
                                :kondisi_lab,
                                :catatan_penggunaan,
                                :dicatat_oleh
                              )
                              ON DUPLICATE KEY UPDATE
                                waktu_mulai_aktual = COALESCE(waktu_mulai_aktual, NOW()),
                                waktu_selesai_aktual = NOW(),
                                kondisi_lab = VALUES(kondisi_lab),
                                catatan_penggunaan = VALUES(catatan_penggunaan),
                                dicatat_oleh = VALUES(dicatat_oleh)";

            $stmtPeng = $this->pdo->prepare($sqlPenggunaan);
            $stmtPeng->execute([
                ':peminjaman_id'      => $peminjamanId,
                ':kondisi_lab'        => $kondisiLab,
                ':catatan_penggunaan' => $catatanPenggunaan !== null ? trim($catatanPenggunaan) : null,
                ':dicatat_oleh'       => $actorUserId,
            ]);

            $stmtUpdPeminjaman = $this->pdo->prepare(
                "UPDATE peminjaman SET status = 'selesai' WHERE id = :id"
            );
            $stmtUpdPeminjaman->execute([':id' => $peminjamanId]);

            if ($kondisiLab === 'perlu_perbaikan') {
                $stmtLab = $this->pdo->prepare(
                    "UPDATE lab SET status = 'perawatan' WHERE id = :lab_id"
                );
                $stmtLab->execute([':lab_id' => (int) $peminjaman['lab_id']]);
            }

            $stmtLog = $this->pdo->prepare(
                "INSERT INTO log_aktivitas (user_id, aksi, target_tabel, target_id, keterangan)
                 VALUES (:user_id, 'selesai_penggunaan_lab', 'penggunaan_lab', :target_id, :keterangan)"
            );
            $stmtLog->execute([
                ':user_id'    => $actorUserId,
                ':target_id'  => $peminjamanId,
                ':keterangan' => "Selesai pakai, kondisi lab: {$kondisiLab}",
            ]);

            $this->pdo->commit();
            return ['ok' => true, 'message' => 'Penggunaan laboratorium berhasil diselesaikan.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => 'Gagal menyelesaikan penggunaan lab: ' . $e->getMessage()];
        }
    }
}