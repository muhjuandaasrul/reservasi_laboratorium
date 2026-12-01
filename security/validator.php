<?php
declare(strict_types=1);

class Validator
{
    public static function sanitize(string $input): string
    {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    public static function validateRegister(array $data): array
    {
        $errors = [];

        $nama = trim((string)($data['nama'] ?? ''));
        if ($nama === '') {
            $errors[] = 'Nama wajib diisi.';
        } elseif (mb_strlen($nama) < 3) {
            $errors[] = 'Nama minimal 3 karakter.';
        } elseif (mb_strlen($nama) > 120) {
            $errors[] = 'Nama maksimal 120 karakter.';
        }

        $email = trim((string)($data['email'] ?? ''));
        if ($email === '') {
            $errors[] = 'Email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } elseif (mb_strlen($email) > 150) {
            $errors[] = 'Email maksimal 150 karakter.';
        }

        $password = (string)($data['password'] ?? '');
        if ($password === '') {
            $errors[] = 'Password wajib diisi.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }

        return $errors;
    }

    public static function validateLogin(array $data): array
    {
        $errors = [];

        $email = trim((string)($data['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email tidak valid.';
        }

        $password = (string)($data['password'] ?? '');
        if ($password === '') {
            $errors[] = 'Password wajib diisi.';
        }

        return $errors;
    }

    public static function validateLab(array $data): array
    {
        $errors = [];
        $allowedStatus = ['tersedia', 'perawatan', 'tidak_aktif'];

        $kodeLab = trim((string)($data['kode_lab'] ?? ''));
        if ($kodeLab === '') {
            $errors[] = 'Kode lab wajib diisi.';
        } elseif (mb_strlen($kodeLab) > 30) {
            $errors[] = 'Kode lab maksimal 30 karakter.';
        }

        $namaLab = trim((string)($data['nama_lab'] ?? ''));
        if ($namaLab === '') {
            $errors[] = 'Nama lab wajib diisi.';
        } elseif (mb_strlen($namaLab) > 120) {
            $errors[] = 'Nama lab maksimal 120 karakter.';
        }

        $kapasitas = filter_var($data['kapasitas'] ?? null, FILTER_VALIDATE_INT);
        if ($kapasitas === false || $kapasitas <= 0) {
            $errors[] = 'Kapasitas lab harus berupa angka lebih dari 0.';
        }

        $status = (string)($data['status'] ?? 'tersedia');
        if (!in_array($status, $allowedStatus, true)) {
            $errors[] = 'Status lab tidak valid.';
        }

        return $errors;
    }

    public static function validatePeminjaman(array $data): array
    {
        $errors = [];

        $labId = filter_var($data['lab_id'] ?? null, FILTER_VALIDATE_INT);
        if ($labId === false || $labId <= 0) {
            $errors[] = 'Laboratorium wajib dipilih.';
        }

        $tanggal = trim((string)($data['tanggal'] ?? ''));
        $dateObj = DateTime::createFromFormat('Y-m-d', $tanggal);
        if ($tanggal === '' || !$dateObj || $dateObj->format('Y-m-d') !== $tanggal) {
            $errors[] = 'Tanggal peminjaman harus berformat YYYY-MM-DD.';
        }

        $jamMulai = trim((string)($data['jam_mulai'] ?? ''));
        $jamSelesai = trim((string)($data['jam_selesai'] ?? ''));
        if ($jamMulai === '' || $jamSelesai === '') {
            $errors[] = 'Jam mulai dan jam selesai wajib diisi.';
        } elseif ($jamMulai >= $jamSelesai) {
            $errors[] = 'Jam selesai harus lebih akhir dari jam mulai.';
        }

        $keperluan = trim((string)($data['keperluan'] ?? ''));
        if ($keperluan === '') {
            $errors[] = 'Keperluan peminjaman wajib diisi.';
        }

        $jumlahPeserta = filter_var($data['jumlah_peserta'] ?? null, FILTER_VALIDATE_INT);
        if ($jumlahPeserta === false || $jumlahPeserta <= 0) {
            $errors[] = 'Jumlah peserta harus lebih dari 0.';
        }

        return $errors;
    }
}