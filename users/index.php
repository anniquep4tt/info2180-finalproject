<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/db.php';

$users = $conn->query(
    'SELECT firstname, lastname, email, role, created_at FROM Users ORDER BY created_at DESC'
)->fetchAll(PDO::FETCH_ASSOC);

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Users - Dolphin CRM</title>
    <link rel="stylesheet" href="../style.css">
    <script src="/info2180-finalproject/ajax.js" defer></script>
</head>
<body>
    <h1>Users</h1>
    <p><a href="create.php">Add User</a> | <a href="../dashboard.php">Dashboard</a></p>

    <table border="1" cellpadding="6">
        <thead>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $h($u['firstname'] . ' ' . $u['lastname']) ?></td>
                <td><?= $h($u['email']) ?></td>
                <td><?= $h($u['role']) ?></td>
                <td><?= $h(date('F j, Y g:i A', strtotime($u['created_at']))) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>