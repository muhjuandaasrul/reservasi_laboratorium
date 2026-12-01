<?php
declare(strict_types=1);

require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/rbac.php';
RBAC::guestOnly();
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Login - Reservasi Lab</title></head>
<body>
    <h2>Login Sistem Reservasi Lab</h2>
    <?php if (!empty($_SESSION['error'])): ?>
        <p style="color:red;"><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
    <?php endif; ?>
    <?php if (!empty($_SESSION['success'])): ?>
        <p style="color:green;"><?= $_SESSION['success']; unset($_SESSION['success']); ?></p>
    <?php endif; ?>

    <form action="../controllers/AuthController.php?action=login" method="POST">
        <?= CSRF::field(); ?>
        <label>Email:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <button type="submit">Login</button>
    </form>
    <p><a href="register.php">Belum punya akun? Daftar</a></p>
</body>
</html>