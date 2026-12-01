<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class AuditLog
{
    public static function record(
        ?int $userId,
        string $aksi,
        string $targetTabel,
        ?int $targetId = null,
        ?string $keterangan = null
    ): void {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                'INSERT INTO log_aktivitas (user_id, aksi, target_tabel, target_id, keterangan)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $aksi, $targetTabel, $targetId, $keterangan]);
        } catch (Throwable $e) {
            // Jangan hentikan alur utama jika pencatatan log gagal
            error_log('Gagal mencatat audit log: ' . $e->getMessage());
        }
    }
}