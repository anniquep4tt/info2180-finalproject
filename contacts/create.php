<?php
session_start();
require_once '../includes/db.php';

// Must be logged in (swap for includes/auth.php once it exists)
if (!isset($_SESSION['user_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'errors' => ['You must be logged in.']]);
        exit;
    }
    header('Location: ../login.php');
    exit;
}

$titles = ['Mr', 'Mrs', 'Ms', 'Dr', 'Prof'];
$types  = ['Sales Lead', 'Support'];   // must match the values in schema.sql

// ---------- Handle the AJAX POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $title      = trim($_POST['title'] ?? '');
    $firstname  = trim($_POST['firstname'] ?? '');
    $lastname   = trim($_POST['lastname'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $telephone  = trim($_POST['telephone'] ?? '');
    $company    = trim($_POST['company'] ?? '');
    $type       = trim($_POST['type'] ?? '');
    $assignedTo = (int)($_POST['assigned_to'] ?? 0);

    $errors = [];

    if (!in_array($title, $titles, true)) $errors[] = 'Please choose a valid title.';
    if ($firstname === '' || !preg_match("/^[A-Za-z' -]{1,50}$/", $firstname)) $errors[] = 'First name is required (letters only).';
    if ($lastname === '' || !preg_match("/^[A-Za-z' -]{1,50}$/", $lastname)) $errors[] = 'Last name is required (letters only).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (!preg_match('/^[0-9+() -]{7,20}$/', $telephone)) $errors[] = 'Please enter a valid telephone number.';
    if ($company === '' || strlen($company) > 100) $errors[] = 'Company is required.';
    if (!in_array($type, $types, true)) $errors[] = 'Please choose a valid type.';

    // Assigned user must actually exist
    $check = $conn->prepare('SELECT id FROM users WHERE id = ?');
    $check->execute([$assignedTo]);
    if (!$check->fetch()) $errors[] = 'Please choose a valid user to assign to.';

    if ($errors) {
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    $stmt = $conn->prepare(
        'INSERT INTO contacts
         (title, firstname, lastname, email, telephone, company, type, assigned_to, created_by, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
    );
    $stmt->execute([
        $title, $firstname, $lastname, $email, $telephone,
        $company, $type, $assignedTo, $_SESSION['user_id']
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Contact added successfully.',
        'id'      => $conn->lastInsertId()
    ]);
    exit;
}

// ---------- Load users for the "Assigned To" dropdown ----------
$users = $conn->query('SELECT id, firstname, lastname FROM users ORDER BY firstname')
              ->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Contact - Dolphin CRM</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <h1>New Contact</h1>

    <div id="message"></div>

    <form id="contact-form">
        <label>Title
            <select name="title" required>
                <?php foreach ($titles as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>First Name <input type="text" name="firstname" required></label>
        <label>Last Name <input type="text" name="lastname" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label>Telephone <input type="text" name="telephone" required></label>
        <label>Company <input type="text" name="company" required></label>

        <label>Type
            <select name="type" required>
                <?php foreach ($types as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Assigned To
            <select name="assigned_to" required>
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int)$u['id'] ?>">
                        <?= htmlspecialchars($u['firstname'] . ' ' . $u['lastname']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <button type="submit">Save</button>
    </form>

    <script>
    const form = document.getElementById('contact-form');
    const msg  = document.getElementById('message');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        msg.textContent = '';

        try {
            const res  = await fetch('create.php', { method: 'POST', body: new FormData(form) });
            const data = await res.json();

            if (data.success) {
                msg.style.color = 'green';
                msg.textContent = data.message;
                form.reset();
            } else {
                msg.style.color = 'red';
                msg.textContent = data.errors.join(' ');
            }
        } catch (err) {
            msg.style.color = 'red';
            msg.textContent = 'Something went wrong. Please try again.';
        }
    });
    </script>
</body>
</html>