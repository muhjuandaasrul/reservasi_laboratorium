<?php

class UserService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll(): array
    {
        $stmt = $this->pdo->query(
            "SELECT id, nama, email, role FROM user ORDER BY id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, nama, email, role FROM user WHERE id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function existsEmail(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM user WHERE email = :email AND id != :id"
            );
            $stmt->execute([
                'email' => $email,
                'id'    => $excludeId,
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM user WHERE email = :email"
            );
            $stmt->execute(['email' => $email]);
        }

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $nama     = trim((string) ($data['nama'] ?? ''));
        $email    = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $role     = trim((string) ($data['role'] ?? 'mahasiswa'));

        if ($nama === '' || $email === '' || $password === '') {
            throw new InvalidArgumentException("Nama, email, dan password wajib diisi.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Format email tidak valid.");
        }

        if (!in_array($role, ['admin', 'mahasiswa'], true)) {
            throw new InvalidArgumentException("Role harus 'admin' atau 'mahasiswa'.");
        }

        if ($this->existsEmail($email)) {
            throw new RuntimeException("Email '{$email}' sudah terdaftar.");
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare(
            "INSERT INTO user (nama, email, password, role)
             VALUES (:nama, :email, :password, :role)"
        );
        $stmt->execute([
            'nama'     => $nama,
            'email'    => $email,
            'password' => $passwordHash,
            'role'     => $role,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        if ($id <= 0 || $this->getById($id) === null) {
            throw new RuntimeException("Data user tidak ditemukan.");
        }

        $nama     = trim((string) ($data['nama'] ?? ''));
        $email    = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $role     = trim((string) ($data['role'] ?? 'mahasiswa'));

        if ($nama === '' || $email === '') {
            throw new InvalidArgumentException("Nama dan email wajib diisi.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Format email tidak valid.");
        }

        if (!in_array($role, ['admin', 'mahasiswa'], true)) {
            throw new InvalidArgumentException("Role harus 'admin' atau 'mahasiswa'.");
        }

        if ($this->existsEmail($email, $id)) {
            throw new RuntimeException("Email '{$email}' sudah digunakan user lain.");
        }

        if ($password !== '') {
            $stmt = $this->pdo->prepare(
                "UPDATE user
                 SET nama = :nama,
                     email = :email,
                     password = :password,
                     role = :role
                 WHERE id = :id"
            );
            return $stmt->execute([
                'id'       => $id,
                'nama'     => $nama,
                'email'    => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role'     => $role,
            ]);
        }

        $stmt = $this->pdo->prepare(
            "UPDATE user
             SET nama = :nama,
                 email = :email,
                 role = :role
             WHERE id = :id"
        );
        return $stmt->execute([
            'id'    => $id,
            'nama'  => $nama,
            'email' => $email,
            'role'  => $role,
        ]);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0 || $this->getById($id) === null) {
            throw new RuntimeException("Data user tidak ditemukan.");
        }

        $stmt = $this->pdo->prepare("DELETE FROM user WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}