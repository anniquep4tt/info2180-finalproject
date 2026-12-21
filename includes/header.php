<?php
$userName = $_SESSION['firstname'] ?? 'Dolphin CRM User';
$userRole = $_SESSION['role'] ?? 'Member';
?>
<header class="top-header">
    <div class="brand">
        <a href="/info2180-finalproject/dashboard.php">
            Dolphin CRM
        </a>
    </div>

    <div class="header-user">
        <span><?= htmlspecialchars($userName) ?></span>
        <span class="role-label">
            <?= htmlspecialchars($userRole) ?>
        </span>
    </div>
</header>
