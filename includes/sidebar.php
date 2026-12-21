<aside class="sidebar">
    <div class="sidebar-heading">MENU</div>

    <nav>
        <a href="/info2180-finalproject/dashboard.php">
            Dashboard
        </a>

        <a href="/info2180-finalproject/contacts/create.php">
            Add New Contact
        </a>

        <?php if (($_SESSION['role'] ?? '') === 'Admin'): ?>
            <a href="/info2180-finalproject/users/index.php">
                Manage Users
            </a>
        <?php endif; ?>

        <a href="/info2180-finalproject/logout.php">
            Logout
        </a>
    </nav>
</aside>
