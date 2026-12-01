# Dokumentasi REST API — Sistem Reservasi Laboratorium

**Base URL:** `http://localhost/reservasi_laboratorium/api`  
**Format Data:** `application/json; charset=UTF-8`  
**Koneksi Database:** PHP PDO Singleton (`config/database.php`) ke database `db_reservasi_lab`

---

## Kode Status HTTP

| Kode | Status | Keterangan |
| :--- | :--- | :--- |
| `200` | OK | Permintaan berhasil diproses |
| `201` | Created | Data baru berhasil disimpan |
| `400` | Bad Request | Input tidak lengkap atau format tidak valid |
| `401` | Unauthorized | Email atau password salah |
| `404` | Not Found | Data dengan ID tersebut tidak ditemukan |
| `405` | Method Not Allowed | Method HTTP tidak didukung pada endpoint |
| `409` | Conflict | Jadwal peminjaman bentrok atau data masih berelasi |

---

## 1. Autentikasi (`auth.php`)

### A. Registrasi Pengguna
* **Endpoint:** `POST /auth.php?action=register`
* **Request Body (JSON):**
```json
{
  "nama": "Nuril Aqila",
  "email": "nuril@mhs.kampus.ac.id",
  "password": "Password123!",
  "role": "mahasiswa"
}