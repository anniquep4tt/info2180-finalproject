<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $firstname = trim($_POST['firstname'] ?? '');
    $lastname  = trim($_POST['lastname'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $role      = trim($_POST['role'] ?? '');

    $errors = [];

    if (!preg_match("/^[A-Za-z' -]{1,50}$/", $firstname)) $errors[] = 'First name is required (letters only).';
    if (!preg_match("/^[A-Za-z' -]{1,50}$/", $lastname))  $errors[] = 'Last name is required (letters only).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))       $errors[] = 'Please enter a valid email address.';
    if (!in_array($role, ['Admin', 'Member'], true))      $errors[] = 'Please choose a valid role.';

    // At least 8 characters, one number, one lowercase letter, one capital letter
    if (!preg_match('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}$/', $password)) {
        $errors[] = 'Password must be at least 8 characters with a number, a letter and a capital letter.';
    }

    if (!$errors) {
        $check = $conn->prepare('SELECT id FROM Users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) $errors[] = 'A user with that email already exists.';
    }

    if ($errors) {
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    $stmt = $conn->prepare(
        'INSERT INTO Users (firstname, lastname, password, email, role, created_at)
         VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([$firstname, $lastname, password_hash($password, PASSWORD_DEFAULT), $email, $role]);

    echo json_encode(['success' => true, 'message' => 'User added successfully.']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New User - Dolphin CRM</title>
    <link rel="stylesheet" href="../style.css">
    <script src="/info2180-finalproject/ajax.js" defer></script>
</head>
<body>
    <h1>New User</h1>
    <p><a href="index.php">Back to users</a></p>
    <div id="message"></div>

    <form id="user-form">
        <label>First Name <input type="text" name="firstname" required></label>
        <label>Last Name <input type="text" name="lastname" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label>Password <input type="password" name="password" required></label>
        <label>Role
            <select name="role" required>
                <option value="Member">Member</option>
                <option value="Admin">Admin</option>
            </select>
        </label>
        <button type="submit">Save</button>
    </form>

    <script>
    const form = document.getElementById('user-form');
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