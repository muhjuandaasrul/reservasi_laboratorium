<?php
declare(strict_types=1);

require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/rbac.php';
RBAC::guestOnly();
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Registrasi - Reservasi Lab</title></head>
<body>
    <h2>Registrasi Akun Mahasiswa</h2>
    <?php if (!empty($_SESSION['error'])): ?>
        <p style="color:red;"><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
    <?php endif; ?>

    <form action="../controllers/AuthController.php?action=register" method="POST">
        <?= CSRF::field(); ?>
        <label>Nama Lengkap:</label><br>
        <input type="text" name="nama" required><br><br>

        <label>Email:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <button type="submit">Daftar</button>
    </form>
    <p><a href="login.php">Sudah punya akun? Login</a></p>
</body>
</html>