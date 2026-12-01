<?php
declare(strict_types=1);

require_once __DIR__ . '/../security/rbac.php';
RBAC::requireRole(['admin']);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Dashboard Admin</title></head>
<body>
    <h2>Dashboard Admin - <?= htmlspecialchars((string)($_SESSION['nama'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Role: <?= htmlspecialchars((string)($_SESSION['role'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
    <a href="../controllers/AuthController.php?action=logout">Logout</a>
</body>
</html>