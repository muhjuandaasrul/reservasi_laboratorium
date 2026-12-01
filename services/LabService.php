<?php

class LabService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll(): array
    {
        $stmt = $this->pdo->query(
            "SELECT id, kode_lab, nama_lab, kapasitas, status FROM lab ORDER BY id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, kode_lab, nama_lab, kapasitas, status FROM lab WHERE id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function existsKodeLab(string $kodeLab, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM lab WHERE kode_lab = :kode_lab AND id != :id"
            );
            $stmt->execute([
                'kode_lab' => $kodeLab,
                'id'       => $excludeId,
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM lab WHERE kode_lab = :kode_lab"
            );
            $stmt->execute(['kode_lab' => $kodeLab]);
        }

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $kodeLab   = trim((string) ($data['kode_lab'] ?? ''));
        $namaLab   = trim((string) ($data['nama_lab'] ?? ''));
        $kapasitas = (int) ($data['kapasitas'] ?? 0);
        $status    = trim((string) ($data['status'] ?? 'tersedia'));

        if ($kodeLab === '' || $namaLab === '' || $kapasitas <= 0) {
            throw new InvalidArgumentException("Kode lab, nama lab, dan kapasitas wajib diisi dengan benar.");
        }

        if ($this->existsKodeLab($kodeLab)) {
            throw new RuntimeException("Kode lab '{$kodeLab}' sudah terdaftar.");
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO lab (kode_lab, nama_lab, kapasitas, status)
             VALUES (:kode_lab, :nama_lab, :kapasitas, :status)"
        );
        $stmt->execute([
            'kode_lab'  => $kodeLab,
            'nama_lab'  => $namaLab,
            'kapasitas' => $kapasitas,
            'status'    => $status,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        if ($id <= 0 || $this->getById($id) === null) {
            throw new RuntimeException("Data laboratorium tidak ditemukan.");
        }

        $kodeLab   = trim((string) ($data['kode_lab'] ?? ''));
        $namaLab   = trim((string) ($data['nama_lab'] ?? ''));
        $kapasitas = (int) ($data['kapasitas'] ?? 0);
        $status    = trim((string) ($data['status'] ?? 'tersedia'));

        if ($kodeLab === '' || $namaLab === '' || $kapasitas <= 0) {
            throw new InvalidArgumentException("Kode lab, nama lab, dan kapasitas wajib diisi dengan benar.");
        }

        if ($this->existsKodeLab($kodeLab, $id)) {
            throw new RuntimeException("Kode lab '{$kodeLab}' sudah digunakan laboratorium lain.");
        }

        $stmt = $this->pdo->prepare(
            "UPDATE lab
             SET kode_lab = :kode_lab,
                 nama_lab = :nama_lab,
                 kapasitas = :kapasitas,
                 status = :status
             WHERE id = :id"
        );

        return $stmt->execute([
            'id'        => $id,
            'kode_lab'  => $kodeLab,
            'nama_lab'  => $namaLab,
            'kapasitas' => $kapasitas,
            'status'    => $status,
        ]);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0 || $this->getById($id) === null) {
            throw new RuntimeException("Data laboratorium tidak ditemukan.");
        }

        $stmt = $this->pdo->prepare("DELETE FROM lab WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}