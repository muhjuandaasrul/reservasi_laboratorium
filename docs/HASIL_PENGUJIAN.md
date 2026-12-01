# Laporan Hasil Pengujian Endpoint API

**Penguji:** Nuril Aqila  
**Lingkungan:** Windows, XAMPP (Apache 2.4.58, PHP 8.2.12, MySQL/MariaDB), cURL CLI  
**Tanggal Pengujian:** 1 Desember 2026

| No | Skenario Pengujian | Method & Endpoint | Status HTTP | Hasil Respons | Status |
| :--- | :--- | :--- | :---: | :--- | :---: |
| 1 | Akses `auth.php` menggunakan method `GET` | `GET /api/auth.php` | `405` | `"Method tidak diizinkan. Gunakan POST."` | Berhasil |
| 2 | Mengambil seluruh daftar laboratorium | `GET /api/labs.php` | `200` | Menampilkan data `LAB-01` dan `LAB-02` | Berhasil |
| 3 | Menambahkan data laboratorium baru | `POST /api/labs.php` | `201` | `"Data lab berhasil ditambahkan"` (`id: 3`) | Berhasil |
| 4 | Registrasi akun pengguna baru | `POST /api/auth.php?action=register` | `201` | `"Registrasi berhasil"` (`id: 3`) | Berhasil |
| 5 | Login dengan email dan password valid | `POST /api/auth.php?action=login` | `200` | `"Login berhasil"` beserta data user tanpa password | Berhasil |
| 6 | Login dengan password yang salah | `POST /api/auth.php?action=login` | `401` | `"Email atau password salah."` | Berhasil |
| 7 | Mengajukan peminjaman laboratorium baru | `POST /api/peminjaman.php` | `201` | `"Pengajuan reservasi berhasil dikirim"` (`id: 1`) | Berhasil |
| 8 | Mengajukan peminjaman pada jadwal bentrok | `POST /api/peminjaman.php` | `409` | `"Jadwal bentrok! Lab sudah dipesan pada rentang waktu tersebut."` | Berhasil |
| 9 | Persetujuan peminjaman oleh admin | `PUT /api/peminjaman.php?id=1` | `200` | `"Status peminjaman berhasil diperbarui"` | Berhasil |
| 10 | Mengambil seluruh data peminjaman | `GET /api/peminjaman.php` | `200` | Menampilkan detail peminjaman ter-join dengan user, lab, dan approver | Berhasil |