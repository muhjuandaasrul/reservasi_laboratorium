# Panduan Keamanan & Validasi (Modul Rijal)

## 1. Proteksi CSRF pada Form POST
Sisipkan `CSRF::field()` di dalam setiap `<form method="POST">` dan verifikasi di endpoint/controller `POST` menggunakan `CSRF::verify($_POST['csrf_token'] ?? null)`.

## 2. Role-Based Access Control (RBAC)
- Khusus admin: `RBAC::requireRole(['admin']);`
- Khusus mahasiswa: `RBAC::requireRole(['mahasiswa']);`
- Halaman tamu (login/register): `RBAC::guestOnly();`

## 3. Validasi & Sanitasi Input
- Sanitasi teks: `Validator::sanitize($text)`
- Validasi data lab: `Validator::validateLab($data)`
- Validasi peminjaman: `Validator::validatePeminjaman($data)`

## 4. Pencatatan Log Aktivitas
Gunakan `AuditLog::record($userId, $aksi, $targetTabel, $targetId, $keterangan)` untuk mencatat aksi ke tabel `log_aktivitas`.