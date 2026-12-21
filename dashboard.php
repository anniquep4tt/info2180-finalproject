<?php
session_start();

require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

if (isset($_GET['ajax']) && $_GET['ajax'] === 'contacts') {
    header('Content-Type: application/json');

    $filter = $_GET['filter'] ?? 'all';

    $sql = "
        SELECT
            id,
            title,
            firstname,
            lastname,
            email,
            company,
            type
        FROM Contacts
    ";

    if ($filter === 'sales') {
        $sql .= " WHERE type = 'Sales Lead'";
    } elseif ($filter === 'support') {
        $sql .= " WHERE type = 'Support'";
    } elseif ($filter === 'assigned') {
        $sql .= " WHERE assigned_to = ?";
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);

    if ($filter === 'assigned') {
        $stmt->execute([$userId]);
    } else {
        $stmt->execute();
    }

    echo json_encode([
        'success' => true,
        'contacts' => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);

    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Dolphin CRM</title>
    <link rel="stylesheet" href="style.css">
    <script src="/info2180-finalproject/ajax.js" defer></script>
</head>

<body>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="page-layout">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <div class="page-heading">
            <div>
                <h1>Dashboard</h1>
                <p>Manage your contacts and customer relationships.</p>
            </div>

            <a href="contacts/create.php" class="btn btn-primary">
                + Add New Contact
            </a>
        </div>

        <section class="dashboard-card">

            <h2>Contacts</h2>

            <div class="filter-buttons">
                <button class="filter-btn active" data-filter="all">
                    All Contacts
                </button>

                <button class="filter-btn" data-filter="sales">
                    Sales Leads
                </button>

                <button class="filter-btn" data-filter="support">
                    Support
                </button>

                <button class="filter-btn" data-filter="assigned">
                    Assigned to me
                </button>
            </div>

            <div id="contact-message" class="message"></div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Company</th>
                            <th>Type</th>
                        </tr>
                    </thead>

                    <tbody id="contact-list">
                        <tr>
                            <td colspan="4">Loading contacts...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </section>

    </main>
</div>

<script>
const contactList = document.getElementById('contact-list');
const message = document.getElementById('contact-message');

function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, function (char) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];
    });
}

async function loadContacts(filter = 'all') {
    contactList.innerHTML = `
        <tr><td colspan="4">Loading contacts...</td></tr>
    `;

    message.textContent = '';

    try {
        const response = await fetch(
            `dashboard.php?ajax=contacts&filter=${encodeURIComponent(filter)}`
        );

        if (!response.ok) {
            throw new Error('Unable to load contacts.');
        }

        const data = await response.json();

        if (!data.success) {
            throw new Error('Unable to load contacts.');
        }

        contactList.innerHTML = '';

        if (data.contacts.length === 0) {
            contactList.innerHTML = `
                <tr>
                    <td colspan="4">No contacts found.</td>
                </tr>
            `;
            return;
        }

        data.contacts.forEach(contact => {
            const row = document.createElement('tr');

            const name = [
                contact.title,
                contact.firstname,
                contact.lastname
            ].filter(Boolean).join(' ');

            row.innerHTML = `
                <td>
                    <a href="contacts/show.php?id=${Number(contact.id)}">
                        ${escapeHTML(name)}
                    </a>
                </td>
                <td>${escapeHTML(contact.email)}</td>
                <td>${escapeHTML(contact.company || '—')}</td>
                <td>
                    <span class="type-label">
                        ${escapeHTML(contact.type)}
                    </span>
                </td>
            `;

            contactList.appendChild(row);
        });

    } catch (error) {
        contactList.innerHTML = `
            <tr>
                <td colspan="4">Could not load contacts. Please try again.</td>
            </tr>
        `;
    }
}

document.querySelectorAll('.filter-btn').forEach(button => {
    button.addEventListener('click', () => {

        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
        });

        button.classList.add('active');

        loadContacts(button.dataset.filter);
    });
});

loadContacts();
</script>

</body>
</html>
